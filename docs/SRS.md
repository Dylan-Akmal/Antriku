# Software Requirements Specification — Antriku

| | |
|---|---|
| **Proyek** | Antriku — Sistem Antrean Online Realtime |
| **Versi dokumen** | 1.0 |
| **Tanggal** | 15 Desember 2026 |
| **Penyusun** | Dylan Akmal Adi Mahendra |
| **Repositori** | Dylan-Akmal/Antriku |
| **Status** | Disetujui untuk implementasi |

---

## 1. Pendahuluan

### 1.1 Tujuan

Dokumen ini mendefinisikan kebutuhan fungsional dan non-fungsional, arsitektur realtime, rancangan API, kriteria penerimaan, dan rencana implementasi Antriku. Dokumen menjadi acuan tunggal selama pengembangan backend, aplikasi web, dan aplikasi mobile.

### 1.2 Gambaran produk

Antriku adalah aplikasi antrean online untuk tempat layanan seperti klinik, barbershop, layanan kampus, bengkel, atau restoran. Pemilik usaha mendaftarkan tempatnya, mengatur layanan dan loket, serta menugaskan petugas. Pelanggan mengambil nomor dari aplikasi, dari halaman web hasil scan QR, atau dibuatkan petugas. Petugas memanggil nomor dari web, layar TV ruang tunggu berubah seketika disertai suara panggilan, dan pelanggan menerima push notification ketika gilirannya hampir tiba.

Nilai utama bagi pengguna adalah pelanggan tidak perlu menunggu fisik di ruang tunggu, dan pemilik mendapat data waktu tunggu serta beban layanan yang nyata.

### 1.3 Hal baru dibanding project sebelumnya

| Kemampuan | Teknologi |
|---|---|
| Realtime WebSocket | Laravel Reverb (protokol Pusher), Laravel Echo di web, paket `laravel_reverb` di Flutter |
| Push notification | Firebase Cloud Messaging HTTP v1 lewat `google/auth` + HTTP client Laravel, `firebase_messaging` di Flutter |
| QR code | QR ambil nomor dibuat di web (`qrcode`), discan dengan `mobile_scanner` di Flutter atau kamera HP biasa |
| Suara panggilan | Web Speech API (`speechSynthesis`, suara id-ID) di layar TV |
| Concurrency | Penomoran dan pemanggilan dalam transaksi dengan `lockForUpdate` dan unique index |

### 1.4 Istilah

| Istilah | Arti |
|---|---|
| Tempat (location) | Satu lokasi usaha milik pemilik, mis. "Klinik Sehat Bojongsoang" |
| Layanan (service) | Jenis antrean di tempat, mis. "Poli Umum". Punya prefix nomor (A, B, C) |
| Loket (counter) | Titik layanan fisik: loket, meja, kursi barber, ruang periksa. Label tampilannya diatur per tempat |
| Tiket (ticket) | Satu nomor antrean, mis. `A-012`, berlaku untuk satu hari |
| Reservasi unit | Penguncian satu loket/unit pada rentang jam tertentu oleh staf |
| Tamu (guest) | Pelanggan tanpa akun, dikenali lewat `guest_id` (UUID yang disimpan di perangkat) |
| Prioritas | Tiket lansia, disabilitas, atau ibu hamil yang ditandai petugas |
| Hangus (no-show) | Tiket yang sudah dipanggil sampai batas panggil ulang tetapi orangnya tidak datang |
| Posisi | Jumlah tiket yang akan dilayani sebelum tiket ini pada layanan yang sama |
| ETA | Estimasi menit sampai tiket dipanggil |

### 1.5 Teknologi

| Bagian | Teknologi |
|---|---|
| Backend | Laravel 12, PHP 8.2 (XAMPP, Windows), MySQL, Sanctum, Reverb, database queue, scheduler |
| Web | Vue 3 + Vite + Tailwind CSS v4 + Pinia + Vue Router + Axios, JavaScript tanpa TypeScript, `laravel-echo` + `pusher-js` (atau `@laravel/echo-vue`), `qrcode` |
| Mobile | Flutter 3.41.9, emulator Pixel 8 (image **Google Play**), API `10.0.2.2:8000`, Reverb `10.0.2.2:8080`, `http`, `shared_preferences`, `laravel_reverb`, `firebase_core`, `firebase_messaging`, `flutter_local_notifications`, `mobile_scanner` |
| CI | GitHub Actions: Backend Tests, Web Build, Mobile Checks |
| Lisensi | MIT |

---

## 2. Deskripsi Umum

### 2.1 Peran pengguna

| Peran | Platform | Kemampuan utama |
|---|---|---|
| Pemilik (`owner`) | Web | Mengelola tempat, jam buka, layanan, loket, petugas, reservasi; melihat laporan; semua kemampuan petugas di tempatnya |
| Petugas (`staff`) | Web | Membuka loket, memanggil, memanggil ulang, melayani, menandai hangus, membuat tiket walk-in, menandai prioritas, mengelola reservasi unit |
| Pelanggan (`customer`) | Mobile (Flutter) | Mencari tempat, scan QR, mengambil nomor, memantau status realtime, menerima push, membatalkan, memberi rating, melihat riwayat |
| Tamu (tanpa akun) | Web publik dari scan QR, atau mode tamu di Flutter | Mengambil nomor dan memantau status; tamu di Flutter juga menerima push |
| Layar TV | Web publik `/tv/{slug}` | Menampilkan nomor dipanggil, suara panggilan, sisa antrean per layanan |

Akun petugas dibuat oleh pemilik (nama, email, kata sandi awal), tidak ada pendaftaran mandiri petugas.

### 2.2 Alur utama

```mermaid
sequenceDiagram
    actor P as Pelanggan (Flutter)
    actor S as Petugas (Web)
    participant API as Laravel API
    participant R as Reverb
    participant Q as Queue worker
    participant F as FCM
    participant TV as Layar TV

    P->>API: POST /locations/{slug}/tickets
    API-->>P: 201 tiket A-012, posisi 5, ETA 25 menit
    API->>R: TicketIssued (statistik tempat)
    R-->>TV: sisa antrean diperbarui
    S->>API: POST /staff/counters/{id}/call-next
    API->>R: TicketCalled A-009 Loket 2
    R-->>TV: tampil + suara "Nomor A-009, silakan ke Loket 2"
    API->>Q: EvaluateNearTurn(layanan)
    Q->>F: push ke pemilik A-012 (sisa 3 nomor)
    F-->>P: "Giliranmu hampir tiba"
    R-->>P: event statistik → aplikasi memuat ulang posisi
```

### 2.3 Asumsi dan batasan

1. Seluruh sistem berjalan lokal: XAMPP (Apache + MySQL), `php artisan serve`, `php artisan reverb:start`, `php artisan queue:work`, dan `php artisan schedule:work`. Tidak ada deploy pada versi 1.0.
2. Zona waktu tunggal Asia/Jakarta untuk semua tempat. Satu hari antrean = satu tanggal kalender.
3. PHP tetap 8.2 karena XAMPP. Konsekuensinya paket `laravel-notification-channels/fcm` dan `kreait/laravel-firebase` versi terbaru (butuh PHP 8.3) tidak dipakai; lihat ADR-004.
4. Push notification hanya ke aplikasi Flutter (akun maupun mode tamu). Halaman web tamu mendapat pembaruan realtime dan bunyi selama halaman terbuka, tanpa Web Push.
5. Emulator harus memakai system image Google Play agar FCM berfungsi, dan Android 13+ meminta izin `POST_NOTIFICATIONS`.
6. Browser membatasi autoplay suara, jadi layar TV wajib diklik sekali ("Aktifkan suara") setelah dibuka. Ketersediaan suara id-ID bergantung browser (Chrome menyediakan "Google Bahasa Indonesia"); jika tidak ada, hanya bunyi bel.
7. Nama dummy di data demo memakai "Leeah".

