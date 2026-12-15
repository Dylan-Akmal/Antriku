# Entity Relationship Diagram — Antriku

| | |
|---|---|
| **Proyek** | Antriku — Sistem Antrean Online Realtime |
| **Versi dokumen** | 1.0 |
| **Tanggal** | 15 Desember 2026 |
| **Basis data** | MySQL 8 (InnoDB, utf8mb4), zona waktu aplikasi Asia/Jakarta |
| **Acuan** | `docs/SRS.md` |

Dokumen ini berisi satu perubahan tabel bawaan (`users`) dan 10 tabel domain baru. Tabel bawaan Laravel lain (`personal_access_tokens`, `sessions`, `cache`, `jobs`, `failed_jobs`, `password_reset_tokens`) tidak digambar.

---

## 1. Diagram

```mermaid
erDiagram
    users ||--o{ locations : "memiliki (owner)"
    users ||--o{ location_staff : "ditugaskan"
    locations ||--o{ location_staff : "punya petugas"
    locations ||--|{ location_hours : "punya jam buka"
    locations ||--o{ services : "menyediakan"
    locations ||--o{ counters : "punya loket"
    counters ||--o{ counter_service : "melayani"
    services ||--o{ counter_service : "dilayani di"
    services ||--o{ service_daily_counters : "penghitung harian"
    services ||--o{ tickets : "menerbitkan"
    locations ||--o{ tickets : "memiliki"
    counters |o--o{ tickets : "memanggil"
    users |o--o{ tickets : "mengambil (customer)"
    users |o--o| counters : "sedang memegang (staff)"
    counters ||--o{ counter_reservations : "direservasi"
    users ||--o{ counter_reservations : "membuat (staff/owner)"
    users |o--o{ device_tokens : "punya perangkat"

    users {
        bigint id PK
        string name
        string email UK
        string phone "nullable"
        enum role "owner, staff, customer"
        string password
        timestamps timestamps
    }

    locations {
        bigint id PK
        bigint owner_id FK
        string name
        string slug UK
        enum category
        string address
        string city
        string unit_label "default Loket"
        boolean is_paused
        string pause_reason "nullable"
        timestamps timestamps
    }

    location_hours {
        bigint id PK
        bigint location_id FK
        tinyint day_of_week "1 Senin - 7 Minggu"
        time open_time "nullable"
        time close_time "nullable"
        boolean is_closed
    }

    location_staff {
        bigint location_id PK
        bigint user_id PK
        timestamp created_at
    }

    services {
        bigint id PK
        bigint location_id FK
        string name
        char prefix "A-Z"
        smallint daily_quota
        tinyint max_recalls
        tinyint priority_interval
        tinyint notify_before_count
        smallint notify_before_minutes
        smallint default_service_minutes
        boolean is_active
        smallint sort_order
        timestamp deleted_at "soft delete"
        timestamps timestamps
    }

    counters {
        bigint id PK
        bigint location_id FK
        string name
        enum status "closed, open, paused"
        bigint current_staff_id FK "nullable"
        timestamp opened_at "nullable"
        timestamps timestamps
    }

    counter_service {
        bigint counter_id PK
        bigint service_id PK
    }

    service_daily_counters {
        bigint id PK
        bigint service_id FK
        date queue_date
        smallint last_number
        tinyint regular_streak
        timestamps timestamps
    }

    tickets {
        bigint id PK
        bigint location_id FK
        bigint service_id FK
        date queue_date
        smallint number
        string code "A-012"
        string public_token UK
        enum source "app, web, walk_in"
        bigint user_id FK "nullable"
        uuid guest_id "nullable"
        string guest_name "nullable"
        string guest_phone "nullable"
        boolean is_priority
        enum priority_reason "nullable"
        enum status
        bigint counter_id FK "nullable"
        tinyint call_count
        timestamp taken_at
        timestamp first_called_at "nullable"
        timestamp last_called_at "nullable"
        timestamp serving_started_at "nullable"
        timestamp finished_at "nullable"
        timestamp near_notified_at "nullable"
        tinyint rating "nullable 1-5"
        string rating_comment "nullable"
        timestamp rated_at "nullable"
        timestamps timestamps
    }

    counter_reservations {
        bigint id PK
        bigint counter_id FK
        bigint created_by FK
        date reserved_date
        time start_time
        time end_time
        string customer_name
        string customer_phone "nullable"
        string notes "nullable"
        enum status
        timestamp checked_in_at "nullable"
        timestamps timestamps
    }

    device_tokens {
        bigint id PK
        bigint user_id FK "nullable"
        uuid guest_id "nullable"
        string token UK
        enum platform "android, ios"
        timestamp last_seen_at
        timestamps timestamps
    }
```

