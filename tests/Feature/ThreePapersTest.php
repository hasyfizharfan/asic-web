<?php

namespace Tests\Feature;

use App\Models\AbstractSubmission;
use App\Models\Attendance;
use App\Models\EventSession;
use App\Models\Invoice;
use App\Models\PaymentProof;
use App\Models\Registration;
use App\Models\RegistrationAddOn;
use App\Models\RegistrationPeriod;
use App\Models\Role;
use App\Services\AbstractDecisionProcessor;
use App\Services\ArchiveService;
use App\Services\CertificateEligibility;
use App\Services\OverdueInvoiceProcessor;
use App\Services\PaperFamily;
use App\Services\ParticipantDirectory;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\BuildsAsicFixtures;
use Tests\TestCase;

/** K-20/K-21: satu peserta sampai tiga abstrak, yang diterima pertama penuh, berikutnya 50% dari biaya registrasi. */
class ThreePapersTest extends TestCase
{
    use BuildsAsicFixtures;
    use RefreshDatabase;

    private const BASE = 1250000;

    private const WITH_PROCEEDINGS = 4750000;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootAsic();
        $this->fee(['tujuan_publikasi' => 'Tidak', 'amount' => self::BASE, 'discount' => 0]);
        $this->fee(['tujuan_publikasi' => 'Prosiding', 'amount' => self::WITH_PROCEEDINGS, 'discount' => 0]);
    }

    private function send(Registration $main, array $o = []): TestResponse
    {
        return $this->as(Role::ROLE_PESERTA, '1')->postJson("/api/registrations/{$main->id_registration}/papers", $o + [
            'judul_abstrak' => 'Paper lain', 'scope' => 'CP', 'metode_presentasi' => 'Oral', 'publication_option' => 'Prosiding',
            'file_abstrak' => UploadedFile::fake()->create('a.docx', 20, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ]);
    }

    private function decide(Registration $r, string $status): ?Invoice
    {
        $abstract = AbstractSubmission::where('id_registration', $r->id_registration)->firstOrFail();
        $abstract->update(['status_abstrak' => $status]);
        app(AbstractDecisionProcessor::class)->process($abstract);

        return Invoice::where('id_registration', $r->id_registration)->first();
    }

    /** @return array{0: Registration, 1: Registration} */
    private function two(array $main = []): array
    {
        $first = $this->registration('1', $main);
        $this->abstractFor($first);
        $second = Registration::findOrFail($this->send($first)->assertCreated()->json('data.id_registration'));

        return [$first, $second];
    }

    private function pay(Registration ...$registrations): void
    {
        foreach ($registrations as $r) {
            Invoice::where('id_registration', $r->id_registration)->update(['status_pembayaran' => 'Terverifikasi']);
        }
    }

    private function openSession(): EventSession
    {
        return EventSession::create(['id_event' => $this->event->id_event, 'nama_sesi' => 'Pleno', 'waktu' => now()->subHour(), 'waktu_selesai' => now()->addHour(), 'lokasi' => 'Aula', 'qr_token' => 'SESI-1']);
    }

    public function test_up_to_three_abstracts_and_rejected_ones_do_not_count(): void
    {
        $main = $this->registration();
        $this->send($main)->assertStatus(409); // abstrak pertama belum dikirim
        $this->abstractFor($main);

        $second = $this->send($main)->assertCreated()->json('data.id_registration');
        // Dikirim lewat registrasi abstrak tambahan pun tetap menempel ke registrasi utama.
        $third = $this->send(Registration::findOrFail($second))->assertCreated()->json('data.id_registration');
        $this->assertSame([$main->id_registration], Registration::whereIn('id_registration', [$second, $third])->distinct()->pluck('id_parent')->all());

        $files = count(Storage::disk('local')->allFiles('abstracts'));
        $this->send($main)->assertStatus(409);
        $this->assertCount($files, Storage::disk('local')->allFiles('abstracts'));

        $this->decide(Registration::findOrFail($third), 'Ditolak');
        $this->send($main)->assertCreated();
        $this->send($main)->assertStatus(409);
    }

    public function test_only_the_owner_a_presenter_and_an_open_period_can_add(): void
    {
        $main = $this->registration();
        $this->abstractFor($main);
        $this->user(Role::ROLE_PESERTA, '2');
        $file = ['judul_abstrak' => 'X', 'scope' => 'CP', 'metode_presentasi' => 'Oral', 'publication_option' => 'Tidak', 'file_abstrak' => UploadedFile::fake()->create('a.docx', 5)];
        $this->as(Role::ROLE_PESERTA, '2')->postJson("/api/registrations/{$main->id_registration}/papers", $file)->assertForbidden();
        $this->send($main, ['publication_option' => 'Jurnal'])->assertStatus(409); // tarif Jurnal belum ada
        $this->send($main, ['publication_option' => ''])->assertUnprocessable();

        $this->period->update(['tanggal_selesai' => now()->subDay()->toDateString()]);
        $this->send($main)->assertStatus(409);
        $this->period->update(['tanggal_selesai' => now()->addMonth()->toDateString()]);

        $main->update(['attendance_mode' => 'Daring']);
        $this->send($main, ['metode_presentasi' => 'Poster'])->assertUnprocessable()->assertJsonValidationErrors('metode_presentasi');
        $main->update(['participation_type' => 'Listener']);
        $this->send($main)->assertStatus(409);
        $this->assertSame(1, Registration::count());
    }

    public function test_first_accepted_pays_in_full_and_the_next_gets_half_off_registration_only(): void
    {
        [$first, $second] = $this->two();

        // Abstrak kedua diterima lebih dulu: itulah yang dibayar penuh.
        $full = $this->decide($second, 'Diterima');
        $this->assertFalse($full->abstrak_tambahan);
        $this->assertEquals(self::WITH_PROCEEDINGS, (float) $full->total_tagihan);

        $half = $this->decide($first, 'Diterima');
        $this->assertTrue($half->abstrak_tambahan);
        $this->assertEquals(self::WITH_PROCEEDINGS - self::BASE / 2, (float) $half->total_tagihan);
        $this->assertDatabaseHas('invoice_detail', ['id_invoice' => $half->id_invoice, 'subtotal' => -self::BASE / 2]);
        $this->assertDatabaseHas('issued_document', ['id_registration' => $first->id_registration, 'jenis_dokumen' => 'LOA']);
        $this->assertDatabaseHas('issued_document', ['id_registration' => $second->id_registration, 'jenis_dokumen' => 'LOA']);
    }

    public function test_add_ons_are_billed_once_on_the_full_invoice(): void
    {
        [$first, $second] = $this->two();
        RegistrationAddOn::create(['id_registration' => $first->id_registration, 'id_add_on' => $this->addOn(250000)->id_add_on, 'jumlah' => 1, 'subtotal' => 250000]);

        $this->decide($first, 'Ditolak');
        $this->assertEquals(self::WITH_PROCEEDINGS + 250000, (float) $this->decide($second, 'Diterima')->total_tagihan);
        $third = Registration::findOrFail($this->send($first, ['publication_option' => 'Tidak'])->assertCreated()->json('data.id_registration'));
        $this->assertEquals(self::BASE / 2, (float) $this->decide($third, 'Diterima')->total_tagihan);
    }

    public function test_discount_stays_when_the_invoice_moves_to_the_regular_rate(): void
    {
        [$first, $second] = $this->two();
        $this->decide($first, 'Diterima');
        $half = $this->decide($second, 'Diterima');
        $regular = RegistrationPeriod::create(['id_event' => $this->event->id_event, 'nama_periode' => 'Regular', 'tanggal_mulai' => now()->addYear()->addDay()->toDateString(), 'tanggal_selesai' => now()->addYears(2)->toDateString(), 'status_periode' => 'Tidak Aktif']);
        $this->fee(['id_period' => $regular->id_period, 'tujuan_publikasi' => 'Tidak', 'amount' => 2500000, 'discount' => 0]);
        $this->fee(['id_period' => $regular->id_period, 'tujuan_publikasi' => 'Prosiding', 'amount' => 6000000, 'discount' => 0]);

        $half->update(['tanggal_jatuh_tempo' => now()->subDays(2)->toDateString()]);
        $this->assertSame('repriced', app(OverdueInvoiceProcessor::class)->process($half));
        $this->assertEquals(4750000, (float) $half->refresh()->total_tagihan);
        $this->assertTrue($half->abstrak_tambahan);
    }

    public function test_discounted_invoice_waits_for_the_full_one(): void
    {
        [$first, $second] = $this->two();
        $full = $this->decide($first, 'Diterima');
        $half = $this->decide($second, 'Diterima');
        $upload = fn (Invoice $i) => $this->as(Role::ROLE_PESERTA, '1')->postJson("/api/invoices/{$i->id_invoice}/payment-proofs", ['file_bukti' => UploadedFile::fake()->create('b.pdf', 20, 'application/pdf')]);
        $verify = fn (Invoice $i) => $this->as(Role::ROLE_BENDAHARA)->postJson('/api/payment-proofs/'.PaymentProof::where('id_invoice', $i->id_invoice)->max('id_payment_proof').'/verify', ['hasil_verifikasi' => 'Valid']);

        $upload($half)->assertUnprocessable();
        $upload($full)->assertCreated();
        $upload($half)->assertCreated();
        $verify($half)->assertStatus(409);
        $verify($full)->assertSuccessful();
        $verify($half)->assertSuccessful();
        $this->assertSame(2, Invoice::where('status_pembayaran', 'Terverifikasi')->count());
    }

    public function test_cancelled_full_registration_hands_over_to_the_next_abstract_at_full_price(): void
    {
        [$first, $second] = $this->two(['field_trip' => true]);
        $third = Registration::findOrFail($this->send($first)->json('data.id_registration'));
        RegistrationAddOn::create(['id_registration' => $first->id_registration, 'id_add_on' => $this->addOn(250000)->id_add_on, 'jumlah' => 1, 'subtotal' => 250000]);
        $first->forceFill(['qr_attendance_token' => 'token-lama'])->save();
        $full = $this->decide($first, 'Diterima');
        $half = $this->decide($second, 'Diterima');
        $alsoHalf = $this->decide($third, 'Diterima');

        $full->update(['tanggal_jatuh_tempo' => now()->subDays(2)->toDateString(), 'jumlah_perpanjangan' => OverdueInvoiceProcessor::maxExtensions()]);
        $this->assertSame('cancelled', app(OverdueInvoiceProcessor::class)->process($full));

        $second->refresh();
        $this->assertNull($second->id_parent);
        $this->assertSame('token-lama', $second->qr_attendance_token);
        $this->assertTrue($second->field_trip);
        $this->assertSame($second->id_registration, (int) $third->refresh()->id_parent);
        $this->assertSame($second->id_registration, (int) $first->refresh()->id_parent);
        $this->assertFalse($half->refresh()->abstrak_tambahan);
        $this->assertEquals(self::WITH_PROCEEDINGS + 250000, (float) $half->total_tagihan);
        $this->assertStringContainsString('no longer applies', $half->catatan_revisi);
        $this->assertTrue($alsoHalf->refresh()->abstrak_tambahan);
        $this->assertTrue($this->user(Role::ROLE_PESERTA, '1')->notifications()->where('data->kind', 'invoice_full_price')->exists());
        // Yang dibatalkan tidak dihitung, jadi masih ada satu tempat.
        $this->assertNull(app(PaperFamily::class)->blocker($second));
        $this->assertCount(2, app(PaperFamily::class)->counted($third));
    }

    public function test_one_qr_and_one_check_in_cover_every_paid_abstract(): void
    {
        [$first, $second] = $this->two();
        $this->decide($first, 'Diterima');
        $this->decide($second, 'Diterima');
        $this->pay($first, $second);
        $session = $this->openSession();

        $a = $this->as(Role::ROLE_PESERTA, '1')->getJson("/api/registrations/{$first->id_registration}/attendance-qr")->assertOk()->json('data.qr_token');
        $this->assertSame($a, $this->getJson("/api/registrations/{$second->id_registration}/attendance-qr")->assertOk()->json('data.qr_token'));

        // Peserta memindai QR sesi sendiri, lalu panitia memindai QR pribadinya: tetap satu orang.
        $this->postJson('/api/attendance/scan', ['qr_token' => 'SESI-1'])->assertOk();
        $this->postJson('/api/attendance/scan', ['qr_token' => 'SESI-1'])->assertStatus(409);
        $this->as(Role::ROLE_SEKRETARIAT)->postJson("/api/sessions/{$session->id_session}/attendance/scan", ['qr_token' => $a])->assertOk();
        $this->postJson("/api/sessions/{$session->id_session}/attendance", ['id_registration' => $second->id_registration])->assertOk()
            ->assertJsonPath('data.id_registration', $second->id_registration);
        $this->assertSame(2, Attendance::where('status_kehadiran', 'Hadir')->count());

        // Dua makalah, satu orang.
        $this->assertSame(1, app(ReportService::class)->attendance([])['total_check_ins']);
        $this->assertSame(1, (int) EventSession::withAttendeeCount()->first()->attendances_count);
        $this->assertCount(1, $this->as(Role::ROLE_PESERTA, '1')->getJson("/api/registrations/{$second->id_registration}/sessions")->assertOk()->json('data'));

        // Presentasi dinilai per makalah, jadi sertifikatnya juga.
        Attendance::where('id_registration', $second->id_registration)->update(['status_presentasi' => 'Sudah']);
        $this->assertTrue(app(CertificateEligibility::class)->evaluate($second->refresh())['eligible']);
        $this->assertFalse(app(CertificateEligibility::class)->evaluate($first->refresh())['eligible']);
    }

    public function test_person_with_a_rejected_first_abstract_can_still_attend(): void
    {
        [$first, $second] = $this->two();
        $this->decide($first, 'Ditolak');
        $this->decide($second, 'Diterima');
        $this->as(Role::ROLE_PESERTA, '1')->getJson("/api/registrations/{$second->id_registration}/attendance-qr")->assertForbidden();
        $this->pay($second);
        $token = $this->getJson("/api/registrations/{$second->id_registration}/attendance-qr")->assertOk()->json('data.qr_token');
        $this->assertSame($token, $first->refresh()->qr_attendance_token);

        $this->event->update(['tanggal_mulai' => now()->toDateString(), 'tanggal_selesai' => now()->addDay()->toDateString()]);
        $url = "/api/events/{$this->event->id_event}/reregistration";
        $this->as(Role::ROLE_SEKRETARIAT)->postJson($url, ['id_registration' => $second->id_registration])->assertOk()
            ->assertJsonPath('data.id_registration', $first->id_registration)->assertJsonPath('data.invoice.status_pembayaran', 'Terverifikasi');
        $this->postJson($url, ['id_registration' => $first->id_registration])->assertStatus(409);

        $found = $this->getJson('/api/registrations/search?q='.$second->id_registration)->assertOk()->json('data');
        $this->assertSame([$first->id_registration], array_column($found, 'id_registration'));
        $this->assertSame('Terverifikasi', $found[0]['invoice']['status_pembayaran']);
    }

    public function test_reports_count_people_once_but_papers_separately(): void
    {
        [$first, $second] = $this->two();
        $this->decide($first, 'Diterima');
        $this->decide($second, 'Diterima');
        $reports = app(ReportService::class);
        $this->assertSame(1, $reports->registrations([])['total']);
        $this->assertSame(2, array_sum(array_column($reports->registrations([])['by_publication_option'], 'total')));
        $this->assertSame(1, $reports->participants([])['total_participants']);
        $this->assertSame(1, array_sum(array_column($reports->participants([])['by_country'], 'total')));
        $this->assertSame(2, $reports->abstracts([])['total']);
        $this->assertSame(2, $reports->invoices([])['total']);
        $this->assertSame(1, app(ArchiveService::class)->stats($this->event)['registrations']);

        $data = $this->as(Role::ROLE_SEKRETARIAT)->getJson('/api/directory/secretariat')->assertOk();
        $this->assertSame([2, 1], [$data->json('pagination.total'), $data->json('people')]);
        $this->assertNull($this->as(Role::ROLE_TIM_ABSTRAK)->getJson('/api/directory/reviewer')->assertOk()->json('people'));
        [$heads, $rows] = app(ParticipantDirectory::class)->export('secretariat', []);
        $this->assertCount(count($heads), $rows[0]);
    }

    public function test_participant_pages_follow_the_chosen_abstract(): void
    {
        [$first, $second] = $this->two();
        AbstractSubmission::where('id_registration', $second->id_registration)->update(['judul_abstrak' => 'Judul Kedua']);
        $full = $this->decide($first, 'Diterima');
        $this->decide($second, 'Diterima');
        $this->actingAs($this->user(Role::ROLE_PESERTA, '1'));

        foreach (['dashboard', 'abstract', 'payment', 'certificate', 'attendance', 'documents', 'registration', 'full-paper'] as $page) {
            $name = $page === 'payment' ? 'payment.checkout' : $page;
            $this->get(route("portal.participant.$name"))->assertOk();
            $this->get(route("portal.participant.$name", ['id_registration' => $second->id_registration]))->assertOk();
        }
        $this->get(route('portal.participant.payment.checkout'))->assertViewHas('registration', fn ($r) => $r->is($first))->assertViewHas('payFirst', null);
        $this->get(route('portal.participant.payment.checkout', ['id_registration' => $second->id_registration]))->assertViewHas('payFirst', fn ($i) => $i->is($full))->assertSee('Judul Kedua');
        $this->get(route('portal.participant.abstract', ['baru' => 1]))->assertViewHas('adding', true)
            ->assertViewHas('quotes', fn ($q) => (float) $q['Prosiding']['amount'] === 4125000.0 && (float) $q['Tidak']['amount'] === 625000.0);

        // Nomor milik orang lain diabaikan.
        $other = $this->registration('2');
        $this->get(route('portal.participant.abstract', ['id_registration' => $other->id_registration]))->assertViewHas('registration', fn ($r) => ! $r->is($other));
    }

    public function test_after_submitting_the_participant_is_invited_to_send_another(): void
    {
        $first = $this->registration('1');
        $abstract = $this->abstractFor($first);
        $page = fn (Registration $r) => $this->as(Role::ROLE_PESERTA, '1')->get(route('portal.participant.abstract', ['id_registration' => $r->id_registration, 'terkirim' => 1]))->assertOk();
        $title = __('asic-papers.sent.title');

        $page($first)->assertViewHas('sent', true)->assertSee($title)->assertSee('Rp 625.000')->assertSee(trans_choice('asic-papers.sent.left', 2, ['n' => 2]));
        $this->get(route('portal.participant.abstract'))->assertViewHas('sent', false)->assertDontSee($title);

        // Abstrak ketiga: kabar berhasil tetap ada, ajakannya tidak.
        $this->send($first)->assertCreated();
        $third = Registration::findOrFail($this->send($first)->assertCreated()->json('data.id_registration'));
        $page($third)->assertSee($title)->assertDontSee(__('asic-papers.sent.price'))->assertSee(__('asic-papers.limit', ['max' => 3]));

        // Sudah diputuskan: alamat lama tidak menampilkan kabar "terkirim" lagi.
        $abstract->update(['status_abstrak' => 'Diterima']);
        $page($first)->assertViewHas('sent', false)->assertDontSee($title);
    }

    public function test_faq_is_added_to_sites_that_already_have_their_information_pages(): void
    {
        $migration = require database_path('migrations/2026_12_23_100003_add_three_papers_faq.php');
        $migration->up();
        $this->assertDatabaseCount('faq', 0);

        DB::table('app_setting')->insert(['key' => 'info_content', 'value' => '{}']);
        $migration->up();
        $migration->up();
        $this->assertDatabaseCount('faq', 1);
        $this->get(route('public.faq'))->assertOk()->assertSee('50%');
    }
}
