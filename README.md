<p align="center">
  <img src="docs/antriku-logo.svg" alt="Logo Antriku" width="96">
</p>

<h1 align="center">Antriku</h1>

<p align="center">
  <a href="https://github.com/Dylan-Akmal/Antriku/actions/workflows/backend-tests.yml"><img src="https://github.com/Dylan-Akmal/Antriku/actions/workflows/backend-tests.yml/badge.svg" alt="Backend Tests"></a>
  <a href="https://github.com/Dylan-Akmal/Antriku/actions/workflows/web-tests.yml"><img src="https://github.com/Dylan-Akmal/Antriku/actions/workflows/web-tests.yml/badge.svg" alt="Web Tests"></a>
  <a href="https://github.com/Dylan-Akmal/Antriku/actions/workflows/mobile-checks.yml"><img src="https://github.com/Dylan-Akmal/Antriku/actions/workflows/mobile-checks.yml/badge.svg" alt="Mobile Checks"></a>
</p>

Aplikasi antrean online realtime untuk klinik, barbershop, layanan kampus, dan tempat layanan lainnya. Pelanggan mengambil nomor dari HP atau dengan scan QR, petugas memanggil nomor dari web, layar TV ruang tunggu berubah seketika disertai suara panggilan, dan pelanggan menerima push notification saat gilirannya hampir tiba.

Repo ini berisi tiga bagian: **API Laravel**, **web Vue** untuk pelanggan, petugas, pemilik, dan layar TV, serta **aplikasi Android Flutter** untuk pelanggan.

## Tangkapan Layar

### Web

| Katalog tempat | Detail tempat dan ambil nomor |
|---|---|
| ![Katalog](docs/screenshots/web-home.png) | ![Detail tempat](docs/screenshots/web-location.png) |

| Status tiket | Layar TV ruang tunggu |
|---|---|
| ![Status tiket](docs/screenshots/web-ticket.png) | ![Layar TV](docs/screenshots/web-display.png) |

| Meja petugas | Dasbor pemilik |
|---|---|
| ![Meja petugas](docs/screenshots/web-desk.png) | ![Dasbor pemilik](docs/screenshots/web-owner.png) |

| Laporan pemilik |
|---|
| ![Laporan](docs/screenshots/web-report.png) |

### Aplikasi Android

| Cari tempat | Detail tempat | Status tiket | Riwayat tiket | Notifikasi |
|---|---|---|---|---|
| <img src="docs/screenshots/mobile-home.png" width="180"> | <img src="docs/screenshots/mobile-location.png" width="180"> | <img src="docs/screenshots/mobile-ticket.png" width="180"> | <img src="docs/screenshots/mobile-tickets.png" width="180"> | <img src="docs/screenshots/mobile-notification.png" width="180"> |

## Fitur Utama

- **Ambil nomor tanpa akun.** Tamu cukup mengisi nama. Pelanggan yang login punya riwayat tiket.
- **Tiga cara mengambil nomor**: dari web atau aplikasi, dengan scan QR di tempat, atau walk-in yang dibuat petugas.
- **Penomoran harian per layanan** (A001, B002, ...) dengan kuota harian dan aturan satu tiket aktif per tempat.
- **Antrean prioritas** untuk lansia, penyandang disabilitas, dan ibu hamil. Satu tiket prioritas disisipkan setelah sejumlah tiket reguler, jadi antrean reguler tidak terhenti.
- **Perkiraan waktu tunggu** dari rata-rata lama layanan hari itu, dibagi jumlah loket yang sedang buka.
- **Meja petugas**: buka, jeda, dan tutup loket, panggil berikutnya, panggil ulang, mulai layani, selesai, tidak hadir, tiket walk-in, dan tandai prioritas.
- **Layar TV ruang tunggu** dengan nomor yang sedang dipanggil, suara panggilan, dan sisa antrean per layanan.
- **Reservasi loket** pada jam tertentu. Loket yang sedang direservasi tidak menerima panggilan antrean.
- **Realtime** lewat Laravel Reverb untuk layar TV, halaman status tiket, dan meja petugas.
- **Push notification** lewat FCM saat nomor dipanggil dan saat giliran sudah dekat. Ketuk notifikasi untuk langsung membuka tiketnya.
- **Kode QR per tempat** yang bisa diunduh sebagai PNG atau dicetak sebagai PDF.
- **Laporan pemilik**: ringkasan, rincian per hari, per layanan, per loket, jam tersibuk, dan ulasan pelanggan.
- **Pembersihan tengah malam**: tiket yang tersisa dari hari sebelumnya ditandai kedaluwarsa, dan loket yang lupa ditutup ditutup otomatis.

## Teknologi

| Bagian | Teknologi |
|---|---|
| Backend | Laravel 12, Sanctum, MySQL, Laravel Reverb (WebSocket), scheduler |
| Web | Vue 3, Vite, Tailwind CSS v4, Pinia, Vitest |
| Mobile | Flutter 3.41, firebase_messaging, mobile_scanner |
| Notifikasi | Firebase Cloud Messaging (HTTP v1) |
| CI | GitHub Actions (backend, web, mobile) |

