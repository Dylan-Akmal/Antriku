import 'package:flutter/material.dart';

import '../api/api_client.dart';
import '../models/location.dart';
import '../theme.dart';
import '../utils/labels.dart';
import '../widgets/error_view.dart';
import '../widgets/location_status_chip.dart';

class LocationScreen extends StatefulWidget {
  const LocationScreen({super.key, required this.slug});

  final String slug;

  @override
  State<LocationScreen> createState() => _LocationScreenState();
}

class _LocationScreenState extends State<LocationScreen> {
  Location? _location;
  bool _loading = true;
  bool _notFound = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = _location == null;
      _error = null;
    });

    try {
      final body = await api.get('/locations/${widget.slug}');
      if (!mounted) return;
      setState(() => _location = Location.fromJson(body['data'] as Map<String, dynamic>));
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        if (e.statusCode == 404) {
          _notFound = true;
        } else {
          _error = e.message;
        }
      });
    } finally {
      if (mounted) {
        setState(() => _loading = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(_location?.name ?? 'Detail tempat')),
      body: _buildBody(context),
    );
  }

  Widget _buildBody(BuildContext context) {
    if (_loading) {
      return const Center(child: CircularProgressIndicator());
    }

    if (_notFound) {
      return const Center(
        child: Padding(
          padding: EdgeInsets.all(24),
          child: Text(
            'Tempat tidak ditemukan.\nTautan mungkin salah atau tempat sudah dihapus.',
            textAlign: TextAlign.center,
          ),
        ),
      );
    }

    final location = _location;
    if (_error != null || location == null) {
      return ErrorView(message: _error ?? 'Data tempat gagal dimuat.', onRetry: _load);
    }

    final textTheme = Theme.of(context).textTheme;
    final today = DateTime.now().weekday;

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(16),
        children: [
          Row(
            children: [
              Text(
                categoryLabel(location.category).toUpperCase(),
                style: textTheme.labelSmall?.copyWith(
                  color: Colors.grey.shade500,
                  letterSpacing: 0.8,
                ),
              ),
              const SizedBox(width: 8),
              LocationStatusChip(location: location),
            ],
          ),
          const SizedBox(height: 8),
          Text(
            location.name,
            style: textTheme.headlineSmall?.copyWith(fontWeight: FontWeight.w800),
          ),
          const SizedBox(height: 4),
          Text(
            '${location.address}, ${location.city}',
            style: textTheme.bodyMedium?.copyWith(color: Colors.grey.shade600),
          ),
          if (location.isPaused) ...[
            const SizedBox(height: 12),
            _Banner(
              text: location.pauseReason == null || location.pauseReason!.isEmpty
                  ? 'Tempat ini sedang menjeda antrean.'
                  : 'Antrean dijeda: ${location.pauseReason}',
            ),
          ],
          const SizedBox(height: 16),
          _Section(
            title: 'Layanan',
            child: location.services.isEmpty
                ? const Text('Belum ada layanan aktif.')
                : Column(
                    children: [
                      for (final service in location.services)
                        Padding(
                          padding: const EdgeInsets.symmetric(vertical: 6),
                          child: Row(
                            children: [
                              Container(
                                width: 36,
                                height: 36,
                                alignment: Alignment.center,
                                decoration: BoxDecoration(
                                  color: brandColor.withValues(alpha: 0.08),
                                  borderRadius: BorderRadius.circular(10),
                                ),
                                child: Text(
                                  service.prefix,
                                  style: const TextStyle(
                                    fontWeight: FontWeight.w800,
                                    color: brandColor,
                                  ),
                                ),
                              ),
                              const SizedBox(width: 12),
                              Expanded(child: Text(service.name)),
                              Text(
                                '± ${service.defaultServiceMinutes} mnt/orang',
                                style: textTheme.bodySmall?.copyWith(color: Colors.grey.shade500),
                              ),
                            ],
                          ),
                        ),
                    ],
                  ),
          ),
          const SizedBox(height: 12),
          _Section(
            title: 'Jam buka',
            child: Column(
              children: [
                for (final hour in location.hours)
                  Container(
                    margin: const EdgeInsets.symmetric(vertical: 2),
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                    decoration: BoxDecoration(
                      color: hour.dayOfWeek == today
                          ? brandColor.withValues(alpha: 0.08)
                          : Colors.transparent,
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: Row(
                      children: [
                        Expanded(
                          child: Text(
                            hour.dayName,
                            style: TextStyle(
                              fontWeight:
                                  hour.dayOfWeek == today ? FontWeight.w700 : FontWeight.normal,
                            ),
                          ),
                        ),
                        Text(
                          hour.label,
                          style: TextStyle(
                            fontWeight:
                                hour.dayOfWeek == today ? FontWeight.w700 : FontWeight.normal,
                          ),
                        ),
                      ],
                    ),
                  ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _Section extends StatelessWidget {
  const _Section({required this.title, required this.child});

  final String title;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              title,
              style: Theme.of(context).textTheme.titleSmall?.copyWith(fontWeight: FontWeight.w700),
            ),
            const SizedBox(height: 8),
            child,
          ],
        ),
      ),
    );
  }
}

class _Banner extends StatelessWidget {
  const _Banner({required this.text});

  final String text;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: Colors.amber.shade50,
        borderRadius: BorderRadius.circular(12),
      ),
      child: Text(text, style: TextStyle(color: Colors.amber.shade900)),
    );
  }
}