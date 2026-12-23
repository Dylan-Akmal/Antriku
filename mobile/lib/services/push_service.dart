import 'dart:async';

import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/material.dart';

import '../api/api_client.dart';
import '../app_keys.dart';
import '../screens/ticket_screen.dart';
import 'auth_state.dart';
import 'guest_store.dart';

/// Mendaftarkan perangkat ke backend dan menangani notifikasi FCM.
class PushService {
  PushService._();

  static String? _token;
  static bool _started = false;
  static final StreamController<String> _ticketUpdates = StreamController<String>.broadcast();

  /// public_token tiket yang baru saja mendapat push saat aplikasi terbuka.
  static Stream<String> get ticketUpdates => _ticketUpdates.stream;

  static Future<void> start() async {
    if (_started) return;
    _started = true;

    try {
      final messaging = FirebaseMessaging.instance;

      final settings = await messaging.requestPermission();
      if (settings.authorizationStatus == AuthorizationStatus.denied) {
        debugPrint('Push: izin notifikasi ditolak.');
        return;
      }

      // ignore: deprecated_member_use
      _token = await messaging.getToken();
      await register();

      // ignore: deprecated_member_use
      messaging.onTokenRefresh.listen((token) {
        _token = token;
        register();
      });

      // Masuk atau keluar akun: daftarkan ulang supaya token ikut pemilik baru.
      auth.addListener(register);

      FirebaseMessaging.onMessage.listen(_onForeground);
      FirebaseMessaging.onMessageOpenedApp.listen(_openTicket);

      final initial = await messaging.getInitialMessage();
      if (initial != null) {
        _openTicket(initial);
      }
    } catch (e) {
      debugPrint('Push tidak aktif: $e');
    }
  }

  /// Kirim token ke backend. X-Guest-Id selalu ikut supaya tiket tamu
  /// di HP ini tetap dikabari; bila sedang masuk, token juga ditautkan ke akun.
  static Future<void> register() async {
    final token = _token;
    if (token == null) return;

    try {
      await api.post(
        '/devices',
        body: {'token': token, 'platform': 'android'},
        headers: {'X-Guest-Id': await GuestStore.id()},
      );
      debugPrint('Push: perangkat terdaftar.');
    } on ApiException catch (e) {
      debugPrint('Push: gagal mendaftarkan perangkat: ${e.message}');
    }
  }

  /// Saat aplikasi terbuka, Android tidak menampilkan notifikasi sendiri,
  /// jadi tampilkan pesan di bawah layar dan segarkan layar tiket.
  static void _onForeground(RemoteMessage message) {
    final token = message.data['public_token'];
    final hasToken = token is String && token.isNotEmpty;

    if (hasToken) {
      _ticketUpdates.add(token);
    }

    final notification = message.notification;
    if (notification == null) return;

    messengerKey.currentState
      ?..hideCurrentSnackBar()
      ..showSnackBar(
        SnackBar(
          content: Text('${notification.title ?? ''}\n${notification.body ?? ''}'.trim()),
          duration: const Duration(seconds: 6),
          action: hasToken
              ? SnackBarAction(label: 'Lihat', onPressed: () => _push(token))
              : null,
        ),
      );
  }

  static void _openTicket(RemoteMessage message) {
    final token = message.data['public_token'];
    if (token is String && token.isNotEmpty) {
      _push(token);
    }
  }

  static void _push(String token) {
    navigatorKey.currentState?.push(
      MaterialPageRoute<void>(builder: (_) => TicketScreen(token: token)),
    );
  }
}