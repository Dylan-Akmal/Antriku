/// Hasil membaca QR atau kode yang diketik.
sealed class QrTarget {
  const QrTarget();
}

class LocationTarget extends QrTarget {
  const LocationTarget(this.slug);

  final String slug;
}

class TicketTarget extends QrTarget {
  const TicketTarget(this.token);

  final String token;
}

final RegExp _slugPattern = RegExp(r'^[a-z0-9]+(?:-[a-z0-9]+)*$');

/// Mengenali tautan web Antriku dari host mana pun:
/// /l/{slug} dan /display/{slug} membuka tempat, /t/{token} membuka tiket.
/// Slug polos hanya diterima bila [allowPlainSlug] (untuk input manual).
QrTarget? parseQr(String raw, {bool allowPlainSlug = false}) {
  final text = raw.trim();
  if (text.isEmpty) return null;

  final uri = Uri.tryParse(text);
  if (uri != null) {
    final segments = uri.pathSegments.where((segment) => segment.isNotEmpty).toList();

    for (var i = 0; i < segments.length - 1; i++) {
      final key = segments[i];
      final value = segments[i + 1];

      if ((key == 'l' || key == 'display') && _slugPattern.hasMatch(value)) {
        return LocationTarget(value);
      }

      if (key == 't' && value.isNotEmpty) {
        return TicketTarget(value);
      }
    }
  }

  final lower = text.toLowerCase();
  if (allowPlainSlug && _slugPattern.hasMatch(lower)) {
    return LocationTarget(lower);
  }

  return null;
}