import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../api/api_client.dart';
import '../models/app_user.dart';

/// Status masuk pelanggan. Aplikasi ini khusus pelanggan:
/// akun pemilik dan petugas ditolak.
class AuthState extends ChangeNotifier {
  AuthState({ApiClient? client}) : _api = client ?? api;

  static const String _tokenKey = 'antriku_token';
  static const String _deviceName = 'Antriku Android';

  final ApiClient _api;
  AppUser? _user;

  AppUser? get user => _user;

  bool get isLoggedIn => _user != null;

  /// Dipanggil sekali saat aplikasi dibuka.
  Future<void> restore() async {
    final prefs = await SharedPreferences.getInstance();
    final token = prefs.getString(_tokenKey);
    if (token == null || token.isEmpty) return;

    _api.token = token;

    try {
      final body = await _api.get('/me');
      final user = AppUser.fromJson(body['user'] as Map<String, dynamic>);

      if (!user.isCustomer) {
        await _clear();
        return;
      }

      _user = user;
      notifyListeners();
    } on ApiException catch (e) {
      if (e.statusCode == 401) {
        await _clear();
      } else {
        // Server tidak terjangkau: pakai mode tamu dulu, token tetap disimpan
        // supaya dicoba lagi saat aplikasi dibuka berikutnya.
        _api.token = null;
      }
    }
  }

  Future<void> login(String email, String password) async {
    final body = await _api.post('/auth/login', body: {
      'email': email.trim(),
      'password': password,
      'device_name': _deviceName,
    });

    await _accept(body);
  }

  Future<void> register({
    required String name,
    required String email,
    required String phone,
    required String password,
    required String passwordConfirmation,
  }) async {
    final body = await _api.post('/auth/register', body: {
      'name': name.trim(),
      'email': email.trim(),
      'phone': phone.trim(),
      'role': 'customer',
      'password': password,
      'password_confirmation': passwordConfirmation,
      'device_name': _deviceName,
    });

    await _accept(body);
  }

  Future<void> logout() async {
    try {
      await _api.post('/auth/logout');
    } on ApiException catch (_) {
      // Abaikan: sesi tetap dihapus dari perangkat ini.
    }

    await _clear();
  }

  Future<void> _accept(Map<String, dynamic> body) async {
    final token = body['token'] as String? ?? '';
    final user = AppUser.fromJson(body['user'] as Map<String, dynamic>);

    if (!user.isCustomer) {
      // Cabut token yang baru dibuat supaya tidak tertinggal di server.
      _api.token = token;
      try {
        await _api.post('/auth/logout');
      } on ApiException catch (_) {
        // Abaikan: yang penting akun ini tidak dipakai di aplikasi.
      }
      _api.token = null;

      throw ApiException(
        'Aplikasi ini khusus pelanggan. Akun pemilik dan petugas memakai versi web.',
      );
    }

    _api.token = token;
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_tokenKey, token);

    _user = user;
    notifyListeners();
  }

  Future<void> _clear() async {
    _api.token = null;
    _user = null;

    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_tokenKey);

    notifyListeners();
  }
}

/// Satu status masuk untuk seluruh aplikasi.
final AuthState auth = AuthState();