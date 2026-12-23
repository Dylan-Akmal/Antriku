import 'package:flutter/material.dart';

/// Kunci global supaya layanan di luar widget (mis. push) bisa
/// membuka halaman dan menampilkan pesan.
final GlobalKey<NavigatorState> navigatorKey = GlobalKey<NavigatorState>();
final GlobalKey<ScaffoldMessengerState> messengerKey = GlobalKey<ScaffoldMessengerState>();