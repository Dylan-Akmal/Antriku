import 'dart:async';

import 'package:flutter/material.dart';

import '../api/api_client.dart';
import '../models/location.dart';
import '../widgets/error_view.dart';
import '../widgets/location_card.dart';
import 'location_screen.dart';
import 'my_tickets_screen.dart';

class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key});

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  final TextEditingController _search = TextEditingController();
  final List<Location> _items = [];

  Timer? _debounce;
  int _page = 1;
  int _lastPage = 1;
  bool _loading = true;
  bool _loadingMore = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _search.dispose();
    super.dispose();
  }

  Future<void> _load({bool more = false}) async {
    setState(() {
      if (more) {
        _loadingMore = true;
      } else {
        _loading = _items.isEmpty;
        _error = null;
      }
    });

    try {
      final page = more ? _page + 1 : 1;
      final query = <String, String>{'page': '$page'};
      final term = _search.text.trim();
      if (term.isNotEmpty) {
        query['search'] = term;
      }

      final body = await api.get('/locations', query: query);
      final data = (body['data'] as List? ?? const [])
          .map((item) => Location.fromJson(item as Map<String, dynamic>))
          .toList();
      final meta = body['meta'] as Map<String, dynamic>? ?? const {};

      if (!mounted) return;
      setState(() {
        if (!more) {
          _items.clear();
        }
        _items.addAll(data);
        _page = meta['current_page'] as int? ?? page;
        _lastPage = meta['last_page'] as int? ?? page;
      });
    } on ApiException catch (e) {
      if (!mounted) return;
      if (more || _items.isNotEmpty) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.message)));
      } else {
        setState(() => _error = e.message);
      }
    } finally {
      if (mounted) {
        setState(() {
          _loading = false;
          _loadingMore = false;
        });
      }
    }
  }

  void _onSearchChanged(String value) {
    setState(() {});
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 400), () => _load());
  }

  void _clearSearch() {
    _search.clear();
    _onSearchChanged('');
  }

  void _open(Location location) {
    Navigator.of(context).push(
      MaterialPageRoute<void>(builder: (_) => LocationScreen(slug: location.slug)),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Antriku', style: TextStyle(fontWeight: FontWeight.w800)),
        actions: [
          IconButton(
            tooltip: 'Tiket saya',
            icon: const Icon(Icons.confirmation_number_outlined),
            onPressed: () => Navigator.of(context).push(
              MaterialPageRoute<void>(builder: (_) => const MyTicketsScreen()),
            ),
          ),
        ],
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
            child: TextField(
              controller: _search,
              onChanged: _onSearchChanged,
              onSubmitted: (_) => _load(),
              textInputAction: TextInputAction.search,
              decoration: InputDecoration(
                hintText: 'Cari nama atau alamat tempat',
                prefixIcon: const Icon(Icons.search),
                suffixIcon: _search.text.isEmpty
                    ? null
                    : IconButton(icon: const Icon(Icons.close), onPressed: _clearSearch),
              ),
            ),
          ),
          Expanded(child: _buildBody()),
        ],
      ),
    );
  }

  Widget _buildBody() {
    if (_loading) {
      return const Center(child: CircularProgressIndicator());
    }

    if (_error != null) {
      return ErrorView(message: _error!, onRetry: _load);
    }

    if (_items.isEmpty) {
      return RefreshIndicator(
        onRefresh: _load,
        child: ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          children: const [
            SizedBox(height: 120),
            Center(child: Text('Tidak ada tempat yang cocok.')),
          ],
        ),
      );
    }

    final hasMore = _page < _lastPage;

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView.separated(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(16, 0, 16, 24),
        itemCount: _items.length + (hasMore ? 1 : 0),
        separatorBuilder: (context, index) => const SizedBox(height: 12),
        itemBuilder: (context, index) {
          if (index == _items.length) {
            return Center(
              child: _loadingMore
                  ? const Padding(
                      padding: EdgeInsets.all(8),
                      child: CircularProgressIndicator(),
                    )
                  : OutlinedButton(
                      onPressed: () => _load(more: true),
                      child: const Text('Muat lebih banyak'),
                    ),
            );
          }

          final location = _items[index];
          return LocationCard(location: location, onTap: () => _open(location));
        },
      ),
    );
  }
}