---

## 3. Kebutuhan Fungsional (EARS)

Format: **Ubiquitous** "Sistem harus …", **Event** "Ketika …, sistem harus …", **State** "Selama …, sistem harus …", **Conditional** "Selama …, ketika …, sistem harus …", **Optional** "Jika fitur … aktif, sistem harus …".

### 3.1 Autentikasi dan akun (AUTH)

- **FR-AUTH-01** Ketika pengunjung mengirim pendaftaran dengan nama, email unik, nomor HP, dan kata sandi minimal 8 karakter, sistem harus membuat akun berperan `customer` atau `owner` (dipilih saat daftar) dan mengembalikan token Sanctum.
- **FR-AUTH-02** Ketika kredensial login valid, sistem harus mengembalikan token dan data pengguna termasuk peran; ketika tidak valid, sistem harus mengembalikan 422 dengan pesan "Email atau kata sandi salah".
- **FR-AUTH-03** Sistem harus membatasi percobaan login maksimal 10 per menit per kombinasi email dan IP.
- **FR-AUTH-04** Ketika pengguna mengubah kata sandi, sistem harus memverifikasi kata sandi lama dan mencabut semua token lain milik pengguna.
- **FR-AUTH-05** Ketika pengguna logout, sistem harus mencabut token saat ini dan menghapus device token FCM perangkat itu.
- **FR-AUTH-06** Aplikasi web harus menolak login akun `customer` dengan pesan "Akun pelanggan menggunakan aplikasi mobile"; aplikasi mobile harus menolak login akun `owner` dan `staff`.

### 3.2 Tempat dan jam buka (LOC)

- **FR-LOC-01** Ketika pemilik membuat tempat, sistem harus menyimpan nama, kategori (klinik, barbershop, kampus, bengkel, restoran, lainnya), alamat, kota, label unit (default "Loket"), membuat slug unik, dan membuat 7 baris jam buka default (Senin–Sabtu 08:00–17:00, Minggu tutup).
- **FR-LOC-02** Pemilik harus dapat mengubah jam buka per hari, termasuk menandai hari tutup; jam tutup harus lebih besar dari jam buka.
- **FR-LOC-03** Ketika pemilik menjeda antrean dengan alasan opsional, sistem harus menolak pengambilan nomor baru di tempat itu sampai antrean dilanjutkan, sementara pemanggilan nomor yang sudah ada tetap berjalan.
- **FR-LOC-04** Sistem harus menyediakan katalog publik tempat dengan pencarian nama, filter kota dan kategori, dan paginasi 15 per halaman.
- **FR-LOC-05** Ketika detail tempat dibuka, sistem harus menampilkan status (buka, tutup, dijeda), jam hari ini, daftar layanan aktif dengan jumlah menunggu dan ETA, serta jumlah unit tersedia dari total unit.
- **FR-LOC-06** Selama tempat masih memiliki tiket atau reservasi aktif, ketika pemilik menghapus tempat, sistem harus menolak dengan 409.

### 3.3 Layanan (SRV)

- **FR-SRV-01** Pemilik harus dapat membuat layanan dengan nama, prefix satu huruf A–Z yang unik di tempat, kuota harian (default 100), batas panggil ulang (default 3), interval prioritas (default 3), ambang notifikasi sisa nomor (default 3), ambang notifikasi menit (default 10), dan durasi layanan default dalam menit (default 10).
- **FR-SRV-02** Ketika layanan dinonaktifkan, sistem harus menolak pengambilan nomor baru untuk layanan itu tanpa memengaruhi tiket yang sudah ada.
- **FR-SRV-03** Selama layanan memiliki tiket aktif hari ini, ketika pemilik menghapus layanan, sistem harus menolak dengan 409; tanpa tiket aktif, layanan bertiket historis dinonaktifkan alih-alih dihapus (soft delete).

### 3.4 Loket atau unit (CTR)

- **FR-CTR-01** Pemilik harus dapat membuat loket dengan nama unik di tempat (mis. "Loket 1", "Meja 4") dan memilih satu atau lebih layanan yang dilayani.
- **FR-CTR-02** Ketika petugas membuka loket, sistem harus mengubah status loket menjadi `open` dan mencatat petugas tersebut; sistem harus menolak dengan 409 jika loket sedang dipegang petugas lain atau petugas sedang membuka loket lain.
- **FR-CTR-03** Petugas harus dapat mengubah status loketnya menjadi `paused` (istirahat) dan `closed`; selama loket tidak `open`, loket tidak dapat memanggil dan tidak dihitung dalam ETA.
- **FR-CTR-04** Selama loket memiliki tiket berstatus `called` atau `serving`, ketika petugas menutup loket, sistem harus menolak dengan 409 "Selesaikan atau hanguskan nomor yang sedang dilayani".

### 3.5 Petugas (STF)

- **FR-STF-01** Pemilik harus dapat membuat akun petugas (nama, email, kata sandi awal) dan menugaskannya ke satu atau lebih tempat miliknya.
- **FR-STF-02** Ketika pemilik mencabut penugasan petugas dari tempat, sistem harus menutup loket yang sedang dipegang petugas itu di tempat tersebut jika tidak ada tiket aktif, atau menolak dengan 409 jika ada.
- **FR-STF-03** Sistem harus memastikan petugas hanya dapat mengakses data tempat yang ditugaskan kepadanya; akses ke tempat lain menghasilkan 404.

### 3.6 Pengambilan nomor (TKT)

- **FR-TKT-01** Ketika pelanggan, tamu, atau petugas (walk-in) mengambil nomor untuk layanan, sistem harus membuat tiket dengan nomor urut harian per layanan, kode `{prefix}-{nomor 3 digit}`, token publik acak 32 karakter, sumber (`app`, `web`, `walk_in`), dan mengembalikan posisi serta ETA.
- **FR-TKT-02** Sistem harus menghasilkan nomor tiket di dalam transaksi yang mengunci baris `service_daily_counters` dengan `lockForUpdate`, dengan unique index `(service_id, queue_date, number)` sebagai penjaga terakhir, sehingga dua permintaan bersamaan tidak pernah mendapat nomor yang sama.
- **FR-TKT-03** Ketika nomor diambil di luar jam buka hari ini, saat tempat dijeda, atau saat layanan nonaktif, sistem harus menolak dengan 409 dan pesan yang menyebut alasannya.
- **FR-TKT-04** Ketika jumlah tiket yang sudah diterbitkan hari ini untuk layanan (termasuk yang batal) mencapai kuota harian, sistem harus menolak dengan 409 "Kuota hari ini sudah habis".
- **FR-TKT-05** Selama orang yang sama (user_id, guest_id, atau nomor HP) masih memiliki tiket aktif (`waiting`, `called`, `serving`) pada layanan yang sama hari ini, ketika ia mengambil nomor lagi, sistem harus menolak dengan 409 dan menyertakan token tiket aktifnya.
- **FR-TKT-06** Pengambilan nomor sebagai tamu harus menyertakan `guest_id` (UUID v4) dan nama; nomor HP opsional. Walk-in oleh petugas hanya wajib nama.
- **FR-TKT-07** Ketika halaman web `/q/{slug}` dibuka dari scan QR, sistem harus menampilkan layanan yang tersedia dan formulir ambil nomor tamu, lalu mengarahkan ke halaman status `/t/{token}` setelah berhasil.
- **FR-TKT-08** Ketika aplikasi Flutter memindai QR berisi URL `/q/{slug}`, aplikasi harus membuka layar ambil nomor untuk tempat itu.
- **FR-TKT-09** Selama tiket berstatus `waiting`, ketika pemiliknya membatalkan, sistem harus mengubah status menjadi `cancelled`; pembatalan pada status lain ditolak dengan 409.
- **FR-TKT-10** Sistem harus membatasi pengambilan nomor maksimal 10 permintaan per menit per IP.

