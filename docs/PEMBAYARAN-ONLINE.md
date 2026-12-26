# Pembayaran online (DOKU Checkout)

Peserta menekan **Bayar sekarang**, memilih QRIS, virtual account, atau kartu di halaman DOKU, lalu invoice lunas dan receipt terbit otomatis. Transfer manual tetap tersedia.

## Memasang kunci
Kunci ada di dashboard DOKU: **Settings > API Keys**. Tulis hanya di `.env` server, jangan di repo atau chat.

```
DOKU_CLIENT_ID=
DOKU_SECRET_KEY=
DOKU_PRODUCTION=false
DOKU_TEST_EMAILS=email.akun.uji@contoh.id
```

Lalu jalankan `php artisan config:cache`. Tanpa kunci, tombolnya tidak muncul.

## Mode uji dan mode asli
- **Mode uji** (`DOKU_PRODUCTION=false`) tidak memakai uang asli. Karena siapa pun bisa "membayar" lewat simulator DOKU, tombolnya hanya muncul untuk akun di `DOKU_TEST_EMAILS`.
- **Mode asli** (`DOKU_PRODUCTION=true`) memakai kunci dari akun DOKU yang sudah terverifikasi. Tombolnya muncul untuk semua peserta. Pesanan mode uji tidak berlaku lagi.

## Cara kerjanya
1. Website membuat halaman bayar yang berlaku paling lama 24 jam dan tidak melewati jatuh tempo invoice. Menekan tombol lagi membuka halaman yang sama.
2. DOKU mengirim kabar ke `/api/payments/doku/notification`. Alamat ini dikirim bersama pesanan, jadi tidak perlu diatur di dashboard. Kabar tanpa tanda tangan yang benar ditolak.
3. Bila kabar tidak sampai, website bertanya langsung ke DOKU saat peserta kembali dan setiap 5 menit (`payments:check-online`).
4. Bila nominalnya berbeda, invoice sudah lunas, tagihannya berubah, atau registrasinya dibatalkan, invoice **tidak** dilunasi otomatis. Bendahara mendapat notifikasi untuk meninjaunya.

## Yang perlu diketahui
- DOKU menagih dalam rupiah. Invoice USD hanya bisa dibayar online bila kurs diisi di pengaturan pembayaran.
- Pengembalian dana dilakukan di dashboard DOKU, di luar website.
- Nama dan email peserta dikirim ke DOKU. Sebutkan ini di Kebijakan Privasi sebelum mode asli dinyalakan.
