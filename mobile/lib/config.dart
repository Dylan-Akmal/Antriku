/// Alamat API backend.
///
/// Bawaan untuk emulator Android: 10.0.2.2 adalah "localhost" milik laptop.
/// Untuk HP fisik jalankan dengan:
/// flutter run --dart-define=API_URL=http://IP-LAPTOP:8000/api
const String apiBaseUrl = String.fromEnvironment(
  'API_URL',
  defaultValue: 'http://10.0.2.2:8000/api',
);