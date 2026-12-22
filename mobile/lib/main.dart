import 'package:flutter/material.dart';

import 'screens/home_shell.dart';
import 'services/auth_state.dart';
import 'theme.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await auth.restore();
  runApp(const AntrikuApp());
}

class AntrikuApp extends StatelessWidget {
  const AntrikuApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'Antriku',
      debugShowCheckedModeBanner: false,
      theme: buildTheme(),
      home: const HomeShell(),
    );
  }
}