## Struktur Repo

```
Antriku/
|-- .github/workflows/   CI backend, web, dan mobile
|-- backend/             API Laravel 12
|-- web/                 Web Vue 3 (pelanggan, petugas, pemilik, layar TV)
|-- mobile/              Aplikasi Android Flutter untuk pelanggan
|-- docs/                SRS, ERD, logo, dan tangkapan layar
|-- LICENSE
`-- README.md
```

## Dokumentasi

- [Software Requirements Specification](docs/SRS.md)
- [Entity Relationship Diagram](docs/ERD.md)
- [README aplikasi mobile](mobile/README.md)

## Menjalankan Backend

Prasyarat: PHP 8.2 atau lebih baru, Composer, dan MySQL 8 (misalnya dari XAMPP).

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
```

Buat database `antriku` dan `antriku_test` (collation `utf8mb4_unicode_ci`), lalu sesuaikan bagian `DB_` di `.env`. Setelah itu isi database dengan data demo dan jalankan server:

```bash
php artisan migrate --seed
php artisan serve
```

Cek di `http://localhost:8000/api/health`.

Untuk fitur realtime, jalankan Reverb di terminal lain:

```bash
php artisan reverb:start
```

Untuk menjalankan pembersihan tengah malam (`tickets:expire`, setiap hari pukul 00.05) secara lokal:

```bash
php artisan schedule:work
```

### Data dan Akun Demo

`php artisan migrate --seed` membuat 3 tempat beserta layanan, loket, jam buka, dan riwayat antrean 4 minggu (sekitar 3.000 tiket). Kalau tempatnya sedang buka, seeder juga membuat beberapa antrean yang masih menunggu hari ini. Untuk mengulang dari awal, jalankan `php artisan migrate:fresh --seed`.

| Peran | Email | Password | Keterangan |
|---|---|---|---|
| Pemilik | `owner@antriku.test` | `rahasia456` | Pemilik ketiga tempat |
| Petugas | `bima@antriku.test` | `rahasia123` | Klinik Sehat Bojongsoang |
| Petugas | `sari@antriku.test` | `rahasia123` | Klinik Sehat Bojongsoang |
| Petugas | `dewi@antriku.test` | `rahasia123` | Barber Rapi Dayeuhkolot |
| Petugas | `raka@antriku.test` | `rahasia123` | Layanan Akademik Fakultas Informatika |
| Pelanggan | `leeah@antriku.test` | `rahasia123` | Punya riwayat tiket |

### Push Notification (opsional)

Secara bawaan `PUSH_DRIVER=log`, jadi notifikasi hanya ditulis ke `storage/logs/laravel.log`. Untuk mengirim sungguhan:

1. Buat project di Firebase Console, lalu unduh service account JSON dari *Project settings > Service accounts*.
2. Simpan file itu **di luar folder repo**.
3. Isi `.env`:

```env
PUSH_DRIVER=fcm
FCM_PROJECT_ID=id-project-firebase-kamu
FCM_CREDENTIALS=/path/absolut/ke/service-account.json
```

## Menjalankan Web

Prasyarat: Node.js 20 atau lebih baru. Backend dan Reverb harus sudah berjalan.

```bash
cd web
npm install
cp .env.example .env
npm run dev
```

Buka `http://localhost:5173`. Nilai bawaan `.env.example` sudah cocok dengan backend lokal: `VITE_API_URL` ke `http://localhost:8000/api` dan `VITE_REVERB_*` ke Reverb di port 8080. `VITE_PUBLIC_URL` dipakai sebagai alamat di kode QR; kosongkan untuk memakai alamat browser saat ini.

| Halaman | Alamat |
|---|---|
| Katalog tempat | `/` |
| Detail tempat (tujuan kode QR) | `/l/{slug}`, misalnya `/l/barber-rapi-dayeuhkolot` |
| Status tiket | `/t/{token}` |
| Layar TV ruang tunggu | `/display/{slug}` |
| Petugas dan pemilik | klik **Masuk**, lalu pakai akun demo di atas |

## Menjalankan Aplikasi Android

Ringkasnya:

```bash
cd mobile
flutter pub get
flutter run
```

Aplikasi butuh `google-services.json` dari project Firebase kamu sendiri. File ini tidak ikut di repo. Cara menyiapkannya, menjalankan di emulator atau HP, dan struktur kodenya ada di [mobile/README.md](mobile/README.md).

## Ringkasan API

Base URL: `http://localhost:8000/api`. Endpoint yang butuh login memakai header `Authorization: Bearer <token>` dari `/auth/login`.

Semua respons berbentuk JSON dengan pesan berbahasa Indonesia. `422` berarti validasi gagal. `409` berarti aturan antrean dilanggar, misalnya loket masih melayani atau tiket sudah dinilai. `404` juga dipakai untuk data milik orang lain, supaya keberadaannya tidak bocor.