---

## 2. Rincian Tabel

### 2.1 `users` (diubah)

| Kolom | Tipe | Aturan |
|---|---|---|
| `phone` | varchar(20) null | Ditambahkan setelah `email` |
| `role` | enum('owner','staff','customer') | Default `customer`, index |

Akun `staff` dibuat oleh pemilik. Satu akun staff dapat ditugaskan ke beberapa tempat milik pemilik yang sama.

### 2.2 `locations`

| Kolom | Tipe | Aturan |
|---|---|---|
| `id` | bigint unsigned PK | |
| `owner_id` | FK → users.id | `cascadeOnDelete`, index |
| `name` | varchar(100) | |
| `slug` | varchar(120) | Unique; dipakai di URL `/q/{slug}`, `/tv/{slug}` dan channel `locations.{slug}` |
| `category` | enum('clinic','barbershop','campus','workshop','restaurant','other') | |
| `address` | varchar(255) | |
| `city` | varchar(60) | Index untuk filter katalog |
| `unit_label` | varchar(20) | Default `Loket`; contoh lain `Meja`, `Kursi`, `Ruang` |
| `is_paused` | boolean | Default false |
| `pause_reason` | varchar(150) null | |
| `created_at`, `updated_at` | timestamp | |

### 2.3 `location_hours`

| Kolom | Tipe | Aturan |
|---|---|---|
| `location_id` | FK → locations.id | `cascadeOnDelete` |
| `day_of_week` | tinyint | 1 = Senin … 7 = Minggu (ISO, `Carbon::dayOfWeekIso`) |
| `open_time`, `close_time` | time null | Wajib jika `is_closed = false`; `close_time > open_time` |
| `is_closed` | boolean | |

Unique `(location_id, day_of_week)`. Tujuh baris dibuat otomatis saat tempat dibuat. Jam tutup tidak ikut: pengambilan pukul tepat `close_time` ditolak.

### 2.4 `location_staff`

| Kolom | Tipe | Aturan |
|---|---|---|
| `location_id` | FK → locations.id | `cascadeOnDelete` |
| `user_id` | FK → users.id | `cascadeOnDelete`; hanya user ber-role `staff` |
| `created_at` | timestamp | |

Primary key gabungan `(location_id, user_id)`.

### 2.5 `services`

| Kolom | Tipe | Default | Aturan |
|---|---|---|---|
| `location_id` | FK → locations.id | | `cascadeOnDelete` |
| `name` | varchar(80) | | |
| `prefix` | char(1) | | A–Z, unique `(location_id, prefix)` |
| `daily_quota` | smallint unsigned | 100 | 1–999 (nomor 3 digit) |
| `max_recalls` | tinyint unsigned | 3 | 1–10, termasuk panggilan pertama |
| `priority_interval` | tinyint unsigned | 3 | 1–10 reguler per satu prioritas |
| `notify_before_count` | tinyint unsigned | 3 | 1–20 |
| `notify_before_minutes` | smallint unsigned | 10 | 1–120 |
| `default_service_minutes` | smallint unsigned | 10 | 1–240, dipakai ETA saat data < 5 |
| `is_active` | boolean | true | |
| `sort_order` | smallint | 0 | Urutan tampil |
| `deleted_at` | timestamp null | | Soft delete agar tiket historis tetap tertaut |

### 2.6 `counters`

| Kolom | Tipe | Aturan |
|---|---|---|
| `location_id` | FK → locations.id | `cascadeOnDelete` |
| `name` | varchar(40) | Unique `(location_id, name)` |
| `status` | enum('closed','open','paused') | Default `closed` |
| `current_staff_id` | FK → users.id null | `nullOnDelete`; unique (satu petugas hanya memegang satu loket) |
| `opened_at` | timestamp null | |

### 2.7 `counter_service`

Pivot banyak-ke-banyak: satu loket melayani beberapa layanan, satu layanan dilayani beberapa loket. PK `(counter_id, service_id)`, keduanya `cascadeOnDelete`. Validasi aplikasi: layanan dan loket harus berada di tempat yang sama.

### 2.8 `service_daily_counters`

