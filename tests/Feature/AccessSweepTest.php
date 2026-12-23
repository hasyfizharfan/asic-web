<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\DocumentTemplate;
use App\Models\EventSession;
use App\Models\Invoice;
use App\Models\IssuedDocument;
use App\Models\ParticipantFile;
use App\Models\PaymentProof;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route as Router;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsAsicFixtures;
use Tests\TestCase;
use ZipArchive;

/**
 * Audit keamanan 23 Des 2026: setiap rute API dipanggil dengan data milik peserta 1.
 * Rute baru yang terbuka untuk orang lain akan menggagalkan tes ini sampai diputuskan dengan sadar.
 */
class AccessSweepTest extends TestCase
{
    use BuildsAsicFixtures;
    use RefreshDatabase;

    /** @var array<string, int|string> */
    private array $ids = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootAsic();
        Notification::fake();
        Storage::fake('local');
        $fee = $this->fee();
        $r = $this->registration('1');
        $this->abstractFor($r);
        $invoice = Invoice::where('id_registration', $r->id_registration)->first() ?? Invoice::create(['id_registration' => $r->id_registration, 'id_fee' => $fee->id_fee, 'nomor_invoice' => 'INV-1', 'total_tagihan' => 100, 'mata_uang' => 'IDR', 'tanggal_invoice' => now(), 'tanggal_jatuh_tempo' => now()->addWeek(), 'status_pembayaran' => 'Menunggu Pembayaran']);
        Storage::disk('local')->put('x.pdf', '%PDF-1.4');
        $proof = PaymentProof::create(['id_invoice' => $invoice->id_invoice, 'file_bukti' => 'x.pdf', 'tanggal_upload' => now(), 'nominal_transfer' => 100]);
        $doc = IssuedDocument::create(['id_template' => DocumentTemplate::value('id_template') ?? DocumentTemplate::create(['id_event' => $this->event->id_event, 'jenis_dokumen' => 'Invoice', 'nama_template' => 'T', 'file_template' => 't.pdf', 'status' => 'Aktif', 'tanggal_upload' => now()])->id_template, 'id_registration' => $r->id_registration, 'jenis_dokumen' => 'Invoice', 'nomor_dokumen' => 'N1', 'file_document' => 'x.pdf', 'tanggal_terbit' => now()]);
        $file = ParticipantFile::create(['id_registration' => $r->id_registration, 'jenis_file' => 'Presentasi', 'nama_file' => 'x.pptx', 'file_path' => 'x.pdf', 'tanggal_upload' => now()]);
        $session = EventSession::create(['id_event' => $this->event->id_event, 'nama_sesi' => 'Pleno', 'waktu' => now()->subHour(), 'waktu_selesai' => now()->addHour(), 'lokasi' => 'Aula', 'qr_token' => 'SESI-1']);
        $att = Attendance::create(['id_registration' => $r->id_registration, 'id_session' => $session->id_session, 'status_kehadiran' => 'Hadir', 'waktu_scan' => now()]);
        $this->registration('2');
        $this->ids = ['id_registration' => $r->id_registration, 'id_invoice' => $invoice->id_invoice, 'id_payment_proof' => $proof->id_payment_proof, 'id_document' => $doc->id_document,
            'id_file' => $file->id_file, 'id_session' => $session->id_session, 'id_attendance' => $att->id_attendance, 'id_event' => $this->event->id_event, 'id_abstract' => 1, 'id_abstrak' => 1, 'id_fee' => $fee->id_fee,
            'id_user' => $r->participant->id_user, 'view' => 'secretariat', 'file_type' => 'ttd'];
    }

    /** @return list<Route> */
    private function apiRoutes(): array
    {
        return array_values(array_filter(iterator_to_array(Router::getRoutes()), fn (Route $r) => str_starts_with($r->uri(), 'api/')
            && collect($r->gatherMiddleware())->contains(fn ($m) => is_string($m) && str_starts_with($m, 'auth')) && $r->uri() !== 'api/logout'));
    }

    private function url(Route $r): string
    {
        return '/'.preg_replace_callback('/\{(\w+)\??\}/', fn ($m) => (string) ($this->ids[$m[1]] ?? 1), $r->uri());
    }

    private function hit(Route $r): int
    {
        DB::beginTransaction();
        ob_start();
        $status = $this->json($r->methods()[0], $this->url($r))->getStatusCode();
        ob_end_clean();
        DB::rollBack();

        return $status;
    }

    /** @return list<string> rute yang tidak menjawab 401/403/404 */
    private function openRoutes(bool $getOnly = false): array
    {
        $open = [];
        foreach ($this->apiRoutes() as $r) {
            if ((! $getOnly || $r->methods()[0] === 'GET') && ! in_array($status = $this->hit($r), [401, 403, 404], true)) {
                $open[] = "$status {$r->methods()[0]} {$r->uri()}";
            }
        }

        return $open;
    }

    public function test_guests_reach_no_protected_api_route(): void
    {
        $this->assertGreaterThan(100, count($this->apiRoutes()));
        $this->assertSame([], $this->openRoutes());
    }

    public function test_another_participant_cannot_reach_someone_elses_data(): void
    {
        $this->as(Role::ROLE_PESERTA, '2');

        // Yang tersisa hanya data milik sendiri, informasi umum, atau isian yang ditolak validasi sebelum pemiliknya diperiksa.
        $this->assertEqualsCanonicalizing([
            '200 GET api/me', '422 PUT api/me/profile', '422 PUT api/me/password',
            '200 GET api/me/notifications', '200 GET api/me/notifications/unread-count', '200 POST api/me/notifications/read-all',
            '200 GET api/registrations', '422 POST api/registrations', '200 GET api/events/{id_event}/sessions', '422 POST api/attendance/scan',
            '200 GET api/announcements', '200 GET api/communication-channels',
            '422 POST api/registrations/{id_registration}/abstract', '422 POST api/registrations/{id_registration}/papers',
            '422 POST api/registrations/{id_registration}/files', '422 POST api/invoices/{id_invoice}/payment-proofs',
        ], $this->openRoutes());
        $this->assertStringNotContainsString('Santoso 1', $this->getJson('/api/registrations')->getContent());
    }

    public function test_uploads_to_someone_elses_registration_are_refused(): void
    {
        $this->as(Role::ROLE_PESERTA, '2');
        $word = UploadedFile::fake()->create('a.docx', 20, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $abstract = ['judul_abstrak' => 'Milik orang', 'scope' => 'CP', 'metode_presentasi' => 'Oral', 'publication_option' => 'Prosiding', 'file_abstrak' => $word];
        $r = $this->ids['id_registration'];

        $this->postJson("/api/registrations/$r/abstract", $abstract)->assertForbidden();
        $this->postJson("/api/registrations/$r/papers", $abstract)->assertForbidden();
        $this->postJson("/api/registrations/$r/files", ['jenis_file' => 'Presentasi', 'file' => UploadedFile::fake()->create('a.pptx', 20, 'application/vnd.openxmlformats-officedocument.presentationml.presentation')])->assertForbidden();
        $this->postJson("/api/invoices/{$this->ids['id_invoice']}/payment-proofs", ['file_bukti' => UploadedFile::fake()->create('a.pdf', 20, 'application/pdf')])->assertForbidden();
    }

    public function test_session_qr_code_is_only_visible_to_attendance_staff(): void
    {
        $list = "/api/events/{$this->ids['id_event']}/sessions";
        $qr = "/api/sessions/{$this->ids['id_session']}/qr";
        foreach ([Role::ROLE_PESERTA, Role::ROLE_BENDAHARA, Role::ROLE_TIM_ABSTRAK] as $role) {
            $this->as($role, '2');
            $this->assertStringNotContainsString('SESI-1', $this->getJson($list)->assertOk()->getContent());
            $this->getJson($qr)->assertForbidden();
        }
        $own = $this->as(Role::ROLE_PESERTA, '1')->getJson("/api/registrations/{$this->ids['id_registration']}/sessions")->assertOk();
        $this->assertStringNotContainsString('SESI-1', $own->getContent());
        foreach ([Role::ROLE_SEKRETARIAT, Role::ROLE_ADMIN] as $role) {
            $this->as($role)->getJson($list)->assertOk()->assertJsonPath('data.0.qr_token', 'SESI-1');
            $this->getJson($qr)->assertOk()->assertJsonPath('data.qr_token', 'SESI-1');
        }
    }

    public function test_abstract_team_never_sees_who_wrote_an_abstract(): void
    {
        IssuedDocument::where('id_document', $this->ids['id_document'])->update(['jenis_dokumen' => 'LOA']);
        $this->as(Role::ROLE_TIM_ABSTRAK)->getJson("/api/documents/{$this->ids['id_document']}/download")->assertForbidden();
        foreach ($this->apiRoutes() as $r) {
            if ($r->methods()[0] === 'GET' && ($res = $this->json('GET', $this->url($r)))->getStatusCode() === 200) {
                $this->assertDoesNotMatchRegularExpression('/Santoso 1|peserta1@/', $this->text((string) $res->baseResponse->getContent()), $r->uri());
            }
        }
        $this->assertStringContainsString('Santoso 1', $this->text((string) $this->as(Role::ROLE_SEKRETARIAT)->get('/api/exports/abstracts')->assertOk()->baseResponse->getContent()));
        // Mencari nama penulis pun tidak memberi petunjuk.
        $this->assertStringNotContainsString('Smart Irrigation', $this->text((string) $this->as(Role::ROLE_TIM_ABSTRAK)->get('/api/exports/abstracts?search=Santoso')->baseResponse->getContent()));
    }

    /** Isi Excel dibongkar dulu, selain itu apa adanya. */
    private function text(string $body): string
    {
        if (! str_starts_with($body, 'PK')) {
            return $body;
        }
        $path = tempnam(sys_get_temp_dir(), 'x');
        file_put_contents($path, $body);
        $zip = new ZipArchive;
        $zip->open($path);
        $text = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        unlink($path);

        return $text;
    }
}
