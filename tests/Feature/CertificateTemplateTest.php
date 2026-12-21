<?php

namespace Tests\Feature;

use App\Http\Controllers\DocumentTemplateController;
use App\Models\DigitalSignature;
use App\Models\Role;
use App\Services\DocumentRenderer;
use App\Support\CertificateLayout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsAsicFixtures;
use Tests\TestCase;

/** Sertifikat dari template unggahan: letak isian peserta serta tanda tangan dan stempel siapa saja. */
class CertificateTemplateTest extends TestCase
{
    use BuildsAsicFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootAsic();
    }

    public function test_template_keeps_its_own_shape_and_only_known_parts_are_saved(): void
    {
        [$chair, $dean] = [$this->signer('Ketua', true), $this->signer('Dekan')];
        $template = $this->template(1200, 600);
        $elements = [
            ['id' => 'name', 'x' => 9999, 'y' => 40, 'w' => 200, 'size' => 500, 'color' => 'red', 'font' => 'evil', 'text' => '<script>'],
            ['id' => "signature-$chair", 'x' => 20, 'y' => 100, 'w' => 40, 'h' => 20], ['id' => "stamp-$chair", 'x' => 10, 'y' => 100, 'w' => 25, 'h' => 25],
            ['id' => "signature-$dean", 'x' => 200, 'y' => 100, 'w' => 40, 'h' => 20],
            ['id' => "stamp-$dean", 'x' => 1, 'y' => 1, 'w' => 10, 'h' => 10], ['id' => 'signature-999'], ['id' => '../../.env'], ['id' => 'fixed-title', 'locked' => true, 'text' => 'Palsu'],
        ];
        $this->as(Role::ROLE_SEKRETARIAT, 'staf')->putJson('/api/certificate-layout', ['layout' => compact('template', 'elements')])->assertForbidden();
        $saved = $this->as(Role::ROLE_ADMIN, 'staf')->putJson('/api/certificate-layout', ['layout' => compact('template', 'elements')])->assertOk()->json('data');

        $this->assertEquals([297, 148.5], [$saved['width'], $saved['height']]);
        $this->assertSame(['name', "signature-$chair", "stamp-$chair", "signature-$dean"], array_column($saved['elements'], 'id'));
        $this->assertEquals([297, 90, '#17261D', 'carlito', '{name}'], [$saved['elements'][0]['x'], $saved['elements'][0]['size'], $saved['elements'][0]['color'], $saved['elements'][0]['font'], $saved['elements'][0]['text']]);

        $context = ['name' => 'Dr. <b>Uji</b>'] + DocumentTemplateController::sampleContext('1');
        $html = app(DocumentRenderer::class)->html('Sertifikat', $context);
        $this->assertStringContainsString('Dr. &lt;b&gt;Uji&lt;/b&gt;', $html);
        $this->assertSame(4, substr_count($html, '<img'));
        $this->assertStringNotContainsString('is awarded to', $html);
        $pdf = app(DocumentRenderer::class)->render('Sertifikat', $context);
        $this->assertMatchesRegularExpression('~/MediaBox \[0\.000 0\.000 841\.890 420\.945\]~', $pdf);
        $this->assertSame(1, preg_match_all('~/Type\s*/Page\b(?!s)~', $pdf));
    }

    public function test_upload_accepts_images_of_a_sensible_shape_only(): void
    {
        $send = fn ($file, string $role = Role::ROLE_ADMIN) => $this->as($role, 'staf')->postJson('/api/certificate-layout/assets', ['template' => $file]);
        $send(UploadedFile::fake()->image('tegak.png', 900, 1200))->assertCreated()->assertJsonPath('data.height', 297)->assertJsonPath('data.width', 222.75);
        $send(UploadedFile::fake()->image('panjang.png', 3000, 500))->assertUnprocessable()->assertJsonValidationErrors('template');
        $send(UploadedFile::fake()->image('kecil.png', 300, 200))->assertUnprocessable();
        $send(UploadedFile::fake()->create('a.docx', 20))->assertUnprocessable();
        $send(UploadedFile::fake()->image('a.png', 900, 600), Role::ROLE_SEKRETARIAT)->assertForbidden();
    }

    public function test_without_a_template_the_built_in_design_is_used(): void
    {
        $context = DocumentTemplateController::sampleContext('CERT-1');
        $renderer = app(DocumentRenderer::class);
        $html = $renderer->html('Sertifikat', $context);
        foreach (['is awarded to', 'as Oral Presenter', 'Effect of Biochar', 'CERT-1'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertStringNotContainsString('Effect of Biochar', $renderer->html('Sertifikat', ['is_presenter' => false] + $context));

        // Susunan lama (sebelum memakai template unggahan) tidak dipakai lagi.
        CertificateLayout::save(['template' => $this->template(1200, 800), 'elements' => [['id' => 'name']]]);
        $this->assertNotNull(CertificateLayout::current()['template']);
        $this->as(Role::ROLE_ADMIN, 'staf')->deleteJson('/api/certificate-layout')->assertOk();
        $this->assertSame(CertificateLayout::default(), CertificateLayout::current());
    }

    public function test_long_names_shrink_to_one_line(): void
    {
        $e = ['id' => 'name', 'size' => 30, 'w' => 150, 'bold' => true, 'italic' => false, 'font' => 'carlito'];
        $this->assertEquals(30, CertificateLayout::fit($e, 'Dr. Uji'));
        $size = CertificateLayout::fit($e, 'Prof. Dr. Ir. Muhammad Abdurrahman Alexander Wicaksono, S.P., M.Si., Ph.D.');
        $this->assertTrue($size < 20 && $size >= 6);
    }

    public function test_admin_manages_extra_signers(): void
    {
        $data = ['nama' => 'Prof. Contoh', 'jabatan' => 'Dekan', 'file_ttd' => UploadedFile::fake()->image('a.png', 200, 80), 'file_stempel' => UploadedFile::fake()->image('b.png', 80, 80)];
        $this->as(Role::ROLE_BENDAHARA, 'staf')->post('/api/digital-signatures/signers', $data, ['Accept' => 'application/json'])->assertForbidden();
        $cards = $this->as(Role::ROLE_ADMIN, 'staf')->post('/api/digital-signatures/signers', $data, ['Accept' => 'application/json'])->assertCreated()->json('cards');
        $this->assertSame('Prof. Contoh', end($cards)['name']);
        $this->assertSame(['chair', 'treasurer', null], array_column($cards, 'letters'));

        $signer = DigitalSignature::whereNull('id_role')->firstOrFail();
        $old = $signer->file_ttd;
        $this->as(Role::ROLE_ADMIN, 'staf')->post("/api/digital-signatures/signers/{$signer->id_signature}", ['nama' => 'Prof. Baru', 'file_ttd' => UploadedFile::fake()->image('c.png', 200, 80)], ['Accept' => 'application/json'])->assertOk();
        Storage::disk('local')->assertMissing($old);
        $this->assertSame(['Prof. Baru', $signer->file_stempel], [$signer->fresh()->nama, $signer->fresh()->file_stempel]);
        $this->as(Role::ROLE_ADMIN, 'staf')->get("/api/digital-signatures/{$signer->id_signature}/files/ttd")->assertOk();
        $this->as(Role::ROLE_PESERTA, 'satu')->getJson("/api/digital-signatures/{$signer->id_signature}/files/ttd")->assertForbidden();

        // Yang sedang dipakai di sertifikat tidak bisa dihapus.
        CertificateLayout::save(['elements' => [['id' => 'name'], ['id' => "signature-{$signer->id_signature}"]]]);
        $this->as(Role::ROLE_ADMIN, 'staf')->deleteJson("/api/digital-signatures/{$signer->id_signature}")->assertUnprocessable();
        CertificateLayout::reset();
        $this->as(Role::ROLE_ADMIN, 'staf')->deleteJson("/api/digital-signatures/{$signer->id_signature}")->assertOk();
        $this->assertNull($signer->fresh());
    }

    public function test_the_chair_signature_can_be_replaced_but_not_deleted_and_shared_files_survive(): void
    {
        $role = Role::where('nama_role', Role::ROLE_ADMIN)->firstOrFail();
        $treasurer = Role::where('nama_role', Role::ROLE_BENDAHARA)->firstOrFail();
        Storage::disk('local')->put('signatures/stempel/sama.png', 'x');
        $chair = DigitalSignature::create(['id_role' => $role->id_role, 'file_ttd' => 'signatures/ttd/k.png', 'file_stempel' => 'signatures/stempel/sama.png', 'tanggal_upload' => now()]);
        DigitalSignature::create(['id_role' => $treasurer->id_role, 'file_ttd' => 'signatures/ttd/b.png', 'file_stempel' => 'signatures/stempel/sama.png', 'tanggal_upload' => now()]);

        $this->as(Role::ROLE_ADMIN, 'staf')->post("/api/digital-signatures/signers/{$chair->id_signature}", ['file_stempel' => UploadedFile::fake()->image('b.png', 80, 80)], ['Accept' => 'application/json'])->assertOk();
        Storage::disk('local')->assertExists('signatures/stempel/sama.png');
        $this->as(Role::ROLE_ADMIN, 'staf')->deleteJson("/api/digital-signatures/{$chair->id_signature}")->assertUnprocessable();
    }

    private function template(int $w, int $h): string
    {
        return $this->as(Role::ROLE_ADMIN, 'staf')->postJson('/api/certificate-layout/assets', ['template' => UploadedFile::fake()->image('tpl.png', $w, $h)])->assertCreated()->json('data.template');
    }

    private function signer(string $name, bool $stamp = false): int
    {
        $path = UploadedFile::fake()->image('t.png', 100, 50)->store('signatures/ttd', 'local');

        return DigitalSignature::create(['nama' => $name, 'file_ttd' => $path, 'file_stempel' => $stamp ? $path : null, 'tanggal_upload' => now()])->id_signature;
    }
}
