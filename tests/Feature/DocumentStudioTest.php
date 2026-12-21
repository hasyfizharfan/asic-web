<?php

namespace Tests\Feature;

use App\Http\Controllers\DocumentTemplateController;
use App\Models\Invoice;
use App\Models\IssuedDocument;
use App\Models\Role;
use App\Services\DocumentRenderer;
use App\Services\DocumentService;
use App\Support\CertificateLayout;
use App\Support\SignatureLayout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\BuildsAsicFixtures;
use Tests\TestCase;

/** Papan letak tanda tangan & stempel, surat satu halaman, dan pembuatan ulang dokumen terbit. */
class DocumentStudioTest extends TestCase
{
    use BuildsAsicFixtures, RefreshDatabase;

    private const PIXEL = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootAsic();
    }

    public static function letters(): array
    {
        return array_combine(SignatureLayout::DOCUMENTS, array_map(fn ($d) => [$d], SignatureLayout::DOCUMENTS));
    }

    #[DataProvider('letters')]
    public function test_signed_letters_fit_one_page_even_with_long_content(string $jenis): void
    {
        $sample = DocumentTemplateController::sampleContext('001/CP/4th ASIC/2027');
        $this->assertSame(1, $this->pages(app(DocumentRenderer::class)->render($jenis, $sample)));

        $long = ['name' => 'Prof. Dr. Ir. Muhammad Abdurrahman Alexander Wicaksono, S.P., M.Si., Ph.D.', 'abstract_title' => trim(str_repeat('Integrated Management of Shallot Growth in Lowland Peat Soil ', 5))] + $sample;
        $this->assertSame(1, $this->pages(app(DocumentRenderer::class)->render($jenis, $long)));
    }

    public function test_only_admin_opens_and_saves_the_signature_board(): void
    {
        $draft = ['jenis' => 'LOA', 'layout' => ['gap' => 24]];
        foreach ([Role::ROLE_SEKRETARIAT, Role::ROLE_BENDAHARA, Role::ROLE_TIM_ABSTRAK, Role::ROLE_PESERTA] as $role) {
            $this->as($role, 'x'.$role)->putJson('/api/signature-layout', ['layouts' => ['LOA' => []]])->assertForbidden();
            $this->as($role, 'x'.$role)->postJson('/api/signature-layout/draft', $draft)->assertForbidden();
            $this->as($role, 'x'.$role)->getJson('/api/signature-layout/assets/LOA/signature')->assertForbidden();
            $this->as($role, 'x'.$role)->get('/admin/letters')->assertForbidden();
        }
        $this->as(Role::ROLE_ADMIN, 'staf')->get('/admin/letters')->assertOk();
        $this->as(Role::ROLE_ADMIN, 'staf')->get('/admin/certificate')->assertOk();
        $url = $this->as(Role::ROLE_ADMIN, 'staf')->postJson('/api/signature-layout/draft', $draft)->assertOk()->json('data.url');
        $this->assertStringStartsWith('%PDF', $this->get($url)->assertOk()->getContent());
        $this->as(Role::ROLE_ADMIN, 'staf')->postJson('/api/signature-layout/draft', ['jenis' => 'Lain', 'layout' => ['gap' => 20]])->assertUnprocessable();
    }

    public function test_layout_is_cleaned_and_other_documents_are_kept(): void
    {
        SignatureLayout::save(['Receipt' => ['gap' => 30]]);
        $this->as(Role::ROLE_ADMIN, 'staf')->putJson('/api/signature-layout', ['layouts' => [
            'LOA' => ['align' => 'evil', 'gap' => 999, 'stamp' => ['x' => 9999, 'w' => 'x', 'visible' => false]], 'Asing' => ['gap' => 20],
        ]])->assertOk();

        $all = SignatureLayout::all();
        $this->assertSame(SignatureLayout::DOCUMENTS, array_keys($all));
        $this->assertEquals(['right', 45, 130, 25, false], [$all['LOA']['align'], $all['LOA']['gap'], $all['LOA']['stamp']['x'], $all['LOA']['stamp']['w'], $all['LOA']['stamp']['visible']]);
        $this->assertEquals(30, $all['Receipt']['gap']);
    }

    public function test_images_keep_their_shape_and_follow_the_chosen_order(): void
    {
        $signer = ['ttd' => self::PIXEL, 'stempel' => self::PIXEL];
        $layout = SignatureLayout::clean(['signature' => ['x' => 0, 'y' => 0, 'w' => 40, 'h' => 20], 'stamp_on_top' => true, 'align' => 'left']);
        $render = SignatureLayout::render($layout, $signer);
        $this->assertStringContainsString('left:10.00mm;top:0.00mm;width:20.00mm;height:20.00mm', $render['images'][0]['style']);
        $this->assertSame(0, $render['left']);

        $layout['stamp']['visible'] = false;
        $this->assertCount(1, SignatureLayout::render($layout, $signer)['images']);
    }

    public function test_refresh_rebuilds_the_pdf_without_changing_the_document(): void
    {
        $reg = $this->registration('lama');
        $this->abstractFor($reg, ['status_abstrak' => 'Diterima']);
        Invoice::create(['id_registration' => $reg->id_registration, 'id_fee' => $this->fee()->id_fee, 'nomor_invoice' => 'INV-9', 'tanggal_invoice' => now(), 'tanggal_jatuh_tempo' => now()->addWeek(), 'total_tagihan' => 500000, 'mata_uang' => 'IDR', 'status_pembayaran' => 'Menunggu Pembayaran']);
        $document = app(DocumentService::class)->issue($reg->fresh(), 'LOA');
        $disk = Storage::disk('local');
        $disk->put($document->file_document, 'versi lama');
        $before = $document->fresh()->getAttributes();
        $notifications = DB::table('notifications')->count();

        $this->artisan('asic:documents-refresh')->assertSuccessful();

        $this->assertStringStartsWith('%PDF', $disk->get($document->file_document));
        $this->assertSame($before, $document->fresh()->getAttributes());
        $this->assertSame([1, $notifications], [IssuedDocument::count(), DB::table('notifications')->count()]);
    }

    public function test_refresh_keeps_the_revision_note_of_a_repriced_invoice(): void
    {
        $reg = $this->registration('telat');
        Invoice::create(['id_registration' => $reg->id_registration, 'id_fee' => $this->fee()->id_fee, 'nomor_invoice' => 'INV-10', 'tanggal_invoice' => now(), 'tanggal_jatuh_tempo' => now()->addWeek(), 'total_tagihan' => 500000, 'mata_uang' => 'IDR', 'status_pembayaran' => 'Menunggu Pembayaran']);
        $documents = app(DocumentService::class);
        $extra = ['items' => [], 'invoice_due' => now()->addWeek()->toDateString(), 'total' => 500000, 'currency' => 'IDR'];
        $documents->issue($reg->fresh(), 'Invoice', $extra, 'INV-10');
        $document = $documents->reissue($reg->fresh(), 'Invoice', $extra, 'INV-10');
        $context = null;
        $this->mock(DocumentRenderer::class)->shouldReceive('render')->once()->andReturnUsing(function (string $jenis, array $c) use (&$context) {
            $context = $c;

            return '%PDF-uji';
        });

        $this->assertTrue(app(DocumentService::class)->refresh($document->fresh()));
        $this->assertStringContainsString('the payment deadline for the previous rate has passed', $context['revision_note']);
        $this->assertSame('INV-10', $context['nomor']);
    }

    public function test_certificate_accepts_shapes_and_paper_colour(): void
    {
        $clean = CertificateLayout::clean(['paper' => '#FFF8E1', 'elements' => [['id' => 's', 'type' => 'shape', 'x' => 5, 'y' => 5, 'w' => 50, 'h' => 10, 'color' => '#0A4527']]] + CertificateLayout::default());
        $this->assertSame(['#FFF8E1', 'shape'], [$clean['paper'], $clean['elements'][0]['type']]);
        $this->assertSame('#FFFFFF', strtoupper(CertificateLayout::clean(['paper' => 'url(x)'] + CertificateLayout::default())['paper']));
    }

    private function pages(string $pdf): int
    {
        return preg_match_all('~/Type\s*/Page\b(?!s)~', $pdf);
    }
}
