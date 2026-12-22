import 'package:flutter/material.dart';

import '../models/ticket.dart';
import '../theme.dart';

class TicketStatusChip extends StatelessWidget {
  const TicketStatusChip({super.key, required this.ticket, this.large = false});

  final Ticket ticket;
  final bool large;

  @override
  Widget build(BuildContext context) {
    final (Color background, Color foreground) = switch (ticket.status) {
      'waiting' => (brandColor.withValues(alpha: 0.1), brandColor),
      'called' => (Colors.amber.shade100, Colors.amber.shade900),
      'serving' => (Colors.green.shade100, Colors.green.shade800),
      'done' => (Colors.grey.shade200, Colors.grey.shade800),
      _ => (Colors.red.shade50, Colors.red.shade700),
    };

    return Container(
      padding: EdgeInsets.symmetric(horizontal: large ? 14 : 10, vertical: large ? 6 : 3),
      decoration: BoxDecoration(color: background, borderRadius: BorderRadius.circular(999)),
      child: Text(
        ticket.statusLabel,
        style: TextStyle(
          fontSize: large ? 14 : 12,
          fontWeight: FontWeight.w600,
          color: foreground,
        ),
      ),
    );
  }
}