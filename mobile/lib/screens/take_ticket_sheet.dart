import 'package:flutter/material.dart';

import '../api/api_client.dart';
import '../models/location.dart';
import '../models/ticket.dart';
import '../services/guest_store.dart';
import '../services/auth_state.dart';
import '../services/ticket_store.dart';
import '../theme.dart';

/// Lembar bawah untuk mengambil nomor. Menutup diri dengan public_token tiket.
class TakeTicketSheet extends StatefulWidget {
  const TakeTicketSheet({super.key, required this.location});

  final Location location;

  @override
  State<TakeTicketSheet> createState() => _TakeTicketSheetState();
}

class _TakeTicketSheetState extends State<TakeTicketSheet> {
  final TextEditingController _name = TextEditingController();
  final TextEditingController _phone = TextEditingController();

  int? _serviceId;
  bool _sending = false;
  Map<String, String> _errors = const {};
  String? _message;
  Map<String, dynamic>? _activeTicket;

  bool get _isGuest => api.token == null;

  @override
  void initState() {
    super.initState();
    final services = widget.location.services;
    _serviceId = services.isEmpty ? null : services.first.id;

    GuestStore.savedName().then((name) {
      if (mounted && _name.text.isEmpty) {
        _name.text = name;
      }
    });
  }

  @override
  void dispose() {
    _name.dispose();
    _phone.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    setState(() {
      _sending = true;
      _errors = const {};
      _message = null;
      _activeTicket = null;
    });

    try {
      final headers = <String, String>{};
      final body = <String, dynamic>{'service_id': _serviceId, 'source': 'app'};

      if (_isGuest) {
        headers['X-Guest-Id'] = await GuestStore.id();
        body['guest_name'] = _name.text.trim();
        final phone = _phone.text.trim();
        if (phone.isNotEmpty) {
          body['guest_phone'] = phone;
        }
      }

      final response = await api.post(
        '/locations/${widget.location.slug}/tickets',
        body: body,
        headers: headers,
      );
      final ticket = Ticket.fromJson(response['data'] as Map<String, dynamic>);

      await TicketStore.add(ticket.publicToken);
      if (_isGuest) {
        await GuestStore.rememberName(_name.text);
      }

      if (!mounted) return;
      Navigator.of(context).pop(ticket.publicToken);
    } on ApiException catch (e) {
      final active = _extractTicket(e.body);
      if (active != null) {
        await TicketStore.add('${active['public_token']}');
      }

      if (!mounted) return;
      setState(() {
        _errors = e.errors;
        _message = e.errors.isEmpty ? e.message : e.errors['guest_id'];
        _activeTicket = active;
      });
    } finally {
      if (mounted) {
        setState(() => _sending = false);
      }
    }
  }

  /// Saat 409 (sudah punya nomor aktif), server menyertakan tiket yang aktif.
  static Map<String, dynamic>? _extractTicket(Map<String, dynamic> body) {
    final direct = body['ticket'];
    if (direct is Map<String, dynamic>) return direct;

    final data = body['data'];
    if (data is Map<String, dynamic> && data['ticket'] is Map<String, dynamic>) {
      return data['ticket'] as Map<String, dynamic>;
    }

    return null;
  }

  @override
  Widget build(BuildContext context) {
    final textTheme = Theme.of(context).textTheme;
    final keyboard = MediaQuery.of(context).viewInsets.bottom;

    return Padding(
      padding: EdgeInsets.fromLTRB(16, 0, 16, 16 + keyboard),
      child: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(
              'Ambil nomor antrean',
              style: textTheme.titleLarge?.copyWith(fontWeight: FontWeight.w800),
            ),
            Text(widget.location.name, style: TextStyle(color: Colors.grey.shade600)),
            const SizedBox(height: 16),
            if (_message != null) ...[
              Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: Colors.red.shade50,
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(_message!, style: TextStyle(color: Colors.red.shade700)),
                    if (_activeTicket != null)
                      TextButton(
                        style: TextButton.styleFrom(padding: EdgeInsets.zero),
                        onPressed: () => Navigator.of(context).pop('${_activeTicket!['public_token']}'),
                        child: Text('Lihat tiket ${_activeTicket!['code']}'),
                      ),
                  ],
                ),
              ),
              const SizedBox(height: 16),
            ],
            Text('Pilih layanan', style: textTheme.labelLarge),
            const SizedBox(height: 8),
            for (final service in widget.location.services)
              _ServiceOption(
                service: service,
                selected: service.id == _serviceId,
                onTap: () => setState(() => _serviceId = service.id),
              ),
            if (_errors['service_id'] != null)
              Text(_errors['service_id']!, style: TextStyle(color: Colors.red.shade700, fontSize: 12)),
            const SizedBox(height: 12),
            if (_isGuest) ...[
              Text(
                'Kamu mengambil nomor sebagai tamu, tanpa perlu akun. Cukup isi nama.',
                style: textTheme.bodySmall?.copyWith(color: Colors.grey.shade600),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: _name,
                textCapitalization: TextCapitalization.words,
                decoration: InputDecoration(
                  labelText: 'Nama kamu',
                  errorText: _errors['guest_name'],
                ),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: _phone,
                keyboardType: TextInputType.phone,
                decoration: InputDecoration(
                  labelText: 'Nomor HP (opsional)',
                  hintText: '08xxxxxxxxxx',
                  errorText: _errors['guest_phone'],
                ),
              ),
              const SizedBox(height: 16),
            ] else ...[
              Text(
                'Nomor akan diambil atas nama ${auth.user?.name ?? 'akunmu'}.',
                style: textTheme.bodySmall?.copyWith(color: Colors.grey.shade600),
              ),
              const SizedBox(height: 16),
            ],
            FilledButton(
              onPressed: _sending || _serviceId == null ? null : _submit,
              style: FilledButton.styleFrom(minimumSize: const Size.fromHeight(48)),
              child: Text(_sending ? 'Mengambil nomor...' : 'Ambil nomor'),
            ),
          ],
        ),
      ),
    );
  }
}

class _ServiceOption extends StatelessWidget {
  const _ServiceOption({required this.service, required this.selected, required this.onTap});

  final ServiceItem service;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(12),
        child: Container(
          padding: const EdgeInsets.all(12),
          decoration: BoxDecoration(
            color: selected ? brandColor.withValues(alpha: 0.06) : Colors.white,
            borderRadius: BorderRadius.circular(12),
            border: Border.all(color: selected ? brandColor : borderColor, width: selected ? 2 : 1),
          ),
          child: Row(
            children: [
              Container(
                width: 32,
                height: 32,
                alignment: Alignment.center,
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(8),
                  border: Border.all(color: borderColor),
                ),
                child: Text(
                  service.prefix,
                  style: const TextStyle(fontWeight: FontWeight.w800, color: brandColor),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Text(service.name, style: const TextStyle(fontWeight: FontWeight.w600)),
              ),
              if (selected) const Icon(Icons.check_circle, color: brandColor),
            ],
          ),
        ),
      ),
    );
  }
}