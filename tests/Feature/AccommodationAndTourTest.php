<?php

namespace Tests\Feature;

use App\Models\EventContent;
use App\Models\NearbyPlace;
use App\Models\Role;
use App\Support\GuidedTour;
use App\Support\NearbyPlaces;
use App\Support\PortalNav;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsAsicFixtures;
use Tests\TestCase;

/** Tahap 3 permintaan pascapresentasi (Des 2026): halaman akomodasi dan panduan interaktif portal. */
class AccommodationAndTourTest extends TestCase
{
    use BuildsAsicFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootAsic();
    }

    public function test_accommodation_page_lists_published_places_and_hides_drafts(): void
    {
        $this->get('/')->assertOk()->assertDontSee(route('public.accommodation'));
        NearbyPlaces::install($this->event->id_event);
        EventContent::create(['id_event' => $this->event->id_event, 'section' => 'accommodation', 'judul_id' => 'Menginap di lokasi', 'isi_id' => 'Pesan langsung ke hotel.', 'status' => 'Dipublikasikan']);

        foreach (['id' => ['Hotel lain di dekat lokasi', 'Penukaran uang', 'Sekitar 1,5 km'], 'en' => ['Other hotels nearby', 'Currency exchange', 'About 1.5 km']] as $locale => $texts) {
            $page = $this->withSession(['locale' => $locale])->get('/accommodation')->assertOk()->assertSee('Hotel Santika Premiere Padang')->assertSee('ibis Padang')->assertSee('tel:+62751891188', false)
                ->assertSee('<p class="mt-3 max-w-2xl text-pretty text-lg text-white/85">'.__('asic-info.pages.accommodation.1', [], $locale), false)
                ->assertDontSee('Truntum Padang')->assertDontSee('Mutiara Jaya');
            foreach ($texts as $text) {
                $page->assertSee($text);
            }
            // Harga khusus masih rencana: tidak boleh tersirat sebelum diisi panitia.
            $page->assertDontSee(__('asic-info.accommodation.offer', [], $locale));
        }
        NearbyPlace::create(['id_event' => $this->event->id_event, 'jenis' => 'Hotel utama', 'nama' => 'Hotel Kedua', 'status' => 'Dipublikasikan', 'urutan' => 99]);
        $this->get('/accommodation')->assertOk()->assertSee('Hotel Kedua')->assertSee('Mercure Padang');
        foreach (['id', 'en'] as $locale) {
            $this->withSession(['locale' => $locale])->get('/')->assertOk()->assertSee(route('public.accommodation'), false)->assertDontSee('asic-public.nav');
        }
        $this->get('/venue')->assertOk()->assertSee(route('public.accommodation'), false);
        $this->get('/search?q=mercure')->assertOk()->assertSee('Mercure Padang');

        $count = NearbyPlace::count();
        NearbyPlace::where('nama', 'ibis Padang')->delete();
        NearbyPlaces::install($this->event->id_event);
        $this->assertSame($count - 1, NearbyPlace::count());
    }

    public function test_committee_manages_places_and_special_rate_appears_once_filled(): void
    {
        $url = '/api/content/nearby-places';
        $data = ['id_event' => $this->event->id_event, 'jenis' => 'Hotel cadangan', 'nama' => 'Hotel Uji', 'jarak_km' => '2,5', 'telepon' => '+62 751 123', 'status' => 'Dipublikasikan'];
        $this->as(Role::ROLE_PESERTA)->postJson($url, $data)->assertForbidden();
        $this->as(Role::ROLE_SEKRETARIAT)->postJson($url, ['jenis' => 'Restoran', 'tautan' => 'javascript:alert(1)', 'telepon' => 'abc'] + $data)->assertUnprocessable()->assertJsonValidationErrors(['jenis', 'tautan', 'telepon']);
        $id = $this->as(Role::ROLE_SEKRETARIAT)->postJson($url, $data)->assertCreated()->assertJsonPath('data.jarak_km', 2.5)->json('data.id_place');

        $this->as(Role::ROLE_SEKRETARIAT)->patchJson("$url/$id", ['harga_khusus_id' => 'Diskon <b>10%</b> dengan kode ASIC'])->assertOk();
        $this->withSession(['locale' => 'id'])->get('/accommodation')->assertOk()->assertSee('Harga khusus peserta:')->assertSee('Diskon <b>10%</b> dengan kode ASIC')->assertDontSee('Diskon <b>', false);

        $this->as(Role::ROLE_SEKRETARIAT)->deleteJson("$url/$id")->assertOk();
        $this->assertSame(0, NearbyPlace::count());
    }

    public function test_tour_covers_every_menu_and_both_languages_match(): void
    {
        foreach (['participant', 'secretariat', 'treasurer', 'reviewer', 'admin'] as $role) {
            $menus = collect(config("portal-nav.$role"))->pluck('route')->map(fn ($r) => 'menu:'.$r);
            app()->setLocale('id');
            $id = GuidedTour::for($role, "portal.$role.dashboard");
            app()->setLocale('en');
            $en = GuidedTour::for($role, "portal.$role.dashboard");
            $this->assertTrue($id['auto']);
            $this->assertSame(array_column($id['overview'], 'target'), array_column($en['overview'], 'target'));
            $this->assertSame('tour', last($id['overview'])['target']);
            $targets = collect($id['overview'])->pluck('target')->filter(fn ($t) => str_starts_with($t, 'menu:'));
            $this->assertEmpty($targets->diff($menus)->all(), "Menu tidak dikenal di panduan $role");
            if ($role !== 'participant') {
                $this->assertEmpty($menus->diff($targets)->reject(fn ($t) => str_ends_with($t, '.dashboard'))->all(), "Menu $role belum dijelaskan di panduan");
            }
        }
        $id = require lang_path('id/asic-tour.php');
        $en = require lang_path('en/asic-tour.php');
        $keys = fn (array $pages) => array_map(fn ($steps) => array_column($steps, 0), $pages);
        $this->assertSame($keys($id['pages']), $keys($en['pages']));
    }

    public function test_every_tour_target_exists_in_the_views(): void
    {
        $views = '';
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'), \FilesystemIterator::SKIP_DOTS)) as $file) {
            $views .= file_get_contents($file->getPathname());
        }
        $tour = require lang_path('id/asic-tour.php');
        foreach ([...$tour['pages'], ...$tour['overview'], $tour['closing']] as $steps) {
            foreach ($steps as [$target]) {
                if (! str_starts_with($target, 'menu:')) {
                    $this->assertStringContainsString('data-tour="'.$target.'"', $views);
                }
            }
        }
    }

    public function test_portal_pages_offer_the_guide(): void
    {
        foreach ([Role::ROLE_PESERTA => 'participant', Role::ROLE_SEKRETARIAT => 'secretariat', Role::ROLE_BENDAHARA => 'treasurer', Role::ROLE_TIM_ABSTRAK => 'reviewer', Role::ROLE_ADMIN => 'admin'] as $role => $portal) {
            $page = $this->as($role)->withSession(['locale' => 'id'])->get(route("portal.$portal.dashboard"))->assertOk()->assertSee('data-tour="tour"', false)->assertSee('guidedTour(', false)->assertSee('Panduan halaman ini');
            foreach (PortalNav::for($portal, auth()->user()) as $item) {
                if ($portal !== 'participant') {
                    $page->assertSee('data-tour="menu:'.$item['route'].'"', false);
                }
            }
        }
    }
}
