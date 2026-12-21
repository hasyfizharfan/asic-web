<?php

namespace Tests\Feature;

use App\Models\AbstractSubmission;
use App\Models\DocumentTemplate;
use App\Models\Registration;
use App\Models\RegistrationFee;
use App\Models\RegistrationPeriod;
use App\Models\Role;
use App\Notifications\StatusChanged;
use App\Support\ParticipantJourney;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Finder\Finder;
use Tests\Concerns\BuildsAsicFixtures;
use Tests\TestCase;

/** Permintaan Bang 21 Des 2026: revisi abstrak, mode uji QR, pratinjau berkas, dan dasbor baru. */
class PortalImprovementsDecemberTest extends TestCase
{
    use BuildsAsicFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootAsic();
        config(['asic.skip_reserved_email_domains' => false, 'asic.notify_email' => true]);
        Notification::fake();
    }

    private function submitted(string $status = 'Diajukan'): AbstractSubmission
    {
        $registration = $this->registration('1');
        Storage::disk('local')->put('abstracts/a.pdf', '%PDF-1.4');

        return AbstractSubmission::create(['id_registration' => $registration->id_registration, 'judul_abstrak' => 'Judul Uji', 'scope' => 'CP', 'metode_presentasi' => 'Oral', 'file_abstrak' => 'abstracts/a.pdf', 'tanggal_submit' => now(), 'status_abstrak' => $status]);
    }

    private function review(AbstractSubmission $abstract, string $decision, ?string $note = null)
    {
        return $this->as(Role::ROLE_TIM_ABSTRAK)->postJson("/api/tim-abstrak/submissions/{$abstract->id_abstract}/review", ['hasil_review' => $decision, 'catatan_review' => $note]);
    }

    private function upload(AbstractSubmission $abstract, array $extra = [])
    {
        return $this->as(Role::ROLE_PESERTA, '1')->post("/api/registrations/{$abstract->id_registration}/abstract", $extra + [
            'judul_abstrak' => 'Judul Revisi', 'scope' => 'CP', 'metode_presentasi' => 'Oral', 'file_abstrak' => UploadedFile::fake()->create('revisi.docx', 20, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ], ['Accept' => 'application/json']);
    }

    public function test_revision_stays_open_until_the_registration_period_ends(): void
    {
        $abstract = $this->submitted();
        $this->review($abstract, 'Revisi')->assertUnprocessable()->assertJsonValidationErrors('catatan_review');
        $this->review($abstract, 'Revisi', 'Perjelas metode dan jumlah sampel.')->assertOk();

        $abstract->refresh();
        $this->assertSame(['Revisi', Carbon::parse($this->period->fresh()->tanggal_selesai)->toDateString()], [$abstract->status_abstrak, $abstract->batas_revisi->toDateString()]);
        $this->assertDatabaseCount('issued_document', 0);
        $this->assertDatabaseCount('invoice', 0);
        Notification::assertSentTo($this->user(Role::ROLE_PESERTA, '1'), StatusChanged::class, function (StatusChanged $n, array $channels) {
            return $n->kind === 'abstract_revision' && in_array('mail', $channels, true) && str_contains($n->params['note'], 'jumlah sampel');
        });

        // Selama menunggu revisi Tim Abstrak belum bisa memutuskan; peserta bisa mengunggah dan statusnya kembali diajukan.
        $this->review($abstract, 'Diterima')->assertConflict();
        $this->upload($abstract, ['kata_kunci' => 'padi, tanah, iklim'])->assertCreated();
        $abstract->refresh();
        $this->assertSame(['Diajukan', null, 'padi, tanah, iklim'], [$abstract->status_abstrak, $abstract->batas_revisi, $abstract->kata_kunci]);

        // Revisi boleh diminta lebih dari sekali, lalu diterima.
        $this->review($abstract, 'Revisi', 'Tambahkan kesimpulan yang jelas.')->assertOk();
        $this->upload($abstract)->assertCreated();
        $this->fee(['tujuan_publikasi' => 'Tidak']);
        $this->review($abstract, 'Diterima')->assertOk();
        $this->upload($abstract)->assertConflict();
    }

    public function test_after_the_revision_deadline_only_the_abstract_team_can_act(): void
    {
        $abstract = $this->submitted();
        $this->review($abstract, 'Revisi', 'Perjelas metode dan jumlah sampel.')->assertOk();
        $this->travelTo($abstract->fresh()->batas_revisi->addDay()->setTime(8, 0));
        $this->upload($abstract)->assertConflict();
        $this->review($abstract, 'Revisi', 'Masih perlu diperbaiki lagi.')->assertUnprocessable();
        $this->review($abstract, 'Ditolak', 'Tidak direvisi sampai batas waktu.')->assertOk();
        $this->assertSame('Ditolak', $abstract->fresh()->status_abstrak);
    }

    /** Penilaian sering selesai setelah gelombang ditutup: revisi dibuka sampai periode berikutnya berakhir. */
    public function test_revision_uses_the_next_open_period_when_the_own_period_is_over(): void
    {
        $abstract = $this->submitted();
        $end = Carbon::parse($this->period->fresh()->tanggal_selesai);
        RegistrationPeriod::create(['id_event' => $this->event->id_event, 'nama_periode' => 'Gelombang berikutnya', 'tanggal_mulai' => $end->copy()->addDays(20), 'tanggal_selesai' => $end->copy()->addDays(50), 'status_periode' => 'Aktif']);
        $this->travelTo($end->copy()->addDays(3)->setTime(9, 0));

        $this->review($abstract, 'Revisi', 'Perjelas metode dan jumlah sampel.')->assertOk();
        $this->assertSame($end->copy()->addDays(50)->toDateString(), $abstract->fresh()->batas_revisi->toDateString());
        $this->upload($abstract)->assertCreated();
    }

    public function test_invoice_uses_the_open_period_rate_when_the_old_period_has_none(): void
    {
        $abstract = $this->submitted();
        $abstract->registration->update(['publication_option' => 'Tidak']);
        $end = Carbon::parse($this->period->fresh()->tanggal_selesai);
        $next = RegistrationPeriod::create(['id_event' => $this->event->id_event, 'nama_periode' => 'Gelombang berikutnya', 'tanggal_mulai' => $end->copy()->addDays(5), 'tanggal_selesai' => $end->copy()->addDays(50), 'status_periode' => 'Aktif']);
        RegistrationFee::query()->delete();
        $fee = $this->fee(['tujuan_publikasi' => 'Tidak', 'id_period' => $next->id_period]);
        $this->travelTo($end->copy()->addDays(6)->setTime(9, 0));

        $this->review($abstract, 'Diterima')->assertOk();
        $this->assertSame($fee->id_fee, $abstract->registration->invoice()->first()?->id_fee);
    }

    public function test_at_most_five_keywords(): void
    {
        $abstract = $this->submitted();
        $this->upload($abstract, ['kata_kunci' => 'a, b, c, d, e, f'])->assertUnprocessable()->assertJsonValidationErrors('kata_kunci');
        $this->upload($abstract, ['kata_kunci' => 'a, b, c, d, e'])->assertCreated();
    }

    public function test_reviewer_page_offers_revision_and_hides_the_author(): void
    {
        $abstract = $this->submitted();
        $data = $this->as(Role::ROLE_TIM_ABSTRAK)->getJson("/api/tim-abstrak/submissions/{$abstract->id_abstract}")->assertOk()->json('data');
        $this->assertTrue($data['awaits_decision'] && $data['can_request_revision']);
        $this->assertSame('pdf', $data['file_ext']);
        $this->assertStringNotContainsString('Santoso', json_encode($data));
        $this->get(route('portal.reviewer.abstracts.show', ['id' => $abstract->id_abstract]))->assertOk()
            ->assertSee(__('asic-reviewer.form.revise'))->assertDontSee('kontrak abstrak');
    }

    public function test_trial_scan_checks_the_qr_without_recording_anything(): void
    {
        $this->fee(['tujuan_publikasi' => 'Tidak']);
        $registration = $this->paid();
        $scan = fn (array $extra = []) => $this->as(Role::ROLE_SEKRETARIAT)->postJson("/api/events/{$this->event->id_event}/reregistration/scan", ['qr_token' => $registration->qr_attendance_token] + $extra);

        $scan()->assertForbidden(); // bukan hari pertama
        $scan(['uji' => true])->assertOk()->assertJsonPath('message', __('asic-api.reregistration.trial_ok'));
        $this->assertNull($registration->fresh()->reregistered_at);
        Notification::assertNotSentTo($this->user(Role::ROLE_PESERTA, '1'), StatusChanged::class, fn ($n) => $n->kind === 'reregistered');

        // Syarat lain tetap diperiksa, dan pada hari pertama pencatatan sungguhan berjalan.
        $registration->invoice->update(['status_pembayaran' => 'Menunggu Pembayaran']);
        $scan(['uji' => true])->assertForbidden();
        $registration->invoice->update(['status_pembayaran' => 'Terverifikasi']);
        $this->travelTo(Carbon::parse($this->event->tanggal_mulai)->setTime(8, 0));
        $scan(['uji' => true])->assertOk();
        $this->assertNull($registration->fresh()->reregistered_at);
        $scan()->assertOk();
        $this->assertNotNull($registration->fresh()->reregistered_at);
    }

    private function paid(): Registration
    {
        $registration = $this->registration('1', ['participation_type' => 'Listener', 'publication_option' => 'Tidak']);
        $registration->invoice()->first()->update(['status_pembayaran' => 'Terverifikasi']);
        $registration->forceFill(['qr_attendance_token' => 'TOKEN-UJI-123'])->save();

        return $registration->fresh('invoice');
    }

    public function test_finished_registration_is_read_only_and_marked_in_the_menu(): void
    {
        $this->as(Role::ROLE_PESERTA, '1');
        $registration = $this->registration('1');
        $this->get(route('portal.participant.registration'))->assertOk()
            ->assertSee(__('asic-participant.portal.reg.done_title'))->assertDontSee('handleSubmit');
        $this->assertSame(['portal.participant.registration'], ParticipantJourney::doneMenus($registration->participant));
        $this->get(route('portal.participant.dashboard'))->assertOk()
            ->assertSee(__('asic-participant.portal.dashboard.actions.abstract.title'))->assertSee(__('asic-nav.groups.register'));
    }

    public function test_dashboard_shows_loa_invoice_and_payment_after_acceptance(): void
    {
        $this->fee(['tujuan_publikasi' => 'Tidak']);
        $registration = $this->registration('1', ['publication_option' => 'Tidak']);
        $abstract = AbstractSubmission::create(['id_registration' => $registration->id_registration, 'judul_abstrak' => 'Judul Uji', 'scope' => 'CP', 'metode_presentasi' => 'Oral', 'file_abstrak' => 'abstracts/a.pdf', 'tanggal_submit' => now(), 'status_abstrak' => 'Diajukan']);
        $this->review($abstract, 'Diterima')->assertOk();

        $this->as(Role::ROLE_PESERTA, '1')->get(route('portal.participant.dashboard'))->assertOk()
            ->assertSee(__('asic-participant.portal.dashboard.view_doc.LOA'))->assertSee(__('asic-participant.portal.dashboard.view_doc.Invoice'))
            ->assertSee(__('asic-participant.portal.dashboard.actions.payment.cta'))->assertSee('1.400.000');
    }

    public function test_pdf_files_can_be_previewed_and_others_are_still_downloaded(): void
    {
        $disk = config('asic.documents_disk', 'local');
        foreach (['pdf', 'docx'] as $ext) {
            Storage::disk($disk)->put("templates/uji.$ext", 'isi');
            $id = DocumentTemplate::create(['id_event' => $this->event->id_event, 'nama_template' => "Uji $ext", 'jenis_dokumen' => 'Panduan', 'file_template' => "templates/uji.$ext", 'tanggal_upload' => now(), 'status_template' => 'Aktif'])->id_template;
            $inline = $this->get("/downloads/$id?inline=1")->assertOk()->headers->get('Content-Disposition');
            $this->assertStringStartsWith($ext === 'pdf' ? 'inline' : 'attachment', $inline);
            $this->assertStringStartsWith('attachment', $this->get("/downloads/$id")->headers->get('Content-Disposition'));
        }
        $this->get('/downloads')->assertOk()->assertSee('asicPreview', false);
    }

    /** Bug "tambah sesi": i18n tanpa this. di dalam metode Alpine menghentikan skrip tepat setelah data tersimpan. */
    public function test_alpine_methods_never_use_i18n_without_this(): void
    {
        $bad = [];
        foreach (Finder::create()->files()->in(resource_path('views'))->name('*.blade.php') as $file) {
            preg_match_all('/x-data="(\{.*?\n\s*\})"/s', $file->getContents(), $blocks);
            foreach ($blocks[1] as $block) {
                if (preg_match('/(?<![\w.\'"])i18n[.\[]/', $block)) {
                    $bad[] = $file->getRelativePathname();
                }
            }
        }
        $this->assertSame([], array_values(array_unique($bad)));
    }

    public function test_new_session_can_be_created(): void
    {
        $this->as(Role::ROLE_SEKRETARIAT)->postJson('/api/sessions', ['id_event' => $this->event->id_event, 'nama_sesi' => 'Sesi Uji', 'waktu' => '2027-08-01T09:00', 'waktu_selesai' => '2027-08-01T10:00'])
            ->assertCreated()->assertJsonPath('data.nama_sesi', 'Sesi Uji');
        $this->get(route('portal.secretariat.attendance'))->assertOk()->assertSee(__('asic-secretariat.attendance_page.choose_session'));
    }
}
