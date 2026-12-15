# Antriku
[![Backend Tests](https://github.com/Dylan-Akmal/Antriku/actions/workflows/backend-tests.yml/badge.svg)](https://github.com/Dylan-Akmal/Antriku/actions/workflows/backend-tests.yml)

Aplikasi antrean online realtime untuk klinik, barbershop, layanan kampus, dan tempat layanan lainnya. Pelanggan mengambil nomor dari HP atau dengan scan QR, petugas memanggil nomor dari web, layar TV ruang tunggu berubah seketika disertai suara panggilan, dan pelanggan menerima push notification saat gilirannya hampir tiba.

> Status: dalam pengembangan.

## Teknologi

| Bagian | Teknologi |
|---|---|
| Backend | Laravel 12, Sanctum, MySQL, Laravel Reverb (WebSocket), queue & scheduler |
| Web | Vue 3, Vite, Tailwind CSS v4, Pinia |
| Mobile | Flutter |
| Notifikasi | Firebase Cloud Messaging (HTTP v1) |

## Struktur Repo

```
Antriku/
├── backend/   # API Laravel 12
├── docs/      # SRS dan ERD
└── LICENSE
```

## Dokumentasi

- [Software Requirements Specification](docs/SRS.md)
- [Entity Relationship Diagram](docs/ERD.md)

## Menjalankan Backend

Prasyarat: PHP 8.2, Composer, MySQL (XAMPP).

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
```

Buat database `antriku` dan `antriku_test` (utf8mb4_unicode_ci), atur bagian `DB_` di `.env`, lalu:

```bash
php artisan migrate
php artisan serve
```

Cek di `http://localhost:8000/api/health`.

## Tes

```bash
cd backend
php artisan test
```

## Lisensi

[MIT](LICENSE)