### 3.7 Pemanggilan dan pelayanan (CALL)

- **FR-CALL-01** Selama loket `open`, tidak terkunci reservasi aktif, dan tidak memiliki tiket `called`/`serving`, ketika petugas menekan "Panggil berikutnya", sistem harus memilih tiket sesuai aturan prioritas (FR-PRI-02) dari layanan yang dilayani loket, mengubahnya menjadi `called`, mengisi `counter_id`, `call_count = 1`, `first_called_at`, dan menyiarkan `TicketCalled`.
- **FR-CALL-02** Sistem harus menjalankan pemilihan dan penguncian tiket dalam satu transaksi dengan `lockForUpdate` sehingga dua loket yang menekan bersamaan tidak memanggil tiket yang sama.
- **FR-CALL-03** Ketika tidak ada tiket menunggu, sistem harus mengembalikan 404 "Tidak ada antrean menunggu" tanpa mengubah data.
- **FR-CALL-04** Selama tiket `called` dan `call_count` kurang dari batas panggil ulang layanan, ketika petugas menekan "Panggil ulang", sistem harus menambah `call_count`, memperbarui `last_called_at`, dan menyiarkan ulang `TicketCalled`.
- **FR-CALL-05** Selama `call_count` sudah mencapai batas, sistem harus menolak panggil ulang dengan 409 dan hanya menyediakan aksi "Hanguskan".
- **FR-CALL-06** Ketika petugas menandai tiket `called` sebagai hangus, sistem harus mengubah status menjadi `no_show`; tiket hangus tidak dapat diaktifkan kembali dan pelanggan harus mengambil nomor baru.
- **FR-CALL-07** Ketika petugas menekan "Mulai layani" pada tiket `called`, sistem harus mengubahnya menjadi `serving` dan mengisi `serving_started_at`; ketika menekan "Selesai", sistem harus mengubahnya menjadi `done` dan mengisi `finished_at`.
- **FR-CALL-08** Sistem harus menolak semua transisi status yang tidak ada di diagram status tiket (ERD bagian 4) dengan 409.

### 3.8 Prioritas (PRI)

- **FR-PRI-01** Petugas harus dapat menandai tiket sebagai prioritas beserta alasannya (lansia, disabilitas, ibu hamil, lainnya), baik saat membuat walk-in maupun pada tiket `waiting` yang sudah ada setelah verifikasi di lokasi. Pelanggan tidak dapat menandai prioritas sendiri.
- **FR-PRI-02** Ketika memilih tiket berikutnya untuk satu layanan, sistem harus memanggil tiket prioritas tertua jika ada tiket prioritas menunggu dan (`regular_streak` layanan hari itu ≥ interval prioritas, atau tidak ada tiket reguler menunggu); selain itu sistem harus memanggil tiket reguler tertua. Memanggil reguler menambah `regular_streak`, memanggil prioritas mengembalikannya ke 0.
- **FR-PRI-03** Untuk loket yang melayani beberapa layanan, sistem harus menerapkan FR-PRI-02 per layanan, lalu memilih kandidat dengan `taken_at` paling awal di antara layanan tersebut.

### 3.9 Reservasi unit (RSV)

- **FR-RSV-01** Pemilik dan petugas harus dapat membuat reservasi unit dengan loket, tanggal (hari ini sampai 30 hari ke depan), jam mulai, jam selesai, nama pemesan, nomor HP opsional, dan catatan.
- **FR-RSV-02** Sistem harus menolak reservasi dengan 422 jika rentang jam di luar jam buka tempat pada tanggal itu, dan dengan 409 jika bertumpang tindih dengan reservasi `booked`/`checked_in` lain pada loket yang sama (jam selesai tidak ikut, sehingga 13:00–15:00 dan 15:00–17:00 tidak bentrok).
- **FR-RSV-03** Selama waktu sekarang berada dalam rentang reservasi berstatus `booked` atau `checked_in`, sistem harus memperlakukan loket itu sebagai terkunci: tidak dapat memanggil antrean, tidak dihitung sebagai unit tersedia, dan tidak dihitung dalam ETA.
- **FR-RSV-04** Ketika reservasi mulai berlaku saat loket masih melayani tiket, sistem harus mengizinkan tiket itu diselesaikan atau dihanguskan, tetapi menolak "Panggil berikutnya" dengan 409 "Unit sedang direservasi sampai HH:MM".
- **FR-RSV-05** Petugas harus dapat menandai reservasi `checked_in` (pemesan datang), `completed` (selesai lebih awal sehingga unit langsung kembali tersedia), atau `cancelled`.
- **FR-RSV-06** Ketika jam selesai reservasi lewat, tugas terjadwal harus mengubah `booked` menjadi `no_show` dan `checked_in` menjadi `completed`.
- **FR-RSV-07** Ketika reservasi mulai atau berakhir, sistem harus menyiarkan perubahan ketersediaan unit sehingga layar TV dan detail tempat menampilkan "Tersedia X dari Y" yang baru.

### 3.10 Layar TV (DSP)

- **FR-DSP-01** Halaman publik `/tv/{slug}` harus menampilkan nomor yang sedang dipanggil per loket dengan ukuran besar, lima panggilan terakhir, dan sisa menunggu serta ETA per layanan.
- **FR-DSP-02** Ketika event `TicketCalled` diterima, layar harus menyorot nomor itu selama 5 detik, membunyikan bel, lalu mengucapkan "Nomor antrean A, nol satu dua, silakan ke Loket 2" dengan suara id-ID; panggilan yang datang bersamaan diantrekan dan diucapkan bergiliran.
- **FR-DSP-03** Jika suara belum diaktifkan oleh klik, layar harus menampilkan tombol "Aktifkan suara" dan tetap memperbarui tampilan tanpa suara.
- **FR-DSP-04** Selama koneksi WebSocket terputus, layar harus menampilkan indikator "Menyambung ulang…", melakukan polling snapshot setiap 15 detik, dan memuat ulang snapshot penuh setelah tersambung kembali.

### 3.11 Notifikasi (NTF)

- **FR-NTF-01** Ketika aplikasi Flutter memperoleh token FCM, aplikasi harus mendaftarkannya ke `POST /api/devices` bersama `guest_id` (mode tamu) atau token Sanctum (akun); token yang sama diperbarui, bukan diduplikasi.
- **FR-NTF-02** Ketika tiket dipanggil atau dipanggil ulang, sistem harus mengirim push "Nomor A-012 dipanggil ke Loket 2" ke semua device token pemilik tiket.
- **FR-NTF-03** Setelah setiap pemanggilan, sistem harus mengevaluasi tiket `waiting` pada layanan itu dan mengirim push "Giliranmu hampir tiba" satu kali per tiket (ditandai `near_notified_at`) ketika posisi ≤ ambang sisa nomor **atau** ETA ≤ ambang menit, mana yang lebih dulu terpenuhi.
- **FR-NTF-04** Tugas terjadwal setiap menit harus mengevaluasi ulang ambang menit (FR-NTF-03) karena ETA dapat turun tanpa ada pemanggilan.
- **FR-NTF-05** Ketika FCM mengembalikan `UNREGISTERED` atau `INVALID_ARGUMENT` untuk sebuah token, sistem harus menghapus device token itu.
- **FR-NTF-06** Pengiriman push harus berjalan di queue dengan 3 kali percobaan dan jeda 10, 30, 60 detik; kegagalan push tidak boleh menggagalkan permintaan API pemanggilan.
- **FR-NTF-07** Selama aplikasi di latar depan, aplikasi harus menampilkan pesan FCM lewat `flutter_local_notifications`; ketika notifikasi diketuk, aplikasi harus membuka layar status tiket terkait.

