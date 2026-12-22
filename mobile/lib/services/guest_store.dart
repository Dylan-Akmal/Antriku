import 'package:shared_preferences/shared_preferences.dart';
import 'package:uuid/uuid.dart';

/// Identitas tamu di perangkat ini. Dikirim sebagai header X-Guest-Id
/// saat mengambil nomor dan saat mendaftarkan token push.
class GuestStore {
  static const String _idKey = 'antriku_guest_id';
  static const String _nameKey = 'antriku_guest_name';

  static Future<String> id() async {
    final prefs = await SharedPreferences.getInstance();
    var id = prefs.getString(_idKey);

    if (id == null || id.isEmpty) {
      id = const Uuid().v4();
      await prefs.setString(_idKey, id);
    }

    return id;
  }

  static Future<String> savedName() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getString(_nameKey) ?? '';
  }

  static Future<void> rememberName(String name) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_nameKey, name.trim());
  }
}