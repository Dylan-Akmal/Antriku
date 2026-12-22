import 'package:flutter/material.dart';

import '../models/location.dart';

class LocationStatusChip extends StatelessWidget {
  const LocationStatusChip({super.key, required this.location});

  final Location location;

  @override
  Widget build(BuildContext context) {
    final (String label, Color background, Color foreground)? style = location.isPaused
        ? ('Dijeda', Colors.amber.shade100, Colors.amber.shade900)
        : location.isOpenNow == true
            ? ('Buka', Colors.green.shade100, Colors.green.shade800)
            : location.isOpenNow == false
                ? ('Tutup', Colors.grey.shade200, Colors.grey.shade700)
                : null;

    if (style == null) {
      return const SizedBox.shrink();
    }

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
      decoration: BoxDecoration(
        color: style.$2,
        borderRadius: BorderRadius.circular(999),
      ),
      child: Text(
        style.$1,
        style: TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: style.$3),
      ),
    );
  }
}