### 3.12 Estimasi dan status tiket (EST)

- **FR-EST-01** Sistem harus menghitung rata-rata durasi layanan dari maksimal 20 tiket `done` terakhir pada layanan itu dalam 7 hari (`finished_at − serving_started_at`); jika kurang dari 5 data, pakai durasi default layanan.
- **FR-EST-02** Sistem harus menghitung posisi sebagai jumlah tiket `waiting` yang akan dipanggil lebih dulu berdasarkan urutan FR-PRI-02, dan ETA = ⌈(posisi + 1) ÷ jumlah loket aktif yang melayani layanan⌉ × rata-rata durasi.
- **FR-EST-03** Selama tidak ada loket aktif untuk layanan, sistem harus mengembalikan ETA `null` dan teks "Menunggu loket dibuka".
- **FR-EST-04** Halaman status tiket (web dan Flutter) harus menampilkan kode, layanan, status, posisi, ETA, loket ketika dipanggil, dan memperbarui otomatis lewat WebSocket tanpa muat ulang manual.

### 3.13 Riwayat dan rating (HIS)

- **FR-HIS-01** Pelanggan berakun harus dapat melihat riwayat tiketnya dengan filter status dan paginasi 15; tamu di Flutter melihat riwayat berdasarkan `guest_id` perangkat.
- **FR-HIS-02** Selama tiket berstatus `done` dan belum lebih dari 7 hari, pemilik tiket harus dapat memberi rating 1–5 dan komentar maksimal 500 karakter satu kali; rating ulang ditolak dengan 409.

### 3.14 Laporan pemilik (RPT)

- **FR-RPT-01** Sistem harus menyediakan ringkasan hari ini per tempat: tiket diterbitkan, menunggu, dilayani, hangus, batal, rata-rata waktu tunggu, loket aktif.
- **FR-RPT-02** Sistem harus menyediakan laporan bulanan per tempat: jumlah per status, rata-rata waktu tunggu (`first_called_at − taken_at`), rata-rata durasi layanan, rasio hangus, distribusi per jam (histogram jam tersibuk), rincian per layanan dan per loket, rata-rata rating, serta jumlah dan status reservasi.

### 3.15 Tugas terjadwal (SYS)

- **FR-SYS-01** Perintah `tickets:expire` setiap 5 menit harus mengubah tiket `waiting`/`called` dari tanggal sebelumnya, atau dari hari ini setelah jam tutup tempat, menjadi `expired`.
- **FR-SYS-02** Perintah `reservations:sync` setiap menit harus menjalankan FR-RSV-06 dan menyiarkan perubahan ketersediaan untuk reservasi yang baru mulai atau berakhir.
- **FR-SYS-03** Perintah `tickets:notify-near` setiap menit harus menjalankan FR-NTF-04.

---

## 4. Kebutuhan Non-Fungsional

| ID | Kategori | Kebutuhan | Cara verifikasi |
|---|---|---|---|
| NFR-01 | Latensi realtime | Event pemanggilan sampai di layar TV dan aplikasi dalam < 1 detik di lingkungan lokal | Uji manual dengan stopwatch dan log `created_at` event |
| NFR-02 | Kinerja API | Endpoint ambil nomor dan panggil berikutnya < 300 ms p95 dengan 500 tiket per hari per tempat | Uji beban sederhana (lihat 8.4) |
| NFR-03 | Konsistensi | Tidak ada nomor ganda dan tidak ada tiket yang dipanggil dua loket | Tes concurrency + unique index |
| NFR-04 | Keamanan | Semua endpoint pemilik/petugas memakai `auth:sanctum` dan middleware peran; channel privat diotorisasi lewat `/broadcasting/auth`; token publik tiket 32 karakter acak; data milik pihak lain menghasilkan 404, bukan 403 | Tes otorisasi per endpoint |
| NFR-05 | Privasi | Layar TV dan channel publik hanya memuat kode tiket, nama layanan, dan nama loket, tanpa nama atau nomor HP pelanggan | Tes payload event |
| NFR-06 | Rahasia | File service account Firebase disimpan di `storage/app/private/firebase-credentials.json`, di-ignore git; CI memakai `Http::fake` | Cek `.gitignore` dan workflow |
| NFR-07 | Ketahanan | Jika Reverb mati, API tetap berfungsi dan klien jatuh ke polling 15 detik; jika FCM gagal, pemanggilan tetap sukses | Matikan Reverb/queue saat uji manual |
| NFR-08 | Bahasa | Seluruh pesan validasi dan UI berbahasa Indonesia (`lang/id`) | Tes pesan validasi |
| NFR-09 | Aksesibilitas TV | Nomor dipanggil minimal setinggi 20% layar, kontras tinggi, terbaca dari 5 meter | Uji visual di layar 1920×1080 |
| NFR-10 | Kualitas kode | Backend ≥ 250 tes fitur dan unit; `flutter analyze` bersih; build web tanpa error; tiga workflow CI hijau | GitHub Actions |
| NFR-11 | Rate limit | Login 10/menit, ambil nomor 10/menit/IP, registrasi device 20/menit/IP | Tes throttle |

---

## 5. Arsitektur

### 5.1 Ringkasan

Antriku adalah **monolit modular Laravel** dengan tiga klien. Laravel menjadi satu-satunya sumber kebenaran; Reverb hanya menyiarkan perubahan, tidak pernah menjadi sumber data. Setiap klien selalu bisa memulihkan keadaan dengan mengambil snapshot lewat REST.

```mermaid
graph TD
    subgraph Klien
        WEB["Web Vue 3<br/>pemilik & petugas"]
        PUB["Web publik<br/>/q/:slug, /t/:token"]
        TV["Layar TV<br/>/tv/:slug"]
        MOB["Flutter<br/>pelanggan & tamu"]
    end

    subgraph "Laravel 12 (php artisan serve :8000)"
        API["REST API<br/>Sanctum + Form Request"]
        SVC["Domain services<br/>TicketIssuer, QueueCaller,<br/>PriorityPicker, EtaCalculator,<br/>ReservationGuard, ReportService"]
        EVT["Broadcast events<br/>ShouldBroadcastNow + afterCommit"]
        JOB["Jobs (database queue)<br/>SendPushJob, EvaluateNearTurnJob"]
        SCH["Scheduler<br/>tickets:expire, reservations:sync,<br/>tickets:notify-near"]
    end

    DB[("MySQL<br/>antriku")]
    REV["Laravel Reverb<br/>:8080 WebSocket"]
    FCM["Firebase Cloud<br/>Messaging HTTP v1"]

    WEB -->|HTTP + Bearer| API
    PUB -->|HTTP| API
    TV -->|HTTP snapshot| API
    MOB -->|HTTP + Bearer / guest_id| API
    API --> SVC --> DB
    SVC --> EVT --> REV
    SVC --> JOB
    SCH --> SVC
    JOB --> FCM
    REV -.->|ws| WEB
    REV -.->|ws| PUB
    REV -.->|ws| TV
    REV -.->|ws| MOB
    FCM -.->|push| MOB
```

### 5.2 Channel dan event realtime

| Channel | Jenis | Pendengar | Event |
|---|---|---|---|
| `locations.{slug}` | Publik | Layar TV, detail tempat (web publik & Flutter), halaman status tiket | `TicketCalled`, `QueueStatsUpdated`, `LocationStatusChanged` |
| `tickets.{public_token}` | Publik (token rahasia) | Pemilik tiket (web publik & Flutter) | `TicketUpdated` |
| `staff.locations.{id}` | Privat | Pemilik dan petugas tempat | `QueueBoardChanged`, `CounterUpdated`, `ReservationChanged` |

