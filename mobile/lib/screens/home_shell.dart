import 'package:flutter/material.dart';

import '../services/auth_state.dart';
import 'account_screen.dart';
import 'home_screen.dart';
import 'my_tickets_screen.dart';

class HomeShell extends StatefulWidget {
  const HomeShell({super.key});

  @override
  State<HomeShell> createState() => _HomeShellState();
}

class _HomeShellState extends State<HomeShell> {
  int _index = 0;

  /// Dinaikkan setiap tab Tiket dibuka atau status masuk berubah,
  /// supaya daftar tiket dimuat ulang.
  int _ticketsRefresh = 0;

  @override
  void initState() {
    super.initState();
    auth.addListener(_onAuthChanged);
  }

  @override
  void dispose() {
    auth.removeListener(_onAuthChanged);
    super.dispose();
  }

  void _onAuthChanged() {
    setState(() => _ticketsRefresh++);
  }

  void _select(int index) {
    setState(() {
      if (index == 1) _ticketsRefresh++;
      _index = index;
    });
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: IndexedStack(
        index: _index,
        children: [
          const HomeScreen(),
          MyTicketsScreen(refreshToken: _ticketsRefresh),
          const AccountScreen(),
        ],
      ),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _index,
        onDestinationSelected: _select,
        destinations: const [
          NavigationDestination(icon: Icon(Icons.search), label: 'Cari'),
          NavigationDestination(
            icon: Icon(Icons.confirmation_number_outlined),
            selectedIcon: Icon(Icons.confirmation_number),
            label: 'Tiket',
          ),
          NavigationDestination(
            icon: Icon(Icons.person_outline),
            selectedIcon: Icon(Icons.person),
            label: 'Akun',
          ),
        ],
      ),
    );
  }
}