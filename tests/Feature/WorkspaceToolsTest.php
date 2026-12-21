<?php

namespace Tests\Feature;

use App\Http\Controllers\DocumentTemplateController;
use App\Models\Attendance;
use App\Models\EventSession;
use App\Models\Faq;
use App\Models\Invoice;
use App\Models\ParticipantFile;
use App\Models\Registration;
use App\Models\Role;
use App\Services\DocumentRenderer;
use App\Support\CertificateLayout;
use App\Support\SubmissionLinks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsAsicFixtures;
use Tests\TestCase;

/** Tabel peserta per peran, slide, desain sertifikat, tautan makalah, dan pencarian. */
class WorkspaceToolsTest extends TestCase
{
    use BuildsAsicFixtures, RefreshDatabase;

    private Registration $presenter;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootAsic();
        $this->presenter = $this->registration('satu', [], ['first_name' => 'Rahasia', 'last_name' => 'Penulis']);
        $this->abstractFor($this->presenter, ['status_abstrak' => 'Diterima', 'judul_abstrak' => 'Biochar for Peat Soil', 'scope' => 'SM']);
        Invoice::create(['id_registration' => $this->presenter->id_registration, 'id_fee' => $this->fee()->id_fee, 'nomor_invoice' => 'INV-77', 'tanggal_invoice' => now(), 'tanggal_jatuh_tempo' => now()->addWeek(), 'total_tagihan' => 1400000, 'mata_uang' => 'IDR', 'status_pembayaran' => 'Menunggu Pembayaran']);
        $this->registration('dua', ['participation_type' => 'Listener', 'attendance_mode' => 'Daring']);
    }

    public function test_each_role_sees_its_own_table_and_nothing_else(): void
    {
        $roles = ['treasurer' => Role::ROLE_BENDAHARA, 'reviewer' => Role::ROLE_TIM_ABSTRAK, 'secretariat' => Role::ROLE_SEKRETARIAT, 'admin' => Role::ROLE_ADMIN, 'presentations' => Role::ROLE_SEKRETARIAT];
        foreach ($roles as $view => $role) {
            $this->as($role, 'staf')->getJson("/api/directory/$view")->assertOk()->assertJsonPath('success', true);
            $this->as(Role::ROLE_PESERTA, 'satu')->getJson("/api/directory/$view")->assertForbidden();
            $this->as(Role::ROLE_PESERTA, 'satu')->getJson("/api/directory/$view/export")->assertForbidden();
        }
        $this->as(Role::ROLE_TIM_ABSTRAK, 'staf')->getJson('/api/directory/treasurer')->assertForbidden();
        $this->as(Role::ROLE_BENDAHARA, 'staf')->getJson('/api/directory/reviewer')->assertForbidden();
        foreach (['/treasurer/participants' => Role::ROLE_BENDAHARA, '/reviewer/all' => Role::ROLE_TIM_ABSTRAK, '/secretariat/participants' => Role::ROLE_SEKRETARIAT, '/secretariat/presentations' => Role::ROLE_SEKRETARIAT, '/admin/participants' => Role::ROLE_ADMIN] as $url => $role) {
            $this->as($role, 'staf')->get($url)->assertOk();
        }
    }

    public function test_abstract_team_never_receives_the_author_identity(): void
    {
        $json = $this->as(Role::ROLE_TIM_ABSTRAK, 'staf')->getJson('/api/directory/reviewer')->assertOk()->getContent();
        $this->assertStringContainsString('Biochar for Peat Soil', $json);
        foreach (['Rahasia', 'Penulis', 'satu@example.test', 'Universitas Andalas'] as $secret) {
            $this->assertStringNotContainsString($secret, $json);
        }
        $this->as(Role::ROLE_TIM_ABSTRAK, 'staf')->getJson('/api/directory/reviewer?search=Rahasia')->assertOk()->assertJsonPath('pagination.total', 0);
    }

    public function test_filters_counts_search_and_excel_export(): void
    {
        $this->as(Role::ROLE_BENDAHARA, 'staf');
        $this->getJson('/api/directory/treasurer')->assertJsonPath('pagination.total', 2)->assertJsonPath('counts.Menunggu Pembayaran', 1)->assertJsonPath('counts.none', 1);
        $this->getJson('/api/directory/treasurer?payment=Menunggu Pembayaran')->assertJsonPath('pagination.total', 1)->assertJsonPath('data.0.invoice', 'INV-77')->assertJsonPath('counts.none', 1);
        $this->getJson('/api/directory/treasurer?search=rahasia INV-77')->assertJsonPath('pagination.total', 1);
        $this->getJson('/api/directory/treasurer?search=%25')->assertJsonPath('pagination.total', 0);
        $response = $this->get('/api/directory/treasurer/export?type=Listener')->assertOk();
        $this->assertStringStartsWith('PK', $response->getContent());
    }

    public function test_only_powerpoint_is_accepted_and_the_secretariat_finds_it(): void
    {
        $url = "/api/registrations/{$this->presenter->id_registration}/files";
        $this->as(Role::ROLE_PESERTA, 'satu')->postJson($url, ['jenis_file' => 'Presentasi', 'file' => UploadedFile::fake()->create('a.pdf', 20, 'application/pdf')])->assertUnprocessable()->assertJsonValidationErrors('file');
        $this->as(Role::ROLE_PESERTA, 'satu')->postJson($url, ['jenis_file' => 'Presentasi', 'file' => UploadedFile::fake()->create('slide.ppt', 20, 'application/vnd.ms-powerpoint')])->assertCreated();
        $this->assertSame(1, ParticipantFile::count());

        $this->as(Role::ROLE_SEKRETARIAT, 'staf')->getJson('/api/directory/presentations?uploaded=1&scope=SM')->assertOk()->assertJsonPath('pagination.total', 1)->assertJsonPath('data.0.file.name', 'slide.ppt');
        $this->as(Role::ROLE_SEKRETARIAT, 'staf')->getJson('/api/directory/presentations?uploaded=0')->assertJsonPath('pagination.total', 0);
        $this->as(Role::ROLE_SEKRETARIAT, 'staf')->get('/secretariat/presentations/zip')->assertOk()->assertHeader('content-type', 'application/zip');
        $this->as(Role::ROLE_PESERTA, 'satu')->get('/secretariat/presentations/zip')->assertForbidden();
    }

    public function test_abstracts_must_be_word_files(): void
    {
        $pending = $this->registration('tiga');
        $data = ['judul_abstrak' => 'Judul', 'scope' => 'CP', 'metode_presentasi' => 'Oral'];
        $this->as(Role::ROLE_PESERTA, 'tiga')->postJson("/api/registrations/{$pending->id_registration}/abstract", $data + ['file_abstrak' => UploadedFile::fake()->create('a.pdf', 20, 'application/pdf')])
            ->assertUnprocessable()->assertJsonValidationErrors('file_abstrak');
    }

    public function test_listeners_cannot_be_marked_as_having_presented(): void
    {
        $session = EventSession::create(['id_event' => $this->event->id_event, 'nama_sesi' => 'Plenary', 'waktu' => now(), 'waktu_selesai' => now()->addHour(), 'qr_token' => 'tok-1']);
        $mark = fn (Registration $r) => $this->as(Role::ROLE_SEKRETARIAT, 'staf')->patchJson('/api/attendance/'.Attendance::create(['id_registration' => $r->id_registration, 'id_session' => $session->id_session, 'status_kehadiran' => 'Hadir', 'tanggal_check_in' => now()])->id_attendance.'/presentation', ['status_presentasi' => 'Sudah']);

        $mark(Registration::where('participation_type', 'Listener')->firstOrFail())->assertUnprocessable();
        $mark($this->presenter)->assertOk();
    }

    public function test_certificate_layout_is_cleaned_saved_and_used_in_the_pdf(): void
    {
        $layout = CertificateLayout::default();
        $layout['elements'] = [
            ['id' => 'a', 'type' => 'text', 'text' => 'Untuk {name} <script>x</script>', 'x' => 9999, 'y' => 10, 'w' => 100, 'size' => 500, 'color' => 'red', 'font' => 'evil'],
            ['id' => 'b', 'type' => 'text', 'text' => 'Judul: {paper_title}', 'x' => 10, 'y' => 40, 'w' => 100],
            ['id' => 'c', 'type' => 'image', 'source' => '../../.env', 'x' => 1, 'y' => 1, 'w' => 10, 'h' => 10],
        ];
        $this->as(Role::ROLE_SEKRETARIAT, 'staf')->putJson('/api/certificate-layout', ['layout' => $layout])->assertForbidden();
        $saved = $this->as(Role::ROLE_ADMIN, 'staf')->putJson('/api/certificate-layout', ['layout' => $layout])->assertOk()->json('data.elements');
        $this->assertCount(2, $saved);
        $this->assertSame([297, 90, '#17261D', 'carlito'], [$saved[0]['x'], $saved[0]['size'], $saved[0]['color'], $saved[0]['font']]);

        $context = ['name' => 'Dr. Uji'] + DocumentTemplateController::sampleContext('1');
        $html = app(DocumentRenderer::class)->html('Sertifikat', $context);
        $this->assertStringContainsString('Untuk Dr. Uji &lt;script&gt;', $html);
        $this->assertStringContainsString('Judul: Effect of Biochar', $html);
        $this->assertStringNotContainsString('Judul:', app(DocumentRenderer::class)->html('Sertifikat', ['is_presenter' => false] + $context));

        $url = $this->as(Role::ROLE_ADMIN, 'staf')->postJson('/api/certificate-layout/draft', ['layout' => $layout])->assertOk()->json('data.url');
        $this->assertStringStartsWith('%PDF', $this->get($url)->assertOk()->getContent());
        $source = $this->as(Role::ROLE_ADMIN, 'staf')->postJson('/api/certificate-layout/assets', ['image' => UploadedFile::fake()->image('latar.png', 300, 200)])->assertCreated()->json('data.source');
        Storage::disk('local')->assertExists(CertificateLayout::FOLDER.'/'.$source);
        $this->as(Role::ROLE_ADMIN, 'staf')->get("/api/certificate-layout/assets/$source")->assertOk()->assertHeader('content-type', 'image/png');
        $this->as(Role::ROLE_PESERTA, 'satu')->get("/api/certificate-layout/assets/$source")->assertForbidden();
        $this->as(Role::ROLE_ADMIN, 'staf')->deleteJson('/api/certificate-layout')->assertOk();
        $this->assertSame(CertificateLayout::default(), CertificateLayout::current());
    }

    public function test_paper_links_reach_only_participants_who_chose_a_publication(): void
    {
        $this->as(Role::ROLE_PESERTA, 'satu')->get('/participant/files/full-paper')->assertOk()->assertSee(__('asic-participant.portal.full_paper.paper_soon'));
        $this->as(Role::ROLE_SEKRETARIAT, 'staf')->putJson('/api/content/submission-links', ['Prosiding' => 'http://tidak-aman.test'])->assertUnprocessable();
        $this->as(Role::ROLE_SEKRETARIAT, 'staf')->putJson('/api/content/submission-links', ['Prosiding' => 'https://kirim.example/prosiding', 'Jurnal' => null])->assertOk();
        $this->assertSame('https://kirim.example/prosiding', SubmissionLinks::all()['Prosiding']);

        $this->as(Role::ROLE_PESERTA, 'satu')->get('/participant/files/full-paper')->assertOk()->assertSee('https://kirim.example/prosiding');
        $this->presenter->update(['publication_option' => 'Tidak']);
        $this->as(Role::ROLE_PESERTA, 'satu')->get('/participant/files/full-paper')->assertOk()->assertDontSee('https://kirim.example/prosiding');
    }

    public function test_field_trip_choice_is_stored_for_onsite_participants_only(): void
    {
        foreach (['Luring' => true, 'Daring' => null] as $mode => $expected) {
            $this->fee(['attendance_mode' => $mode, 'tujuan_publikasi' => 'Tidak', 'registration_type' => 'Student']);
            $this->user(Role::ROLE_PESERTA, 'trip'.$mode)->participant()->create(['first_name' => 'T', 'last_name' => $mode, 'country' => 'Indonesia']);
            $id = $this->as(Role::ROLE_PESERTA, 'trip'.$mode)->postJson('/api/registrations', ['id_event' => $this->event->id_event, 'id_period' => $this->period->id_period, 'registration_type' => 'Student', 'attendance_mode' => $mode, 'participation_type' => 'Listener', 'publication_option' => 'Tidak', 'field_trip' => true])->assertCreated()->json('data.id_registration');
            $this->assertSame($expected, Registration::findOrFail($id)->field_trip);
        }
    }

    public function test_information_search_finds_published_content_only(): void
    {
        $faq = Faq::create(['id_event' => $this->event->id_event, 'pertanyaan_id' => 'Bagaimana syarat sertifikat?', 'jawaban_id' => 'Isi daftar hadir <b>sesi</b>.', 'status' => 'Dipublikasikan']);
        Faq::create(['id_event' => $this->event->id_event, 'pertanyaan_id' => 'Sertifikat rahasia', 'jawaban_id' => 'x', 'status' => 'Draft']);

        $this->withSession(['locale' => 'id'])->get('/search?q=SERTIFIKAT+hadir')->assertOk()->assertSee('Bagaimana syarat sertifikat?')->assertSee('#faq-'.$faq->id_faq, false)->assertDontSee('rahasia')->assertDontSee('<b>sesi</b>', false);
        $this->getJson('/search?q=sertifikat')->assertOk()->assertJsonPath('data.0.title', 'Bagaimana syarat sertifikat?');
        $this->get('/search?q=%3Cscript%3Ealert(1)%3C/script%3E')->assertOk()->assertDontSee('<script>alert(1)', false);
        $this->get('/search')->assertOk();
    }
}