| Kolom | Tipe | Aturan |
|---|---|---|
| `service_id` | FK → services.id | `cascadeOnDelete` |
| `queue_date` | date | |
| `last_number` | smallint unsigned | Default 0 |
| `regular_streak` | tinyint unsigned | Default 0; jumlah panggilan reguler sejak prioritas terakhir |

Unique `(service_id, queue_date)`. Baris dibuat dengan `firstOrCreate` lalu dikunci `lockForUpdate` di dalam transaksi setiap kali mengambil nomor (naikkan `last_number`) atau memanggil (ubah `regular_streak`). Lihat ADR-005.

### 2.9 `tickets`

| Kolom | Tipe | Aturan |
|---|---|---|
| `location_id` | FK → locations.id | `cascadeOnDelete`; disimpan ulang untuk query laporan dan papan |
| `service_id` | FK → services.id | `restrictOnDelete` (layanan memakai soft delete) |
| `queue_date` | date | Tanggal antrean |
| `number` | smallint unsigned | Unique `(service_id, queue_date, number)` |
| `code` | varchar(6) | `{prefix}-{number 3 digit}`, mis. `A-012` |
| `public_token` | char(32) | Unique, `Str::random(32)` |
| `source` | enum('app','web','walk_in') | |
| `user_id` | FK → users.id null | `nullOnDelete`; terisi jika pelanggan login |
| `guest_id` | uuid null | Terisi untuk tamu (web atau Flutter) |
| `guest_name` | varchar(80) null | Wajib untuk tamu & walk-in |
| `guest_phone` | varchar(20) null | |
| `is_priority` | boolean | Default false; hanya diubah petugas |
| `priority_reason` | enum('elderly','disability','pregnant','other') null | |
| `status` | enum('waiting','called','serving','done','no_show','cancelled','expired') | Default `waiting` |
| `counter_id` | FK → counters.id null | `nullOnDelete`; terisi saat dipanggil |
| `call_count` | tinyint unsigned | Default 0 |
| `taken_at` | timestamp | Urutan antrean |
| `first_called_at`, `last_called_at` | timestamp null | Waktu tunggu = `first_called_at − taken_at` |
| `serving_started_at`, `finished_at` | timestamp null | Durasi layanan |
| `near_notified_at` | timestamp null | Mencegah push "hampir tiba" ganda |
| `rating` | tinyint unsigned null | 1–5 |
| `rating_comment` | varchar(500) null | |
| `rated_at` | timestamp null | |

Index:

| Index | Kegunaan |
|---|---|
| unique `(service_id, queue_date, number)` | Penjaga nomor ganda |
| unique `(public_token)` | Akses tamu |
| `(service_id, queue_date, status, is_priority, taken_at)` | Memilih tiket berikutnya dan menghitung posisi |
| `(location_id, queue_date, status)` | Papan antrean, statistik TV, laporan harian |
| `(counter_id, status)` | Cek tiket aktif di loket |
| `(user_id, created_at)` | Riwayat pelanggan |
| `(guest_id, created_at)` | Riwayat tamu dan cek tiket aktif |

Satu nomor aktif per orang per layanan (FR-TKT-05) dicek di aplikasi di dalam transaksi pengambilan nomor, karena MySQL tidak mendukung partial unique index.

### 2.10 `counter_reservations`

| Kolom | Tipe | Aturan |
|---|---|---|
| `counter_id` | FK → counters.id | `cascadeOnDelete` |
| `created_by` | FK → users.id | Staff atau owner; `restrictOnDelete` |
| `reserved_date` | date | Hari ini sampai +30 hari |
| `start_time`, `end_time` | time | `end_time > start_time`, dalam jam buka |
| `customer_name` | varchar(80) | |
| `customer_phone` | varchar(20) null | |
| `notes` | varchar(255) null | |
| `status` | enum('booked','checked_in','completed','cancelled','no_show') | Default `booked` |
| `checked_in_at` | timestamp null | |

Index `(counter_id, reserved_date, status)`. Bentrok dicek dengan kondisi `start_time < :end AND end_time > :start` pada status `booked`/`checked_in`, di dalam transaksi yang mengunci baris loket.

### 2.11 `device_tokens`

| Kolom | Tipe | Aturan |
|---|---|---|
| `user_id` | FK → users.id null | `cascadeOnDelete` |
| `guest_id` | uuid null | Index |
| `token` | varchar(255) | Unique; token FCM perangkat |
| `platform` | enum('android','ios') | |
| `last_seen_at` | timestamp | Diperbarui setiap registrasi |

