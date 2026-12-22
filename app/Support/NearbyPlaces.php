<?php

namespace App\Support;

use App\Models\NearbyPlace;
use Illuminate\Support\Facades\DB;

/**
 * Isi awal halaman Akomodasi (diperiksa 22 Des 2026). Setelah terpasang, dikelola panitia di Konten > Penginapan & penukaran uang.
 * Sumber: mysantika.com, all.accor.com (kode 7854 dan 9099), indonesia.travel, moneychangerequator.blogspot.com.
 * Jarak = garis lurus dari Hotel Santika Premiere, dibulatkan 0,5 km. Yang belum bisa dipastikan ke sumber resmi berstatus Draft.
 */
class NearbyPlaces
{
    /** [jenis, nama, alamat, telepon, tautan, jarak km, catatan id, catatan en, status] */
    public const DEFAULTS = [
        [NearbyPlace::HOTEL_UTAMA, 'Hotel Santika Premiere Padang', 'Jl. Ahmad Yani No. 20, Padang', '+62 751 29222', 'https://www.mysantika.com/indonesia/padang/hotel-santika-premiere-padang', null, null, null, 'Dipublikasikan'],
        [NearbyPlace::HOTEL_CADANGAN, 'Mercure Padang', 'Jl. Purus IV No. 8, Padang', '+62 751 891188', 'https://all.accor.com/hotel/7854/index.en.shtml', 1, null, null, 'Dipublikasikan'],
        [NearbyPlace::HOTEL_CADANGAN, 'ibis Padang', 'Jl. Taman Siswa No. 1A, Padang', '+62 751 4488688', 'https://all.accor.com/hotel/9099/index.en.shtml', 1.5, null, null, 'Dipublikasikan'],
        [NearbyPlace::HOTEL_CADANGAN, 'Kyriad Bumiminang Padang', 'Jl. Bundo Kanduang No. 20-28, Padang', '+62 751 37555', 'https://www.indonesia.travel/gb-en/destination/sumatra/west-sumatra/kyriad-bumiminang-hotel/', 1.5, null, null, 'Dipublikasikan'],
        [NearbyPlace::HOTEL_CADANGAN, 'Truntum Padang', 'Jl. Gereja No. 34, Padang', null, null, 1.5, null, null, 'Draft'],
        [NearbyPlace::PENUKARAN_UANG, 'Equator Valutamas, Hayam Wuruk', 'Jl. Hayam Wuruk No. 31 (Hotel Savali), Padang', '+62 751 20188', 'https://moneychangerequator.blogspot.com', null, null, null, 'Dipublikasikan'],
        [NearbyPlace::PENUKARAN_UANG, 'Equator Valutamas, Veteran', 'Jl. Veteran No. 51 (Hotel Nabawy), Padang', '+62 751 8951000', 'https://moneychangerequator.blogspot.com', 1, null, null, 'Dipublikasikan'],
        [NearbyPlace::PENUKARAN_UANG, 'Mutiara Jaya Bumiminang', 'Jl. Bundo Kanduang No. 20, Padang', null, null, 1.5, null, null, 'Draft'],
    ];

    /** Pasang isi awal untuk satu event; tidak menyentuh daftar yang sudah pernah diisi. */
    public static function install(int $idEvent): void
    {
        if (DB::table('nearby_place')->where('id_event', $idEvent)->exists()) {
            return;
        }
        foreach (self::DEFAULTS as $i => [$type, $name, $address, $phone, $link, $km, $noteId, $noteEn, $status]) {
            DB::table('nearby_place')->insert([
                'id_event' => $idEvent, 'jenis' => $type, 'nama' => $name, 'alamat' => $address, 'telepon' => $phone, 'tautan' => $link,
                'jarak_km' => $km, 'catatan_id' => $noteId, 'catatan_en' => $noteEn, 'status' => $status, 'urutan' => $i,
            ]);
        }
    }
}
