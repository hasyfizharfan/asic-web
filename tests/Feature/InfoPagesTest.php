<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventContent;
use App\Models\Faq;
use App\Models\ImportantDate;
use App\Models\LegalDocument;
use App\Models\UserConsent;
use App\Services\PublicContent;
use App\Support\RichText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsAsicFixtures;
use Tests\TestCase;

/** Halaman informasi publik: isi resmi (asic:info-content), menu bagian, format teks, dan galeri per edisi. */
class InfoPagesTest extends TestCase
{
    use BuildsAsicFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootAsic();
        Storage::fake('public');
        foreach (config('asic.editions') as $past) {
            Event::create(['nama_event' => $past['name'], 'tema' => $past['theme'], 'tanggal_mulai' => $past['start'], 'tanggal_selesai' => $past['end'], 'lokasi' => $past['place'], 'mode_kegiatan' => 'Hybrid', 'status_event' => 'Arsip']);
        }
    }

    public function test_command_fills_every_page_once_and_keeps_later_edits(): void
    {
        $old = LegalDocument::create(['jenis' => 'terms', 'versi' => '1.0', 'judul_id' => 'Lama', 'isi_id' => 'Lama', 'berlaku_mulai' => '2026-11-01', 'status' => 'Dipublikasikan']);
        $this->artisan('asic:info-content')->assertSuccessful();

        $this->assertSame('Diarsipkan', $old->fresh()->status);
        $this->assertSame(0, UserConsent::count());
        foreach (['id' => ['/guidelines' => 'Menyiapkan slide', '/faq' => 'Apa saja cara pembayarannya?', '/travel' => 'evisa.imigrasi.go.id', '/sponsorship' => 'Mengapa mendukung ASIC', '/terms' => 'Biaya dan pembayaran', '/privacy' => 'Hak Anda', '/ethics' => 'Proses telaah', '/gallery' => '3rd ASIC 2024', '/archive' => '1st ASIC 2018'],
            'en' => ['/guidelines' => 'Preparing your slides', '/faq' => 'How can I pay?', '/terms' => 'Fees and payment', '/ethics' => 'Review process']] as $locale => $pages) {
            foreach ($pages as $url => $text) {
                $this->withSession(['locale' => $locale])->get($url)->assertOk()->assertSee($text)->assertSee('aria-current="page"', false);
            }
        }
        $past = Event::where('nama_event', '2nd ASIC 2022')->firstOrFail();
        $this->get('/archive/'.$past->id_event)->assertOk()->assertSee('Prof. Norman Uphoff')->assertSee('/storage/event-photos/arsip-2022.jpg', false);

        $faq = Faq::where('kategori', 'Pembayaran')->firstOrFail();
        $faq->update(['jawaban_id' => 'Diubah panitia']);
        $count = [Faq::count(), EventContent::count(), LegalDocument::count()];
        $this->artisan('asic:info-content')->assertSuccessful();
        $this->assertSame('Diubah panitia', $faq->fresh()->jawaban_id);
        $this->artisan('asic:info-content', ['--force' => true])->assertSuccessful();
        $this->assertSame($count, [Faq::count(), EventContent::count(), LegalDocument::count()]);
    }

    public function test_navbar_lists_information_pages_that_have_content(): void
    {
        $this->withSession(['locale' => 'id'])->get('/')->assertOk()->assertSee('id="info-menu"', false)->assertSee(route('public.archive'))->assertDontSee(route('public.faq'));

        $this->artisan('asic:info-content')->assertSuccessful();
        $html = $this->withSession(['locale' => 'id'])->get('/')->assertOk()->getContent();
        foreach (['downloads', 'guidelines', 'faq', 'venue', 'travel', 'archive', 'gallery', 'sponsorship', 'terms', 'privacy', 'ethics'] as $page) {
            $this->assertStringContainsString('href="'.route('public.'.$page).'"', $html, $page);
        }
    }

    public function test_rich_text_escapes_html_and_builds_lists_headings_and_links(): void
    {
        $html = (string) RichText::html("## Biaya & cara\n- satu <b>x</b>\n- dua\n\n1. a\n2. b\n\nLihat https://contoh.id/a.\njavascript:alert(1)");

        $this->assertStringContainsString('<h2 id="biaya-cara">Biaya &amp; cara</h2><ul><li>satu &lt;b&gt;x&lt;/b&gt;</li><li>dua</li></ul><ol><li>a</li><li>b</li></ol>', $html);
        $this->assertStringContainsString('<a href="https://contoh.id/a" target="_blank" rel="noopener noreferrer">contoh.id/a</a>.<br />javascript:alert(1)', $html);
        $this->assertSame(['biaya-cara' => 'Biaya & cara'], RichText::headings("## Biaya & cara\nisi"));
    }

    public function test_downloads_show_the_next_open_window_only(): void
    {
        foreach ([[-40, -10], [20, 40], [60, 80]] as [$from, $to]) {
            ImportantDate::create(['id_event' => $this->event->id_event, 'label_id' => 'Gelombang: Pengiriman abstrak', 'label_en' => 'Wave: Abstract submission', 'tanggal_mulai' => now()->addDays($from), 'tanggal_selesai' => now()->addDays($to), 'status' => 'Dipublikasikan']);
        }

        $this->assertTrue(app(PublicContent::class)->nextDate($this->event, 'Pengiriman abstrak')->tanggal_mulai->isSameDay(now()->addDays(20)));
    }
}
