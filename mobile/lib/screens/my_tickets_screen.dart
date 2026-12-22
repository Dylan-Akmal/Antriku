import 'package:flutter/material.dart';

import '../api/api_client.dart';
import '../models/ticket.dart';
import '../services/auth_state.dart';
import '../services/ticket_store.dart';
import '../theme.dart';
import '../widgets/error_view.dart';
import '../widgets/ticket_status_chip.dart';
import 'ticket_screen.dart';

/// Riwayat akun (bila masuk) digabung dengan tiket tamu di perangkat ini.
class MyTicketsScreen extends StatefulWidget {
  const MyTicketsScreen({super.key, this.refreshToken = 0});

  /// Berubah = muat ulang.
  final int refreshToken;

  @override
  State<MyTicketsScreen> createState() => _MyTicketsScreenState();
}

class _MyTicketsScreenState extends State<MyTicketsScreen> {
  List<Ticket> _tickets = const [];
  bool _loading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void didUpdateWidget(MyTicketsScreen oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.refreshToken != widget.refreshToken) {
      _load();
    }
  }

  Future<void> _load() async {
    setState(() {
      _loading = _tickets.isEmpty;
      _error = null;
    });

    String? firstError;
    final byToken = <String, Ticket>{};

    if (auth.isLoggedIn) {
      try {
        final body = await api.get('/me/tickets');
        for (final item in body['data'] as List? ?? const []) {
          final ticket = Ticket.fromJson(item as Map<String, dynamic>);
          byToken[ticket.publicToken] = ticket;
        }
      } on ApiException catch (e) {
        firstError = e.message;
      }
    }

    final tokens = (await TicketStore.tokens()).where((t) => !byToken.containsKey(t));

    final results = await Future.wait(tokens.map((token) async {
      try {
        final body = await api.get('/tickets/$token');
        return Ticket.fromJson(body['data'] as Map<String, dynamic>);
      } on ApiException catch (e) {
        if (e.statusCode == 404) {
          await TicketStore.remove(token);
        } else {
          firstError ??= e.message;
        }
        return null;
      }
    }));

    for (final ticket in results.whereType<Ticket>()) {
      byToken[ticket.publicToken] = ticket;
    }

    final tickets = byToken.values.toList()
      ..sort((a, b) {
        if (a.isActive != b.isActive) return a.isActive ? -1 : 1;
        final aTime = a.takenAt ?? DateTime(2000);
        final bTime = b.takenAt ?? DateTime(2000);
        return bTime.compareTo(aTime);
      });

    if (!mounted) return;
    setState(() {
      _tickets = tickets;
      _error = tickets.isEmpty ? firstError : null;
      _loading = false;
    });
  }

  Future<void> _open(Ticket ticket) async {
    await Navigator.of(context).push(
      MaterialPageRoute<void>(builder: (_) => TicketScreen(token: ticket.publicToken)),
    );
    if (mounted) _load();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Tiket saya')),
      body: _buildBody(),
    );
  }

  Widget _buildBody() {
    if (_loading) {
      return const Center(child: CircularProgressIndicator());
    }

    if (_error != null) {
      return ErrorView(message: _error!, onRetry: _load);
    }

    if (_tickets.isEmpty) {
      return RefreshIndicator(
        onRefresh: _load,
        child: ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          children: const [
            SizedBox(height: 120),
            Center(
              child: Text(
                'Belum ada tiket.\nAmbil nomor dari tab Cari.',
                textAlign: TextAlign.center,
              ),
            ),
          ],
        ),
      );
    }

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView.separated(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(16),
        itemCount: _tickets.length,
        separatorBuilder: (context, index) => const SizedBox(height: 10),
        itemBuilder: (context, index) {
          final ticket = _tickets[index];

          return Card(
            clipBehavior: Clip.antiAlias,
            child: ListTile(
              onTap: () => _open(ticket),
              contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
              leading: Container(
                width: 56,
                alignment: Alignment.center,
                padding: const EdgeInsets.symmetric(vertical: 8),
                decoration: BoxDecoration(
                  color: brandColor.withValues(alpha: 0.08),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Text(
                  ticket.code,
                  style: const TextStyle(fontWeight: FontWeight.w800, color: brandColor),
                ),
              ),
              title: Text(ticket.locationName, style: const TextStyle(fontWeight: FontWeight.w600)),
              subtitle: Text('${ticket.serviceName} · ${ticket.queueDate}'),
              trailing: TicketStatusChip(ticket: ticket),
            ),
          );
        },
      ),
    );
  }
}