Payload ringkas:

```json
// TicketCalled pada locations.{slug}
{ "ticket_code": "A-012", "service": "Poli Umum", "counter": "Loket 2",
  "call_count": 1, "called_at": "2026-12-20T09:15:02+07:00" }

// QueueStatsUpdated pada locations.{slug}
{ "services": [ { "id": 3, "name": "Poli Umum", "waiting": 7, "eta_minutes": 25,
                  "now_serving": ["A-011", "A-012"] } ],
  "units": { "available": 3, "total": 4 }, "version": 1734660902 }

// TicketUpdated pada tickets.{token}
{ "status": "called", "counter": "Loket 2", "call_count": 2 }
```

Halaman status tiket mendengarkan `QueueStatsUpdated` lalu memuat ulang `GET /api/tickets/{token}` dengan debounce 1 detik untuk mendapat posisi dan ETA terbaru (ADR-003).

### 5.3 Alur "Panggil berikutnya"

```mermaid
sequenceDiagram
    participant W as Web petugas
    participant C as CallNextController
    participant QC as QueueCaller
    participant DB as MySQL
    participant R as Reverb
    participant J as Queue

    W->>C: POST /staff/counters/7/call-next
    C->>QC: callNext(counter 7)
    QC->>DB: BEGIN
    QC->>DB: SELECT counter FOR UPDATE
    QC->>QC: cek open, reservasi aktif, tiket aktif
    QC->>DB: SELECT service_daily_counters FOR UPDATE
    QC->>DB: SELECT kandidat waiting FOR UPDATE (PriorityPicker)
    QC->>DB: UPDATE ticket → called, streak
    QC->>DB: COMMIT
    Note over QC,R: event dikirim setelah commit
    QC->>R: TicketCalled, QueueStatsUpdated, TicketUpdated, QueueBoardChanged
    QC->>J: SendPushJob(tiket dipanggil), EvaluateNearTurnJob(layanan)
    C-->>W: 200 TicketResource
```

### 5.4 Keputusan arsitektur (ADR)

#### ADR-001: Laravel Reverb sebagai server WebSocket

- **Status:** Diterima
- **Konteks:** Butuh siaran realtime ke web, TV, dan Flutter; lingkungan lokal Windows; ingin belajar ekosistem Laravel resmi.
- **Keputusan:** Pakai Laravel Reverb (protokol Pusher) di port 8080. Web memakai Laravel Echo, Flutter memakai paket `laravel_reverb` (Dart murni, mendukung header Bearer untuk channel privat).
- **Alternatif:** Pusher/Ably hosted (mudah, tetapi akun eksternal dan kuota gratis terbatas); Socket.IO + Node (menambah runtime kedua); polling saja (tidak realtime, boros).
- **Konsekuensi:** (+) gratis, satu ekosistem, mudah dites dengan `Event::fake`. (−) satu proses tambahan yang harus berjalan; paket Flutter komunitas masih versi 0.x sehingga dibungkus dalam `RealtimeClient` sendiri agar mudah diganti.

#### ADR-002: `ShouldBroadcastNow` + dispatch setelah commit

- **Status:** Diterima
- **Konteks:** Event antrean harus terasa seketika; event yang terkirim sebelum transaksi commit bisa membuat klien membaca data lama.
- **Keputusan:** Event siaran memakai `ShouldBroadcastNow` dan `ShouldDispatchAfterCommit`. Pekerjaan ke jaringan luar (FCM) memakai job queue.
- **Alternatif:** `ShouldBroadcast` biasa lewat queue (menambah latensi dan ketergantungan pada worker untuk tampilan TV).
- **Konsekuensi:** (+) latensi rendah, tampilan TV tidak bergantung pada worker. (−) permintaan API sedikit lebih lama (siaran sinkron ke Reverb lokal, beberapa ms); jika Reverb mati, siaran gagal sehingga pengiriman dibungkus `try/catch` + log agar API tetap sukses (NFR-07).

#### ADR-003: Posisi dihitung server, klien memuat ulang setelah event statistik

- **Status:** Diterima
- **Konteks:** Setiap pemanggilan mengubah posisi semua tiket menunggu. Mengirim event per tiket menghasilkan N siaran per panggilan.
- **Keputusan:** Satu event `QueueStatsUpdated` per tempat; halaman status tiket memuat ulang tiketnya sendiri dengan debounce 1 detik. Event per tiket (`TicketUpdated`) hanya untuk perubahan status tiket itu.
- **Alternatif:** Event per tiket (presisi tapi boros); mengirim urutan antrean penuh di channel publik (membocorkan data).
- **Konsekuensi:** (+) siaran konstan per panggilan, logika urutan hanya di server. (−) ada satu permintaan HTTP per klien per perubahan; wajar untuk skala satu tempat (puluhan klien).

#### ADR-004: FCM HTTP v1 lewat `google/auth` + HTTP client Laravel

- **Status:** Diterima
- **Konteks:** XAMPP memakai PHP 8.2. `laravel-notification-channels/fcm` 6.2 dan `kreait/laravel-firebase` 7.3 mensyaratkan PHP 8.3. `google/auth` 1.56 mendukung PHP ^8.1.
- **Keputusan:** Buat `App\Services\Push\FcmClient` yang mengambil access token OAuth dari service account dengan `google/auth` (di-cache 50 menit) dan mengirim `POST https://fcm.googleapis.com/v1/projects/{id}/messages:send` lewat `Http`. Dibungkus kanal notifikasi kustom `FcmChannel`.
- **Alternatif:** Upgrade PHP ke 8.3 di luar XAMPP (mengganggu project lama dan workflow CI); paket FCM versi lama (risiko usang).
- **Konsekuensi:** (+) dependensi minimal, sepenuhnya bisa dites dengan `Http::fake`, paham cara kerja FCM v1. (−) penanganan error FCM ditulis sendiri (FR-NTF-05).

#### ADR-005: Penomoran memakai tabel penghitung harian dengan kunci baris

- **Status:** Diterima
- **Konteks:** `MAX(number)+1` rawan balapan saat dua orang mengambil nomor bersamaan.
- **Keputusan:** Tabel `service_daily_counters (service_id, queue_date)` dikunci `lockForUpdate`, `last_number` dinaikkan, unique index pada tiket sebagai jaring pengaman. Kolom `regular_streak` di tabel yang sama menyimpan status interval prioritas.
- **Alternatif:** Redis INCR (perlu Redis di Windows); auto increment global (nomor tidak reset harian).
- **Konsekuensi:** (+) benar secara konkuren di MySQL InnoDB, mudah dites. (−) kunci baris menyerialkan pengambilan nomor per layanan, tidak masalah untuk skala ini.

#### ADR-006: Akses tamu memakai `guest_id` dan token publik tiket

- **Status:** Diterima
- **Konteks:** Tamu harus bisa mengambil nomor dan memantau tiket tanpa akun, termasuk di Flutter untuk push.
- **Keputusan:** Klien membuat UUID v4 `guest_id` sekali dan menyimpannya (localStorage/SharedPreferences). Tiket diakses lewat `public_token` 32 karakter acak. Tidak ada endpoint yang mendaftar tiket berdasarkan data selain `guest_id` atau akun.
- **Alternatif:** Verifikasi OTP nomor HP (biaya SMS, di luar cakupan).
- **Konsekuensi:** (+) tanpa gesekan. (−) satu orang bisa membuat banyak `guest_id`; diredam dengan rate limit per IP, kuota harian, dan cek nomor HP bila diisi.