Minimal salah satu `user_id` atau `guest_id` terisi. Ketika tamu login di perangkat yang sama, baris yang sama diperbarui menjadi milik `user_id`. Penerima push untuk tiket = token dengan `user_id` tiket, atau `guest_id` tiket.

---

## 3. Relasi Eloquent

| Model | Relasi |
|---|---|
| `User` | `hasMany(Location, 'owner_id')`, `belongsToMany(Location, 'location_staff')` sebagai `assignedLocations`, `hasOne(Counter, 'current_staff_id')`, `hasMany(Ticket)`, `hasMany(DeviceToken)` |
| `Location` | `belongsTo(User, 'owner_id')`, `hasMany(LocationHour)`, `belongsToMany(User, 'location_staff')` sebagai `staff`, `hasMany(Service)`, `hasMany(Counter)`, `hasMany(Ticket)`, `hasManyThrough(CounterReservation, Counter)` |
| `LocationHour` | `belongsTo(Location)` |
| `Service` | `belongsTo(Location)`, `belongsToMany(Counter)`, `hasMany(Ticket)`, `hasMany(ServiceDailyCounter)`; `SoftDeletes` |
| `Counter` | `belongsTo(Location)`, `belongsToMany(Service)`, `belongsTo(User, 'current_staff_id')`, `hasMany(Ticket)`, `hasMany(CounterReservation)` |
| `ServiceDailyCounter` | `belongsTo(Service)` |
| `Ticket` | `belongsTo(Location)`, `belongsTo(Service)->withTrashed()`, `belongsTo(Counter)`, `belongsTo(User)` |
| `CounterReservation` | `belongsTo(Counter)`, `belongsTo(User, 'created_by')` |
| `DeviceToken` | `belongsTo(User)` |

Scope yang disiapkan: `Location::ownedBy($user)`, `Location::accessibleBy($user)` (pemilik atau petugas), `Ticket::active()`, `Ticket::forToday()`, `CounterReservation::activeAt(Carbon $now)`.

---

## 4. Diagram Status

### 4.1 Tiket

```mermaid
stateDiagram-v2
    [*] --> waiting: ambil nomor
    waiting --> called: panggil berikutnya
    waiting --> cancelled: dibatalkan pelanggan
    waiting --> expired: tickets:expire
    called --> called: panggil ulang (call_count < max_recalls)
    called --> serving: mulai layani
    called --> no_show: hanguskan
    called --> expired: tickets:expire
    serving --> done: selesai
    done --> [*]
    no_show --> [*]
    cancelled --> [*]
    expired --> [*]
```

Status aktif: `waiting`, `called`, `serving`. Status akhir tidak dapat diubah lagi.

### 4.2 Reservasi unit

```mermaid
stateDiagram-v2
    [*] --> booked: staf membuat reservasi
    booked --> checked_in: pemesan datang
    booked --> cancelled: dibatalkan
    booked --> no_show: lewat end_time (reservations:sync)
    checked_in --> completed: selesai lebih awal / lewat end_time
    completed --> [*]
    cancelled --> [*]
    no_show --> [*]
```

Loket terkunci reservasi selama `status ∈ {booked, checked_in}` dan `start_time ≤ sekarang < end_time` pada `reserved_date` hari ini.

### 4.3 Loket

```mermaid
stateDiagram-v2
    [*] --> closed
    closed --> open: petugas membuka
    open --> paused: istirahat
    paused --> open: lanjut
    open --> closed: tutup (tanpa tiket aktif)
    paused --> closed: tutup (tanpa tiket aktif)
```

---

## 5. Data Demo (`DemoDataSeeder`)

| Data | Isi |
|---|---|
| Pemilik | `owner@antriku.test` (Dylan) |
| Petugas | `staff1@antriku.test` (Bima), `staff2@antriku.test` (Sari) |
| Pelanggan | `leeah@antriku.test` (Leeah) |
| Kata sandi semua akun | `rahasia123` |
| Tempat 1 | Klinik Sehat Bojongsoang (Bandung), label "Loket": Pendaftaran (A), Poli Umum (B), Farmasi (C); Loket 1–3 |
| Tempat 2 | Barbershop Rapi (Bandung), label "Kursi": Potong Rambut (A), Cukur Jenggot (B); Kursi 1–4 dengan satu reservasi hari ini |
| Riwayat | Tiket 30 hari terakhir dengan waktu tunggu, durasi, hangus, dan rating bervariasi untuk laporan dan screenshot |
