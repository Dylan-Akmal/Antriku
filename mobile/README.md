# Antriku Mobile

Aplikasi Android untuk pelanggan Antriku, dibuat dengan Flutter. Pelanggan bisa mencari tempat, mengambil nomor antrean sebagai tamu atau dengan akun, memantau posisi dan perkiraan waktu tunggu, scan QR di tempat, dan menerima push notification saat nomornya dipanggil.

Petugas dan pemilik memakai versi web. Kalau akun petugas atau pemilik mencoba masuk di aplikasi ini, permintaannya ditolak.

<p>
  <img src="../docs/screenshots/mobile-home.png" width="180">
  <img src="../docs/screenshots/mobile-location.png" width="180">
  <img src="../docs/screenshots/mobile-ticket.png" width="180">
  <img src="../docs/screenshots/mobile-notification.png" width="180">
</p>

## Fitur

- Katalog tempat dengan pencarian dan halaman berikutnya.
- Detail tempat: status buka atau tutup, jam buka, dan daftar layanan.
- Ambil nomor sebagai tamu (cukup nama) atau sebagai pelanggan yang login.
- Status tiket diperbarui setiap 8 detik dan langsung saat push masuk, termasuk getar dan pesan saat nomor dipanggil.
- Batalkan tiket dan beri nilai setelah selesai dilayani.
- Tab **Tiket** menggabungkan riwayat akun dengan tiket tamu yang tersimpan di HP.
- Scan QR tempat atau tiket, termasuk input kode manual.
- Push notification lewat Firebase Cloud Messaging. Ketuk notifikasi untuk membuka tiketnya.

## Prasyarat

- Flutter 3.41 (stable) dan Android SDK.
- JDK 17 atau 21 untuk Gradle.
- Backend Antriku berjalan. Lihat [README utama](../README.md).

## Menyiapkan Firebase

Aplikasi memakai plugin Google Services, jadi build Android **gagal** tanpa `google-services.json`. File ini tidak ikut di repo.

1. Di Firebase Console, buat project (atau pakai project yang sama dengan backend).
2. Tambahkan aplikasi Android dengan package name `com.dylanakmal.antriku`.
3. Unduh `google-services.json`, lalu simpan di `mobile/android/app/google-services.json`. File ini sudah masuk `.gitignore`.

Untuk menerima notifikasi sungguhan, backend juga harus memakai `PUSH_DRIVER=fcm` dengan project Firebase yang sama.

## Menjalankan

```bash
cd mobile
flutter pub get
```

**Emulator Android.** Alamat API bawaan adalah `http://10.0.2.2:8000/api`, yaitu `localhost` laptop dilihat dari emulator:

```bash
flutter run
```

**HP Android lewat Wi-Fi yang sama.** Jalankan backend agar bisa diakses dari jaringan, lalu arahkan aplikasi ke IP laptop:

```bash
# di folder backend
php artisan serve --host=0.0.0.0

# di folder mobile, ganti dengan IP laptop kamu
flutter run --dart-define=API_URL=http://192.168.1.10:8000/api
```

Saat pertama dibuka, izinkan notifikasi supaya perangkat terdaftar untuk push.

## Struktur Kode

```
lib/
|-- api/          ApiClient (HTTP, token, pesan error berbahasa Indonesia)
|-- models/       Location, Ticket, AppUser
|-- screens/      HomeShell (tab Cari, Tiket, Akun), detail tempat, ambil nomor, tiket, scan QR
|-- services/     AuthState, GuestStore, TicketStore, PushService
|-- utils/        format jam, label kategori, parser tautan QR
|-- widgets/      kartu tempat, chip status, tampilan error
|-- app_keys.dart navigator dan messenger global untuk notifikasi
|-- config.dart   alamat API dari --dart-define
|-- theme.dart
`-- main.dart
```

## Tes

```bash
flutter analyze
flutter test
```

Ada 22 tes untuk model, ApiClient (memakai MockClient), penyimpanan tiket, AuthState, dan parser QR. Workflow **Mobile Checks** di GitHub Actions menjalankan keduanya setiap ada perubahan di folder `mobile`. Build APK tidak dijalankan di CI karena `google-services.json` sengaja tidak disimpan di repo.