### Publik

| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/health` | Cek server |
| POST | `/auth/register` | Daftar sebagai pelanggan atau pemilik |
| POST | `/auth/login` | Masuk, menghasilkan token |
| GET | `/locations` | Daftar tempat (`search`, `city`, `category`, 15 per halaman) |
| GET | `/locations/{slug}` | Detail tempat, jam buka, dan layanan aktif |
| GET | `/locations/{slug}/queue` | Snapshot antrean untuk layar display |
| POST | `/locations/{slug}/tickets` | Ambil nomor (tamu kirim header `X-Guest-Id`) |
| GET | `/tickets/{token}` | Status tiket, posisi, dan perkiraan waktu |
| POST | `/tickets/{token}/cancel` | Batalkan tiket |
| POST | `/tickets/{token}/rating` | Beri nilai 1 sampai 5 setelah selesai dilayani |
| POST / DELETE | `/devices` | Daftarkan atau hapus token FCM perangkat |

### Akun (login)

| Method | Endpoint | Keterangan |
|---|---|---|
| POST | `/auth/logout` | Keluar dari perangkat ini |
| GET / PUT | `/me` | Lihat atau ubah profil |
| PUT | `/me/password` | Ganti password |
| GET | `/me/tickets` | Riwayat tiket pelanggan |

### Pemilik (`/owner`, peran owner)

| Method | Endpoint | Keterangan |
|---|---|---|
| GET / POST | `/owner/locations` | Daftar dan buat tempat |
| GET / PUT / DELETE | `/owner/locations/{id}` | Detail, ubah, dan hapus tempat |
| PUT | `/owner/locations/{id}/hours` | Atur jam buka tujuh hari |
| POST | `/owner/locations/{id}/pause` dan `/resume` | Jeda dan lanjutkan penerimaan antrean |
| GET | `/owner/locations/{id}/report` | Laporan (`from`, `to`, maksimal 92 hari) |
| GET / POST | `/owner/locations/{id}/services` | Daftar dan buat layanan |
| PUT / DELETE | `/owner/services/{id}` | Ubah dan hapus layanan |
| GET / POST | `/owner/locations/{id}/counters` | Daftar dan buat loket |
| PUT / DELETE | `/owner/counters/{id}` | Ubah dan hapus loket |
| GET / POST | `/owner/locations/{id}/staff` | Daftar dan tambah petugas |
| DELETE | `/owner/locations/{id}/staff/{userId}` | Lepas petugas dari tempat |

### Petugas (`/staff`, peran staff)

| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/staff/locations` | Tempat tugas beserta loketnya |
| POST | `/staff/counters/{id}/open`, `/pause`, `/resume`, `/close` | Atur status loket |
| GET | `/staff/counters/{id}/desk` | Tiket aktif, antrean menunggu, dan reservasi aktif |
| GET | `/staff/locations/{id}/waiting` | Daftar tiket menunggu hari ini sesuai urutan panggil |
| POST | `/staff/counters/{id}/call-next` | Panggil nomor berikutnya |
| POST | `/staff/tickets/{id}/recall`, `/start`, `/finish`, `/no-show` | Tindakan pada tiket |
| POST | `/staff/tickets/{id}/priority` | Jadikan tiket prioritas |
| POST | `/staff/locations/{id}/tickets` | Buat tiket walk-in |
| GET / POST | `/staff/locations/{id}/reservations` | Daftar dan buat reservasi loket |
| POST | `/staff/reservations/{id}/{aksi}` | `check-in`, `complete`, `cancel`, atau `no-show` |

## Realtime (Reverb)

Semua channel bersifat publik.

| Channel | Event | Isi |
|---|---|---|
| `locations.{id}` | `ticket.called` | Nomor yang dipanggil dan nama loketnya, untuk layar display dan suara panggilan |
| `locations.{id}` | `queue.updated` | Ringkasan antrean terbaru |
| `tickets.{token}` | `ticket.status` | Perubahan status satu tiket |

## Tes

| Bagian | Perintah | Jumlah |
|---|---|---|
| Backend | `cd backend && php artisan test` | 290 tes (988 assertion) |
| Web | `cd web && npm run test` | 16 tes (Vitest) |
| Mobile | `cd mobile && flutter analyze && flutter test` | 22 tes |

Tes backend memakai database `antriku_test`. Ketiga bagian dijalankan otomatis oleh GitHub Actions setiap ada push ke foldernya masing-masing.

## Catatan

- `npm audit` di folder `web` melaporkan 5 kerentanan tingkat sedang. Semuanya berasal dari `@vue/test-utils` (lewat `js-beautify`, `glob`, dan `minimatch`), yaitu paket yang hanya dipakai saat tes. `npm audit --omit=dev` menunjukkan 0 kerentanan pada paket yang ikut ke build produksi.
- Project ini dibuat untuk dijalankan secara lokal sebagai portofolio, belum disiapkan untuk server produksi.

## Lisensi

[MIT](LICENSE)