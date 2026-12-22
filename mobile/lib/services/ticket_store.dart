import 'package:shared_preferences/shared_preferences.dart';

/// Token tiket yang pernah diambil di perangkat ini (terbaru di depan),
/// supaya tamu bisa membuka tiketnya lagi.
class TicketStore {
  static const String _key = 'antriku_ticket_tokens';
  static const int _limit = 30;

  static Future<List<String>> tokens() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getStringList(_key) ?? const [];
  }

  static Future<void> add(String token) async {
    if (token.isEmpty) return;

    final prefs = await SharedPreferences.getInstance();
    final list = [token, ...(prefs.getStringList(_key) ?? const <String>[]).where((t) => t != token)];
    await prefs.setStringList(_key, list.take(_limit).toList());
  }

  static Future<void> remove(String token) async {
    final prefs = await SharedPreferences.getInstance();
    final list = (prefs.getStringList(_key) ?? const <String>[]).where((t) => t != token).toList();
    await prefs.setStringList(_key, list);
  }
}