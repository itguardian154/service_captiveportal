# Catatan Penggabungan Backend (magang + backend-admin → 1 backend)

Backend ini sekarang menangani **login user (captive portal)** dan **login/dashboard admin** sekaligus.
`backend-admin` dipakai sebagai basis karena sudah lebih lengkap (model `User` dan migration-nya
sudah disiapkan untuk captive portal, dan `Public\OtpController` isinya sudah identik dengan punya
`magang`, tinggal belum disambungkan ke route).

## Yang ditambahkan dari backend `magang`

- **`app/Http/Controllers/Public/UserController.php`** (baru) — endpoint registrasi user
  dengan email + password (`POST /api/auth/users`).
- **Route baru di `routes/api.php`** (grup `auth`), path-nya sama persis seperti di backend
  `magang` lama supaya frontend React tidak perlu ubah endpoint, cukup ganti base URL saja:
  - `POST /api/auth/users` → `Public\UserController@store`
  - `POST /api/auth/send-otp` → `Public\OtpController@sendOtp`
  - `POST /api/auth/verify-otp` → `Public\OtpController@verifyOtp`
  - `POST /api/auth/login` → `Public\OtpController@login`
- **`FONNTE_TOKEN`** ditambahkan ke `.env` (isi asli dipindah dari `magang`) dan ke `.env.example`
  (placeholder kosong) — dipakai `OtpController` untuk kirim OTP via WhatsApp (Fonnte).

## Yang SENGAJA tidak ikut digabung (dan alasannya)

- `magang/app/Http/Controllers/OtpController.php` — tidak dipakai, sudah ada kembarannya
  persis (`Public\OtpController`) di backend-admin.
- `magang/app/Http/Controllers/Api/AuthController.php` — kode stub/placeholder, tidak pernah
  disambungkan ke route manapun di kedua backend. Aman diabaikan.
- `magang/app/Http/Controllers/VisitorController.php` + `Models/Visitor.php` — tabel `visitors`
  versi `magang` sudah di-drop lewat migration-nya sendiri (`2026_05_07_..._drop_visitors_table`)
  dan controller ini tidak dipanggil di `routes/api.php` milik `magang`. Backend-admin sudah
  punya `Api\VisitorController` + tabel `visitors` sendiri yang aktif dipakai — itu yang dipertahankan.
- `magang/app/Http/Controllers/Api/SponsorPublicController.php` — endpoint iklan/sponsor publik
  versi ini **tidak pakai middleware auth sama sekali**, termasuk untuk create/update/delete —
  kalau ikut digabung, siapa pun bisa hapus/ubah sponsor tanpa login. `backend-admin` sudah punya
  `Api\SponsorController` dengan endpoint publik yang setara (`/api/sponsors/active`,
  `/api/sponsors/file/{id}`, komentarnya malah eksplisit tertulis "UNTUK CAPTIVE PORTAL") dan CRUD-nya
  sudah diproteksi `auth:sanctum`. Ini yang dipertahankan.
- Folder `vendor` dari `magang` — tidak diperlukan, dependency-nya sudah subset dari `backend-admin`
  (sama-sama Laravel 12 / PHP ^8.2, backend-admin malah lebih lengkap karena sudah ada Sanctum).

## Yang perlu dicek manual setelah ini

1. **Frontend React**: ganti base URL API yang tadinya menunjuk ke backend `magang` (mis. port 8001)
   supaya semuanya menunjuk ke backend ini saja (default `.env`: `APP_URL=http://127.0.0.1:8000`).
2. **Database**: kedua backend sama-sama pakai `DB_DATABASE=captive_portal` (MySQL) — kemungkinan
   besar memang sudah satu database yang sama. Jalankan `php artisan migrate` di backend ini untuk
   memastikan semua migration (termasuk kolom captive portal di tabel `users`) sudah ter-apply.
3. Endpoint `/api/sponsors/active` dari backend-admin dites dulu responsnya dibanding yang lama
   dari `magang` (`SponsorPublicController@active`) — bentuk JSON-nya kemungkinan besar mirip,
   tapi belum saya bandingkan field-by-field ke kode frontend-nya.
4. `composer install` **tidak perlu** dijalankan ulang — folder `vendor` sudah disertakan langsung.
   Kalau nanti mau reinstall dari nol, tinggal jalankan `composer install` seperti biasa.

## Sudah divalidasi

- `php -l` (syntax check) lolos untuk semua file yang diubah/ditambah.
- `php artisan route:list` berhasil jalan tanpa error, dan 4 route baru di atas terdaftar dengan benar
  (total 60 route terdaftar, tidak ada bentrok/duplikat).
