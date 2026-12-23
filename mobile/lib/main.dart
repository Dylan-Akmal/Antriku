import 'package:firebase_core/firebase_core.dart';
import 'package:flutter/material.dart';

import 'app_keys.dart';
import 'screens/home_shell.dart';
import 'services/auth_state.dart';
import 'services/push_service.dart';
import 'theme.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();

  var firebaseReady = false;
  try {
    await Firebase.initializeApp();
    firebaseReady = true;
  } catch (e) {
    debugPrint('Firebase tidak aktif: $e');
  }

  await auth.restore();
  runApp(const AntrikuApp());

  if (firebaseReady) {
    PushService.start();
  }
}

class AntrikuApp extends StatelessWidget {
  const AntrikuApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'Antriku',
      debugShowCheckedModeBanner: false,
      navigatorKey: navigatorKey,
      scaffoldMessengerKey: messengerKey,
      theme: buildTheme(),
      home: const HomeShell(),
    );
  }
}