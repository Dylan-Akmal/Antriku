import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../api/api_client.dart';
import '../models/ticket.dart';
import '../services/push_service.dart';
import '../theme.dart';
import '../utils/format.dart';
import '../widgets/error_view.dart';
import '../widgets/ticket_status_chip.dart';
import 'location_screen.dart';

class TicketScreen extends StatefulWidget {
  const TicketScreen({super.key, required this.token});

  final String token;

  @override
  State<TicketScreen> createState() => _TicketScreenState();
}

class _TicketScreenState extends State<TicketScreen> with WidgetsBindingObserver {
  static const Duration _pollEvery = Duration(seconds: 8);

  final TextEditingController _comment = TextEditingController();

  Ticket? _ticket;
  QueueInfo _queue = const QueueInfo();
  bool _loading = true;
  String? _error;
  DateTime? _updatedAt;
  Timer? _poll;
  StreamSubscription<String>? _pushSub;

  bool _cancelling = false;
  int _rating = 0;
  bool _ratingSending = false;
  String? _ratingError;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _load();
    _startPolling();
    _pushSub = PushService.ticketUpdates.listen((token) {
      if (token == widget.token) {
        _load(silent: true);
      }
    });
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _poll?.cancel();
    _pushSub?.cancel();
    _comment.dispose();
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      _load(silent: true);
      _startPolling();
    } else if (state == AppLifecycleState.paused) {
      _poll?.cancel();
    }
  }

  void _startPolling() {
    _poll?.cancel();
    _poll = Timer.periodic(_pollEvery, (_) {
      if (_ticket == null || _ticket!.isActive) {
        _load(silent: true);
      }
    });
  }

  Future<void> _load({bool silent = false}) async {
    if (!silent) {
      setState(() {
        _loading = _ticket == null;
        _error = null;
      });
    }

    try {
      final body = await api.get('/tickets/${widget.token}');
      final ticket = Ticket.fromJson(body['data'] as Map<String, dynamic>);
      final queue = QueueInfo.fromJson(body['queue'] as Map<String, dynamic>?);

      if (!mounted) return;
      _alertIfCalled(_ticket, ticket);
      setState(() {
        _ticket = ticket;
        _queue = queue;
        _updatedAt = DateTime.now();
        _error = null;
      });

      if (!ticket.isActive) {
        _poll?.cancel();
      }
    } on ApiException catch (e) {
      if (!mounted || (silent && _ticket != null)) return;
      setState(() => _error = e.statusCode == 404 ? 'Tiket tidak ditemukan.' : e.message);
    } finally {
      if (mounted) {
        setState(() => _loading = false);
      }
    }
  }

  /// Getar dan beri tahu saat baru dipanggil atau dipanggil ulang.
  void _alertIfCalled(Ticket? previous, Ticket next) {
    if (previous == null || next.status != 'called') return;

    if (previous.status != 'called' || next.callCount > previous.callCount) {
      HapticFeedback.vibrate();
      _snack('Nomor ${next.code} dipanggil! Silakan ke ${next.counterLabel}.');
    }
  }

  void _snack(String message) {
    ScaffoldMessenger.of(context)
      ..hideCurrentSnackBar()
      ..showSnackBar(SnackBar(content: Text(message)));
  }

  Future<void> _cancel() async {
    final ticket = _ticket;
    if (ticket == null) return;

    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('Batalkan antrean?'),
        content: Text('Nomor ${ticket.code} akan dibatalkan dan tidak bisa dipakai lagi.'),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: const Text('Tidak'),
          ),
          FilledButton(
            onPressed: () => Navigator.of(dialogContext).pop(true),
            child: const Text('Ya, batalkan'),
          ),
        ],
      ),
    );

    if (confirmed != true || !mounted) return;

    setState(() => _cancelling = true);
    try {
      final body = await api.post('/tickets/${widget.token}/cancel');
      if (!mounted) return;
      setState(() => _ticket = Ticket.fromJson(body['data'] as Map<String, dynamic>));
      _poll?.cancel();
      _snack('Antrean dibatalkan.');
    } on ApiException catch (e) {
      if (mounted) _snack(e.message);
    } finally {
      if (mounted) {
        setState(() => _cancelling = false);
      }
    }
  }

  Future<void> _sendRating() async {
    if (_rating == 0) {
      setState(() => _ratingError = 'Pilih nilai 1 sampai 5 bintang.');
      return;
    }

    setState(() {
      _ratingSending = true;
      _ratingError = null;
    });

    try {
      final comment = _comment.text.trim();
      final body = await api.post('/tickets/${widget.token}/rating', body: {
        'rating': _rating,
        if (comment.isNotEmpty) 'comment': comment,
      });
      if (!mounted) return;
      setState(() => _ticket = Ticket.fromJson(body['data'] as Map<String, dynamic>));
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() => _ratingError = e.errors['rating'] ?? e.errors['comment'] ?? e.message);
    } finally {
      if (mounted) {
        setState(() => _ratingSending = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Tiket antrean'),
        actions: [
          IconButton(
            tooltip: 'Muat ulang',
            icon: const Icon(Icons.refresh),
            onPressed: () => _load(silent: true),
          ),
        ],
      ),
      body: _buildBody(context),
    );
  }

  Widget _buildBody(BuildContext context) {
    if (_loading) {
      return const Center(child: CircularProgressIndicator());
    }

    final ticket = _ticket;
    if (ticket == null) {
      return ErrorView(message: _error ?? 'Tiket gagal dimuat.', onRetry: _load);
    }

    final textTheme = Theme.of(context).textTheme;

    return RefreshIndicator(
      onRefresh: () => _load(silent: true),
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(16),
        children: [
          Card(
            child: Padding(
              padding: const EdgeInsets.all(24),
              child: Column(
                children: [
                  Text(
                    ticket.locationName,
                    textAlign: TextAlign.center,
                    style: textTheme.titleSmall?.copyWith(
                      color: brandColor,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                  Text(ticket.serviceName, style: TextStyle(color: Colors.grey.shade600)),
                  const SizedBox(height: 20),
                  Text(
                    'NOMOR ANTREAN',
                    style: textTheme.labelSmall?.copyWith(
                      color: Colors.grey.shade500,
                      letterSpacing: 2,
                    ),
                  ),
                  Text(
                    ticket.code,
                    style: textTheme.displayMedium?.copyWith(
                      fontWeight: FontWeight.w800,
                      color: brandColor,
                    ),
                  ),
                  const SizedBox(height: 8),
                  TicketStatusChip(ticket: ticket, large: true),
                  const SizedBox(height: 20),
                  _statusSection(ticket),
                ],
              ),
            ),
          ),
          if (ticket.canRate) ...[
            const SizedBox(height: 12),
            _ratingCard(textTheme),
          ] else if (ticket.ratedAt != null) ...[
            const SizedBox(height: 12),
            _ratedCard(ticket),
          ],
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: Text(
                  _updatedAt == null ? '' : 'Diperbarui ${clockWithSeconds(_updatedAt!)}',
                  style: textTheme.bodySmall?.copyWith(color: Colors.grey.shade500),
                ),
              ),
              if (ticket.canCancel)
                TextButton(
                  onPressed: _cancelling ? null : _cancel,
                  style: TextButton.styleFrom(foregroundColor: Colors.red.shade700),
                  child: Text(_cancelling ? 'Membatalkan...' : 'Batalkan'),
                ),
            ],
          ),
          if (ticket.isActive)
            Text(
              'Halaman ini diperbarui otomatis. Tiket ini juga tersimpan di menu Tiket saya.',
              style: textTheme.bodySmall?.copyWith(color: Colors.grey.shade500),
            ),
        ],
      ),
    );
  }

  Widget _statusSection(Ticket ticket) {
    switch (ticket.status) {
      case 'called':
        return _Box(
          color: Colors.amber.shade50,
          border: Colors.amber.shade300,
          children: [
            Text(
              'Nomor kamu dipanggil!',
              style: TextStyle(
                fontSize: 18,
                fontWeight: FontWeight.w800,
                color: Colors.amber.shade900,
              ),
            ),
            const SizedBox(height: 4),
            Text(
              'Silakan menuju ${ticket.counterLabel}.',
              style: TextStyle(color: Colors.amber.shade900),
            ),
            if (ticket.callCount > 1)
              Text(
                'Panggilan ke-${ticket.callCount}',
                style: TextStyle(fontSize: 12, color: Colors.amber.shade800),
              ),
          ],
        );
      case 'serving':
        return _Box(
          color: Colors.green.shade50,
          children: [
            Text(
              'Kamu sedang dilayani di ${ticket.counterLabel}.',
              textAlign: TextAlign.center,
              style: TextStyle(color: Colors.green.shade800),
            ),
          ],
        );
      case 'waiting':
        return _waitingSection(ticket);
      case 'done':
        return const Text(
          'Terima kasih sudah datang. Semoga layanannya menyenangkan.',
          textAlign: TextAlign.center,
        );
      default:
        final message = switch (ticket.status) {
          'cancelled' => 'Tiket ini sudah dibatalkan.',
          'no_show' => 'Nomor ini sudah dipanggil tetapi pemegangnya tidak hadir.',
          _ => 'Tiket ini sudah kedaluwarsa.',
        };
        return Column(
          children: [
            Text(message, textAlign: TextAlign.center),
            const SizedBox(height: 12),
            FilledButton(
              onPressed: () => Navigator.of(context).push(
                MaterialPageRoute<void>(builder: (_) => LocationScreen(slug: ticket.locationSlug)),
              ),
              child: const Text('Ambil nomor baru'),
            ),
          ],
        );
    }
  }

  Widget _waitingSection(Ticket ticket) {
    final eta = _queue.estimatedCallAt;

    return Column(
      children: [
        Row(
          children: [
            Expanded(
              child: _Stat(
                value: '${_queue.peopleAhead ?? '-'}',
                label: 'orang di depanmu',
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: _Stat(
                value: '± ${_queue.etaMinutes ?? '-'}',
                label: eta == null ? 'menit lagi' : 'menit lagi (sekitar ${clock(eta)})',
              ),
            ),
          ],
        ),
        if (_queue.openCounters == 0) ...[
          const SizedBox(height: 12),
          _Box(
            color: Colors.amber.shade50,
            children: [
              Text(
                'Belum ada ${ticket.unitLabel.toLowerCase()} yang buka, jadi perkiraan waktu bisa berubah.',
                style: TextStyle(fontSize: 12, color: Colors.amber.shade900),
              ),
            ],
          ),
        ],
        if (_queue.nowServing.isNotEmpty) ...[
          const SizedBox(height: 12),
          _Box(
            color: pageBackground,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                'SEDANG DIPANGGIL',
                style: TextStyle(fontSize: 11, letterSpacing: 1, color: Colors.grey.shade500),
              ),
              for (final item in _queue.nowServing)
                Padding(
                  padding: const EdgeInsets.only(top: 4),
                  child: Text.rich(
                    TextSpan(
                      children: [
                        TextSpan(
                          text: item.code,
                          style: const TextStyle(fontWeight: FontWeight.w700),
                        ),
                        TextSpan(text: ' di ${item.counter ?? '-'}'),
                      ],
                    ),
                  ),
                ),
            ],
          ),
        ],
      ],
    );
  }

  Widget _ratingCard(TextTheme textTheme) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Bagaimana layanannya?',
              style: textTheme.titleSmall?.copyWith(fontWeight: FontWeight.w700),
            ),
            const SizedBox(height: 8),
            Row(
              children: [
                for (var star = 1; star <= 5; star++)
                  IconButton(
                    tooltip: '$star bintang',
                    iconSize: 36,
                    onPressed: () => setState(() => _rating = star),
                    icon: Icon(
                      star <= _rating ? Icons.star_rounded : Icons.star_outline_rounded,
                      color: star <= _rating ? Colors.amber : Colors.grey.shade400,
                    ),
                  ),
              ],
            ),
            TextField(
              controller: _comment,
              maxLength: 500,
              maxLines: 3,
              decoration: const InputDecoration(hintText: 'Komentar (opsional)'),
            ),
            if (_ratingError != null)
              Padding(
                padding: const EdgeInsets.only(bottom: 8),
                child: Text(_ratingError!, style: TextStyle(color: Colors.red.shade700)),
              ),
            FilledButton(
              onPressed: _ratingSending ? null : _sendRating,
              style: FilledButton.styleFrom(minimumSize: const Size.fromHeight(44)),
              child: Text(_ratingSending ? 'Mengirim...' : 'Kirim nilai'),
            ),
          ],
        ),
      ),
    );
  }

  Widget _ratedCard(Ticket ticket) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                for (var star = 1; star <= 5; star++)
                  Icon(
                    Icons.star_rounded,
                    size: 32,
                    color: star <= (ticket.rating ?? 0) ? Colors.amber : Colors.grey.shade300,
                  ),
              ],
            ),
            const SizedBox(height: 4),
            Text(
              'Terima kasih atas penilaianmu.',
              style: TextStyle(color: Colors.grey.shade600),
            ),
            if (ticket.ratingComment != null && ticket.ratingComment!.isNotEmpty)
              Padding(
                padding: const EdgeInsets.only(top: 8),
                child: Text(
                  '"${ticket.ratingComment}"',
                  textAlign: TextAlign.center,
                  style: const TextStyle(fontStyle: FontStyle.italic),
                ),
              ),
          ],
        ),
      ),
    );
  }
}

class _Stat extends StatelessWidget {
  const _Stat({required this.value, required this.label});

  final String value;
  final String label;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(color: pageBackground, borderRadius: BorderRadius.circular(12)),
      child: Column(
        children: [
          Text(value, style: const TextStyle(fontSize: 28, fontWeight: FontWeight.w800)),
          Text(
            label,
            textAlign: TextAlign.center,
            style: TextStyle(fontSize: 12, color: Colors.grey.shade600),
          ),
        ],
      ),
    );
  }
}

class _Box extends StatelessWidget {
  const _Box({
    required this.color,
    required this.children,
    this.border,
    this.crossAxisAlignment = CrossAxisAlignment.center,
  });

  final Color color;
  final Color? border;
  final List<Widget> children;
  final CrossAxisAlignment crossAxisAlignment;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: color,
        borderRadius: BorderRadius.circular(12),
        border: border == null ? null : Border.all(color: border!, width: 2),
      ),
      child: Column(crossAxisAlignment: crossAxisAlignment, children: children),
    );
  }
}