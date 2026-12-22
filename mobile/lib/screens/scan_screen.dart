import 'package:flutter/material.dart';
import 'package:mobile_scanner/mobile_scanner.dart';

import '../utils/qr_link.dart';
import 'location_screen.dart';
import 'ticket_screen.dart';

class ScanScreen extends StatefulWidget {
  const ScanScreen({super.key});

  @override
  State<ScanScreen> createState() => _ScanScreenState();
}

class _ScanScreenState extends State<ScanScreen> {
  final MobileScannerController _controller = MobileScannerController(
    detectionSpeed: DetectionSpeed.noDuplicates,
    formats: const [BarcodeFormat.qrCode],
  );

  bool _handled = false;
  String? _hint;

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  void _onDetect(BarcodeCapture capture) {
    if (_handled) return;

    for (final barcode in capture.barcodes) {
      final raw = barcode.rawValue;
      if (raw == null) continue;

      final target = parseQr(raw);
      if (target != null) {
        _handled = true;
        _open(target);
        return;
      }
    }

    setState(() => _hint = 'QR ini bukan poster Antriku. Coba QR yang lain.');
  }

  Future<void> _open(QrTarget target) async {
    await _controller.stop();

    final Widget page = switch (target) {
      LocationTarget(:final slug) => LocationScreen(slug: slug),
      TicketTarget(:final token) => TicketScreen(token: token),
    };

    if (!mounted) return;
    await Navigator.of(context).pushReplacement(
      MaterialPageRoute<void>(builder: (_) => page),
    );
  }

  Future<void> _typeCode() async {
    final value = await showDialog<String>(
      context: context,
      builder: (_) => const _CodeDialog(),
    );

    if (value == null || !mounted) return;

    final target = parseQr(value, allowPlainSlug: true);
    if (target == null) {
      setState(() => _hint = 'Kode tidak dikenali. Contoh: barber-rapi-dayeuhkolot');
      return;
    }

    _handled = true;
    await _open(target);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.black,
      appBar: AppBar(
        title: const Text('Scan QR'),
        actions: [
          IconButton(
            tooltip: 'Senter',
            icon: const Icon(Icons.flashlight_on_outlined),
            onPressed: () => _controller.toggleTorch(),
          ),
        ],
      ),
      body: Stack(
        children: [
          MobileScanner(controller: _controller, onDetect: _onDetect),
          Center(
            child: Container(
              width: 250,
              height: 250,
              decoration: BoxDecoration(
                borderRadius: BorderRadius.circular(24),
                border: Border.all(color: Colors.white, width: 3),
              ),
            ),
          ),
          Align(
            alignment: Alignment.bottomCenter,
            child: SafeArea(
              child: Container(
                width: double.infinity,
                margin: const EdgeInsets.all(16),
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(16),
                ),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const Text(
                      'Arahkan kamera ke QR poster Antriku di tempat antrean.',
                      textAlign: TextAlign.center,
                    ),
                    if (_hint != null) ...[
                      const SizedBox(height: 8),
                      Text(
                        _hint!,
                        textAlign: TextAlign.center,
                        style: TextStyle(color: Colors.red.shade700),
                      ),
                    ],
                    const SizedBox(height: 8),
                    TextButton.icon(
                      onPressed: _typeCode,
                      icon: const Icon(Icons.keyboard_outlined),
                      label: const Text('Ketik kode tempat'),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

/// Dialog isian kode. Controller dimiliki dialog ini sendiri supaya
/// baru dibuang setelah dialog benar-benar hilang dari layar.
class _CodeDialog extends StatefulWidget {
  const _CodeDialog();

  @override
  State<_CodeDialog> createState() => _CodeDialogState();
}

class _CodeDialogState extends State<_CodeDialog> {
  final TextEditingController _input = TextEditingController();

  @override
  void dispose() {
    _input.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AlertDialog(
      title: const Text('Ketik kode tempat'),
      content: TextField(
        controller: _input,
        autofocus: true,
        autocorrect: false,
        decoration: const InputDecoration(
          hintText: 'mis. barber-rapi-dayeuhkolot',
          helperText: 'Bisa juga tempel tautan dari poster.',
        ),
        onSubmitted: (value) => Navigator.of(context).pop(value),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.of(context).pop(),
          child: const Text('Batal'),
        ),
        FilledButton(
          onPressed: () => Navigator.of(context).pop(_input.text),
          child: const Text('Buka'),
        ),
      ],
    );
  }
}