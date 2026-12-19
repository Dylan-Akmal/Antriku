# Antriku

[![Backend Tests](https://github.com/Dylan-Akmal/Antriku/actions/workflows/backend-tests.yml/badge.svg)](https://github.com/Dylan-Akmal/Antriku/actions/workflows/backend-tests.yml)

Aplikasi antrean online realtime untuk klinik, barbershop, layanan kampus, dan tempat layanan lainnya. Pelanggan mengambil nomor dari HP atau dengan scan QR, petugas memanggil nomor dari web, layar TV ruang tunggu berubah seketika disertai suara panggilan, dan pelanggan menerima push notification saat gilirannya hampir tiba.

> Status: backend selesai dan teruji (287 tes). Web Vue dan aplikasi Flutter sedang dikerjakan.

## Fitur Utama

- **Ambil nomor tanpa akun.** Tamu cukup mengisi nama. Pelanggan yang login punya riwayat tiket.
- **Penomoran harian per layanan** (A001, B002, ...) dengan kuota harian dan aturan satu tiket aktif per tempat.
- **Antrean prioritas** untuk lansia, penyandang disabilitas, dan ibu hamil. Satu tiket prioritas disisipkan setelah sejumlah tiket reguler, jadi antrean reguler tidak terhenti.
- **Perkiraan waktu tunggu** dari rata-rata lama layanan hari itu, dibagi jumlah loket yang sedang buka.
- **Meja petugas**: buka, jeda, dan tutup loket, panggil berikutnya, panggil ulang, mulai layani, selesai, tidak hadir, tiket walk-in, dan tandai prioritas.
- **Reservasi loket** pada jam tertentu. Loket yang sedang direservasi tidak menerima panggilan antrean.
- **Realtime** lewat Laravel Reverb untuk layar display, halaman status tiket, dan meja petugas.
- **Push notification** lewat FCM saat nomor dipanggil dan saat giliran sudah dekat.
- **Laporan pemilik**: ringkasan, rincian per hari, per layanan, per loket, jam tersibuk, dan ulasan pelanggan.
- **Pembersihan tengah malam**: tiket yang tersisa dari hari sebelumnya ditandai kedaluwarsa, dan loket yang lupa ditutup ditutup otomatis.

## Teknologi

| Bagian | Teknologi |
|---|---|
| Backend | Laravel 12, Sanctum, MySQL, Laravel Reverb (WebSocket), scheduler |
| Web | Vue 3, Vite, Tailwind CSS v4, Pinia |
| Mobile | Flutter |
| Notifikasi | Firebase Cloud Messaging (HTTP v1) |

## Struktur Repo

```
Antriku/
|-- backend/    API Laravel 12
|-- docs/       SRS dan ERD
|-- LICENSE
`-- README.md
```

## Dokumentasi

- [Software Requirements Specification](docs/SRS.md)
- [Entity Relationship Diagram](docs/ERD.md)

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

```bash
cd backend
php artisan test
```

Tes memakai database `antriku_test` dan dijalankan otomatis oleh GitHub Actions di setiap push ke folder `backend`.

## Lisensi

[MIT](LICENSE)