#### ADR-007: Format respons tetap gaya Laravel

- **Status:** Diterima
- **Konteks:** Skill api-designer menyarankan RFC 7807 dan versi URL, sedangkan empat project sebelumnya memakai `{ "message", "errors" }` dan prefix `/api`.
- **Keputusan:** Pertahankan format error JSON Laravel dan prefix `/api` agar konsisten antar portofolio dan Echo (`/broadcasting/auth`). Perubahan besar di masa depan memakai `/api/v2`.
- **Konsekuensi:** (+) konsisten dan cepat dikerjakan. (−) tidak mengikuti standar RFC 7807.

### 5.5 Risiko dan mitigasi

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Emulator tanpa Google Play services | Push tidak pernah sampai | Pakai image "Google Play" Pixel 8; cek di awal fase mobile |
| Versi `firebase_messaging` tidak cocok dengan Flutter 3.41.9 (seperti kasus `flutter_local_notifications` 23.x di Rutinku) | Build gagal | Patok versi yang kompatibel saat `flutter pub add`, catat di mobile/README |
| Port 8080 dipakai aplikasi lain (mis. Tomcat XAMPP) | Reverb gagal start | `REVERB_PORT` bisa diganti; dokumentasikan di README |
| Lupa menjalankan `queue:work` / `schedule:work` | Push dan kedaluwarsa tidak jalan | README berisi "4 terminal wajib"; skrip `composer dev` menjalankan semuanya |
| Suara id-ID tidak tersedia di browser | TV hanya berbunyi bel | Fallback bel + teks besar; uji di Chrome |
| Paket Flutter Reverb versi 0.x berubah API | Kode realtime rusak | Bungkus dalam `RealtimeClient` dengan antarmuka sendiri |
| Waktu sistem berbeda dengan tes | Tes jam buka/reservasi rapuh | `Carbon::setTestNow` di semua tes waktu, tanggal relatif |

---

## 6. Rancangan API

Semua endpoint berawalan `/api`, respons JSON, snake_case, paginasi `?page=` 15 per halaman dengan `meta` dan `links` bawaan Laravel. Aksi status memakai sub-resource `POST` (mis. `/call-next`) karena merupakan perintah, bukan perubahan data bebas.

### 6.1 Publik dan autentikasi

| Method | Endpoint | Akses | Keterangan |
|---|---|---|---|
| GET | `/health` | Publik | Cek API |
| POST | `/auth/register` | Publik | `role`: customer/owner |
| POST | `/auth/login` | Publik | throttle 10/menit |
| POST | `/auth/logout` | Sanctum | Cabut token + device token |
| GET, PUT | `/me` | Sanctum | Lihat/ubah profil |
| PUT | `/me/password` | Sanctum | Cabut token lain |
| GET | `/me/tickets` | customer | Riwayat, filter `status` |
| POST | `/devices` | Publik/Sanctum | `token`, `platform`, `guest_id?` |
| DELETE | `/devices/{token}` | Publik/Sanctum | Hapus token |
| GET | `/locations` | Publik | `search`, `city`, `category` |
| GET | `/locations/{slug}` | Publik | Detail + layanan + statistik |
| GET | `/locations/{slug}/display` | Publik | Snapshot layar TV |
| POST | `/locations/{slug}/tickets` | Publik/customer | Ambil nomor; tamu wajib `guest_id`, `guest_name` |
| GET | `/tickets/{token}` | Pemegang token | Status, posisi, ETA |
| POST | `/tickets/{token}/cancel` | Pemegang token | Hanya `waiting` |
| POST | `/tickets/{token}/rating` | Pemegang token | Hanya `done`, ≤ 7 hari |
| GET | `/guest/tickets?guest_id=` | Publik | Riwayat tamu di perangkat |

### 6.2 Pemilik (`role:owner`)

| Method | Endpoint | Keterangan |
|---|---|---|
| GET, POST | `/owner/locations` | Daftar & buat tempat |
| GET, PUT, DELETE | `/owner/locations/{location}` | Detail, ubah, hapus |
| PUT | `/owner/locations/{location}/hours` | Ubah 7 jam buka |
| POST | `/owner/locations/{location}/pause`, `/resume` | Jeda/lanjutkan antrean |
| GET, POST | `/owner/locations/{location}/services` | Layanan |
| PUT, DELETE | `/owner/services/{service}` | |
| GET, POST | `/owner/locations/{location}/counters` | Loket + `service_ids[]` |
| PUT, DELETE | `/owner/counters/{counter}` | |
| GET, POST | `/owner/locations/{location}/staff` | Daftar/buat & tugaskan petugas |
| DELETE | `/owner/locations/{location}/staff/{user}` | Cabut penugasan |
| GET | `/owner/locations/{location}/summary` | Ringkasan hari ini |
| GET | `/owner/locations/{location}/reports/monthly?month=2026-12` | Laporan bulanan |

### 6.3 Petugas (`role:owner,staff` + penugasan tempat)

| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/staff/locations` | Tempat yang ditugaskan |
| GET | `/staff/locations/{location}/board` | Papan antrean: loket, tiket aktif, menunggu per layanan |
| POST | `/staff/locations/{location}/tickets` | Walk-in, `is_priority?`, `priority_reason?` |
| POST | `/staff/counters/{counter}/open`, `/pause`, `/close` | Status loket |
| POST | `/staff/counters/{counter}/call-next` | Panggil berikutnya |
| POST | `/staff/tickets/{ticket}/recall` | Panggil ulang |
| POST | `/staff/tickets/{ticket}/start`, `/finish`, `/no-show` | Transisi status |
| POST | `/staff/tickets/{ticket}/priority` | Tandai prioritas + alasan |
| GET, POST | `/staff/locations/{location}/reservations?date=` | Reservasi unit |
| POST | `/staff/reservations/{reservation}/check-in`, `/complete`, `/cancel` | Status reservasi |
| POST | `/broadcasting/auth` | Otorisasi channel privat (Sanctum) |

Total sekitar 60 rute.

---

## 7. Kriteria Penerimaan (Given/When/Then)

**AC-01 Ambil nomor dari aplikasi**
Given Leeah login di Flutter dan "Klinik Sehat" buka dengan layanan Poli Umum (prefix A) yang sudah menerbitkan 11 nomor hari ini,
When Leeah mengambil nomor Poli Umum,
Then ia menerima tiket `A-012` dengan posisi dan ETA, dan layar TV menampilkan jumlah menunggu bertambah satu dalam 1 detik.

**AC-02 Nomor tidak ganda**
Given dua permintaan ambil nomor untuk layanan yang sama dikirim bersamaan,
When keduanya diproses,
Then keduanya mendapat nomor berbeda yang berurutan.

**AC-03 Satu nomor aktif**
Given tamu dengan `guest_id` X memiliki tiket `waiting` di Poli Umum,
When tamu itu mengambil nomor Poli Umum lagi,
Then sistem mengembalikan 409 beserta token tiket aktifnya.

**AC-04 Di luar jam buka atau dijeda**
Given tempat tutup pukul 17:00 dan sekarang 17:05 (atau tempat sedang dijeda),
When pelanggan mengambil nomor,
Then sistem menolak dengan 409 dan pesan alasan yang sesuai.

**AC-05 Kuota habis**
Given kuota Poli Umum 50 dan sudah terbit 50 tiket hari ini,
When pelanggan mengambil nomor,
Then sistem menolak dengan 409 "Kuota hari ini sudah habis".

**AC-06 Panggil dan layar TV**
Given Loket 2 terbuka melayani Poli Umum dan `A-009` adalah tiket tertua,
When petugas menekan "Panggil berikutnya",
Then `A-009` berstatus `called` di Loket 2, layar TV menyorot `A-009` dan mengucapkan panggilan, dan pemilik `A-009` menerima push "dipanggil".

**AC-07 Dua loket bersamaan**
Given Loket 1 dan Loket 2 melayani layanan yang sama dan hanya ada satu tiket menunggu,
When keduanya menekan "Panggil berikutnya" bersamaan,
Then hanya satu loket mendapat tiket dan yang lain menerima 404 "Tidak ada antrean menunggu".

**AC-08 Panggil ulang sampai hangus**
Given batas panggil ulang 3 dan `A-010` sudah dipanggil 3 kali,
When petugas mencoba panggil ulang,
Then sistem menolak dengan 409; ketika petugas menekan "Hanguskan", status menjadi `no_show` dan pelanggan tidak dapat mengaktifkannya kembali.

**AC-09 Prioritas selang-seling**
Given interval prioritas 3, ada 5 tiket reguler dan 2 tiket prioritas menunggu, dan `regular_streak` 0,
When petugas memanggil 7 kali,
Then urutan panggilan adalah R, R, R, P, R, R, P (panggilan ke-7 memanggil prioritas karena reguler sudah habis walaupun `regular_streak` baru 2).

**AC-10 Notifikasi hampir tiba (sisa nomor)**
Given ambang sisa 3 nomor dan ambang 10 menit, ETA masih 30 menit, tiket Leeah di posisi 4,
When satu tiket di depannya dipanggil sehingga posisinya 3,
Then Leeah menerima satu push "Giliranmu hampir tiba", dan tidak menerima push yang sama lagi pada panggilan berikutnya.

**AC-11 Notifikasi hampir tiba (menit)**
Given ambang 10 menit, posisi Leeah 5, dan ETA turun menjadi 9 menit karena loket tambahan dibuka,
When tugas `tickets:notify-near` berjalan,
Then Leeah menerima push "hampir tiba".

**AC-12 Reservasi mengunci unit**
Given tempat punya 4 meja dan Meja 4 direservasi 13:00–15:00,
When jam 13:00 tiba,
Then detail tempat dan layar TV menampilkan "Tersedia 3 dari 4", Meja 4 tidak bisa "Panggil berikutnya" (409), dan ETA dihitung dengan 3 meja; pukul 15:00 (atau saat reservasi diselesaikan lebih awal) Meja 4 kembali tersedia.

**AC-13 Reservasi bentrok**
Given Meja 4 sudah direservasi 13:00–15:00,
When staf membuat reservasi Meja 4 pukul 14:00–16:00,
Then sistem menolak dengan 409; reservasi 15:00–17:00 diterima.

**AC-14 Halaman tamu dari QR**
Given pengunjung tanpa aplikasi memindai QR di ruang tunggu dengan kamera HP,
When ia mengisi nama dan mengambil nomor,
Then ia diarahkan ke `/t/{token}` yang memperbarui posisi otomatis saat nomor lain dipanggil.

**AC-15 Reverb mati**
Given Reverb dihentikan,
When petugas memanggil nomor,
Then API tetap mengembalikan 200, layar TV menampilkan "Menyambung ulang…" dan memperbarui lewat polling dalam 15 detik.

**AC-16 Rating**
Given tiket Leeah berstatus `done` kemarin,
When Leeah memberi 5 bintang dan komentar,
Then rating tersimpan dan muncul di rata-rata rating laporan bulanan; rating kedua ditolak 409.

**AC-17 Isolasi data**
Given petugas Bima hanya ditugaskan di "Barbershop Rapi",
When Bima memanggil loket milik "Klinik Sehat",
Then sistem mengembalikan 404.

**AC-18 Kedaluwarsa harian**
Given masih ada tiket `waiting` dari kemarin,
When `tickets:expire` berjalan,
Then tiket itu berstatus `expired` dan tidak muncul di papan antrean hari ini.

---

## 8. Penanganan Error

| Kondisi | HTTP | Pesan ke pengguna |
|---|---|---|
| Validasi gagal | 422 | Pesan per field dari `lang/id` |
| Belum login / token tidak valid | 401 | "Silakan masuk terlebih dahulu" |
| Peran tidak sesuai | 403 | "Anda tidak memiliki akses ke fitur ini" |
| Data milik pihak lain / tidak ada | 404 | "Data tidak ditemukan" |
| Tidak ada antrean menunggu | 404 | "Tidak ada antrean menunggu" |
| Tempat tutup | 409 | "Tempat sedang tutup. Buka hari ini pukul 08:00–17:00" |
| Tempat dijeda | 409 | "Pengambilan nomor sedang dijeda: {alasan}" |
| Layanan nonaktif | 409 | "Layanan ini sedang tidak menerima antrean" |
| Kuota habis | 409 | "Kuota hari ini sudah habis" |
| Masih punya tiket aktif | 409 | "Kamu masih punya nomor aktif A-012" + `active_ticket_token` |
| Loket tidak terbuka / dipegang orang lain | 409 | "Loket belum dibuka" / "Loket sedang digunakan {nama}" |
| Loket masih punya tiket aktif | 409 | "Selesaikan atau hanguskan nomor yang sedang dilayani" |
| Loket terkunci reservasi | 409 | "Unit sedang direservasi sampai 15:00" |
| Batas panggil ulang tercapai | 409 | "Batas panggil ulang tercapai. Hanguskan nomor ini" |
| Transisi status tidak sah | 409 | "Nomor ini tidak bisa {aksi} karena berstatus {status}" |
| Reservasi bentrok | 409 | "Unit sudah direservasi pada jam tersebut" |
| Hapus tempat/layanan/loket yang masih dipakai | 409 | "Masih ada antrean atau reservasi aktif" |
| Rating ganda / tiket belum selesai | 409 | "Rating sudah diberikan" / "Rating hanya untuk nomor yang selesai dilayani" |
| Rate limit | 429 | "Terlalu banyak percobaan. Coba lagi dalam {n} detik" |
| Gagal siaran ke Reverb | — (tetap 200) | Dicatat di log, klien memakai polling |
| Gagal kirim FCM | — (job retry) | Dicatat di `failed_jobs` setelah 3 percobaan |

---

## 9. Strategi Pengujian

### 9.1 Cakupan

| Lapisan | Alat | Fokus |
|---|---|---|
| Unit backend | PHPUnit | `PriorityPicker`, `EtaCalculator`, `ReservationGuard`, `TicketStateMachine`, `OpeningHours` |
| Fitur backend | PHPUnit + MySQL `antriku_test` | Semua endpoint: sukses, validasi, otorisasi (401/403/404), 409 bisnis |
| Siaran | `Event::fake` / `Broadcast` assertion | Event yang benar, channel yang benar, payload tanpa data pribadi |
| Push | `Http::fake`, `Queue::fake`, `Notification::fake` | Isi pesan FCM, `near_notified_at`, penghapusan token tidak valid, retry |
| Waktu | `Carbon::setTestNow` | Jam buka, kedaluwarsa, reservasi, ETA |
| Concurrency | Tes dua koneksi DB / pemanggilan berulang dalam transaksi + unique index | AC-02, AC-07 |
| Web | `npm run build` di CI, uji manual dua browser (petugas + TV) | Realtime, suara, reconnect |
| Mobile | `flutter analyze`, `flutter test` (model, parser, `RealtimeClient` dengan fake, widget layar status) | Parsing tiket, status UI, navigasi dari notifikasi |

### 9.2 Kasus uji penting per area

Tiket: nomor berurutan per layanan, reset di hari berikutnya, prefix berbeda per layanan, tiket aktif ganda (user, guest_id, nomor HP), kuota tepat di batas (ke-50 diterima, ke-51 ditolak), jam buka tepat di batas (17:00 ditolak karena jam tutup tidak ikut), hari tutup.

Pemanggilan: loket tertutup/dijeda, loket orang lain, tiket aktif masih ada, reservasi aktif, antrean kosong, loket multi-layanan memilih `taken_at` tertua, prioritas selang-seling (AC-09), prioritas saat reguler kosong, panggil ulang batas tepat, hangus, setiap transisi tidak sah.

Reservasi: batas jam buka, tumpang tindih di ujung (15:00–17:00 diterima), loket lain tidak terpengaruh, selesai lebih awal, sinkron terjadwal `no_show`/`completed`, ETA dengan unit terkunci.

Keamanan: petugas tempat lain 404, pelanggan ke endpoint petugas 403, token tiket salah 404, payload channel publik tanpa nama/HP, otorisasi `/broadcasting/auth` untuk channel privat.

### 9.3 Target

Backend minimal 250 tes; tiap fitur ditutup dengan tesnya sebelum lanjut ke fitur berikutnya (pola Lapangku). Mobile minimal 15 tes. Ketiga workflow hijau sebelum rilis.

### 9.4 Uji beban ringan (opsional)

Skrip k6 lokal: 50 pengguna virtual mengambil nomor selama 1 menit pada satu layanan, lalu cek tidak ada nomor ganda dan p95 < 300 ms. Hasil dicatat di README jika dikerjakan.

---

## 10. Rencana Implementasi

Pekerjaan dipecah menjadi banyak commit kecil; satu commit dapat menggabungkan beberapa file yang satu tujuan.

### Fase 0 — Persiapan
- [ ] Repo `Dylan-Akmal/Antriku` (private), lisensi MIT, `docs/SRS.md`, `docs/ERD.md`
- [ ] Project Firebase "antriku", app Android `com.dylanakmal.antriku`, unduh `google-services.json` dan service account JSON (jangan di-commit)
- [ ] Pastikan emulator Pixel 8 memakai image Google Play

### Fase 1 — Fondasi backend
- [ ] Laravel 12 di `backend`, MySQL `antriku` dan `antriku_test`, zona waktu Asia/Jakarta, locale id, `lang/id`
- [ ] Sanctum, `/api/health`, respons error JSON di `bootstrap/app.php`
- [ ] `php artisan install:broadcasting --reverb`, konfigurasi `.env` Reverb, `Broadcast::routes` dengan `auth:sanctum`
- [ ] Perubahan tabel `users` dan migration 10 tabel domain (sesuai ERD), model, relasi, uji Tinker
- [ ] Autentikasi lengkap + tes, workflow `backend-tests.yml`

### Fase 2 — Pengelolaan pemilik
- [ ] CRUD tempat + jam buka + jeda/lanjut + tes
- [ ] CRUD layanan + tes
- [ ] CRUD loket + relasi layanan + tes
- [ ] Petugas (buat, tugaskan, cabut) + middleware penugasan + tes
- [ ] Katalog publik + detail tempat + tes

### Fase 3 — Inti antrean
- [ ] `OpeningHours`, `TicketIssuer` (kunci penghitung, kuota, tiket aktif, jeda) + tes concurrency
- [ ] Endpoint ambil nomor (app, tamu, walk-in), status tiket, batal + tes
- [ ] `TicketStateMachine`, `PriorityPicker`, `QueueCaller` + tes unit
- [ ] Endpoint loket (buka/jeda/tutup), panggil, panggil ulang, mulai, selesai, hangus, tandai prioritas + tes
- [ ] `EtaCalculator` + posisi + tes

### Fase 4 — Realtime
- [ ] Event `TicketCalled`, `QueueStatsUpdated`, `TicketUpdated`, `QueueBoardChanged`, `CounterUpdated`, `LocationStatusChanged`
- [ ] `routes/channels.php` + tes otorisasi channel + tes payload
- [ ] Uji manual dengan `reverb:start --debug`

### Fase 5 — Reservasi unit
- [ ] `ReservationGuard`, CRUD + status reservasi + tes
- [ ] Integrasi kunci unit ke pemanggilan, ETA, unit tersedia
- [ ] `reservations:sync`, `ReservationChanged` + tes

### Fase 6 — Push notification
- [ ] `FcmClient` (`google/auth`), `FcmChannel`, `device_tokens` endpoint + tes `Http::fake`
- [ ] `TicketCalledNotification`, `EvaluateNearTurnJob`, `tickets:notify-near` + tes
- [ ] Penghapusan token tidak valid + tes

### Fase 7 — Laporan, rating, tugas harian
- [ ] Rating + riwayat pelanggan/tamu + tes
- [ ] `ReportService` ringkasan & bulanan + tes
- [ ] `tickets:expire` + tes, jadwal di `routes/console.php`
- [ ] `DemoDataSeeder` (akun pemilik, petugas, pelanggan "Leeah"; Klinik Sehat dan Barbershop Rapi; riwayat 30 hari untuk laporan), README backend

### Fase 8 — Web Vue 3
- [ ] Scaffold Vite + Tailwind v4 + Pinia + Router + Axios, `echo.js` (Echo + Bearer auth), halaman masuk/daftar
- [ ] Pemilik: tempat, jam buka, layanan, loket, petugas, QR (unduh/cetak)
- [ ] Petugas: pilih tempat & loket, papan antrean realtime, tombol panggil/ulang/mulai/selesai/hangus, walk-in, prioritas
- [ ] Reservasi unit (tampilan per jam per loket)
- [ ] Publik: `/q/:slug` ambil nomor tamu, `/t/:token` status realtime dengan bunyi saat dipanggil
- [ ] Layar TV `/tv/:slug`: tampilan besar, antrean suara Web Speech, aktifkan suara, indikator reconnect + polling
- [ ] Laporan bulanan, ringkasan dashboard, workflow `web-build.yml`, `web/README.md`

### Fase 9 — Flutter
- [ ] Project `mobile` (`com.dylanakmal.antriku`), JDK sesuai catatan sebelumnya, `ApiClient`, `AuthState`, `guest_id`, mode tamu
- [ ] Katalog dan detail tempat (statistik realtime), scan QR (`mobile_scanner`)
- [ ] Ambil nomor, layar status tiket realtime (`RealtimeClient` membungkus `laravel_reverb`), batal
- [ ] Firebase: `firebase_core`, `firebase_messaging`, izin notifikasi, registrasi device, notifikasi latar depan, ketuk notifikasi membuka tiket
- [ ] Riwayat dan rating, tes widget & model, workflow `mobile-checks.yml` (Flutter dipatok 3.41.9), `mobile/README.md`

### Fase 10 — Penutup
- [ ] Screenshot (TV, papan petugas, reservasi, laporan, halaman tamu, layar status & notifikasi Flutter), GIF demo realtime opsional
- [ ] README utama dengan tiga lencana CI dan panduan menjalankan 4 proses
- [ ] Tag & rilis v1.0.0, repo publik, entri Proyek LinkedIn berbahasa Inggris

---

## 11. Di Luar Cakupan v1.0

- Janji temu yang dipilih pelanggan sendiri (reservasi hanya dibuat staf)
- Web Push untuk halaman tamu dan notifikasi SMS/WhatsApp
- Verifikasi OTP nomor HP
- Pembayaran
- Multi zona waktu
- Transfer tiket antar layanan
- Deploy ke server publik dan APK rilis (dicatat sebagai ide lanjutan)
- Aplikasi Flutter untuk petugas

## 12. Pertanyaan Terbuka

- [ ] Label tampilan suara: apakah huruf prefix dibaca "A" atau ejaan "a"? (diputuskan saat menguji suara id-ID di Chrome)
- [ ] Batas waktu tiket `called` tanpa aksi petugas: saat ini tidak ada auto-hangus; ditinjau setelah uji coba
