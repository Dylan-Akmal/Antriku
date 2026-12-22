int _asInt(Object? value) => value is int ? value : int.tryParse('$value') ?? 0;

int? _asIntOrNull(Object? value) {
  if (value == null) return null;
  return value is int ? value : int.tryParse('$value');
}

DateTime? _asDate(Object? value) {
  if (value is! String || value.isEmpty) return null;
  return DateTime.tryParse(value)?.toLocal();
}

const Map<String, String> ticketStatusLabels = {
  'waiting': 'Menunggu',
  'called': 'Dipanggil',
  'serving': 'Sedang dilayani',
  'done': 'Selesai',
  'no_show': 'Tidak hadir',
  'cancelled': 'Dibatalkan',
  'expired': 'Kedaluwarsa',
};

class Ticket {
  const Ticket({
    required this.id,
    required this.code,
    required this.status,
    required this.isPriority,
    required this.publicToken,
    required this.callCount,
    required this.queueDate,
    required this.serviceName,
    required this.servicePrefix,
    required this.locationName,
    required this.locationSlug,
    required this.unitLabel,
    this.guestName,
    this.takenAt,
    this.lastCalledAt,
    this.rating,
    this.ratingComment,
    this.ratedAt,
    this.counterName,
  });

  final int id;
  final String code;
  final String status;
  final bool isPriority;
  final String publicToken;
  final int callCount;
  final String queueDate;
  final String serviceName;
  final String servicePrefix;
  final String locationName;
  final String locationSlug;
  final String unitLabel;
  final String? guestName;
  final DateTime? takenAt;
  final DateTime? lastCalledAt;
  final int? rating;
  final String? ratingComment;
  final DateTime? ratedAt;
  final String? counterName;

  factory Ticket.fromJson(Map<String, dynamic> json) {
    final service = json['service'] as Map<String, dynamic>? ?? const {};
    final location = json['location'] as Map<String, dynamic>? ?? const {};
    final counter = json['counter'] as Map<String, dynamic>?;
    final unit = location['unit_label'] as String?;

    return Ticket(
      id: _asInt(json['id']),
      code: json['code'] as String? ?? '',
      status: json['status'] as String? ?? '',
      isPriority: json['is_priority'] == true,
      publicToken: json['public_token'] as String? ?? '',
      callCount: _asInt(json['call_count']),
      queueDate: json['queue_date'] as String? ?? '',
      serviceName: service['name'] as String? ?? '',
      servicePrefix: service['prefix'] as String? ?? '',
      locationName: location['name'] as String? ?? '',
      locationSlug: location['slug'] as String? ?? '',
      unitLabel: unit == null || unit.isEmpty ? 'Loket' : unit,
      guestName: json['guest_name'] as String?,
      takenAt: _asDate(json['taken_at']),
      lastCalledAt: _asDate(json['last_called_at']),
      rating: _asIntOrNull(json['rating']),
      ratingComment: json['rating_comment'] as String?,
      ratedAt: _asDate(json['rated_at']),
      counterName: counter?['name'] as String?,
    );
  }

  String get statusLabel => ticketStatusLabels[status] ?? status;

  bool get isActive => status == 'waiting' || status == 'called' || status == 'serving';

  bool get canCancel => status == 'waiting' || status == 'called';

  bool get canRate => status == 'done' && ratedAt == null;

  /// Nama loket bila sudah dipanggil, kalau belum label unitnya (mis. "Kursi").
  String get counterLabel => counterName ?? unitLabel;
}

class NowServing {
  const NowServing({required this.code, required this.status, this.counter});

  final String code;
  final String status;
  final String? counter;

  factory NowServing.fromJson(Map<String, dynamic> json) {
    return NowServing(
      code: json['code'] as String? ?? '',
      status: json['status'] as String? ?? '',
      counter: json['counter'] as String?,
    );
  }
}

/// Bagian "queue" dari GET /tickets/{token}.
class QueueInfo {
  const QueueInfo({
    this.peopleAhead,
    this.etaMinutes,
    this.estimatedCallAt,
    this.openCounters = 0,
    this.nowServing = const [],
  });

  final int? peopleAhead;
  final int? etaMinutes;
  final DateTime? estimatedCallAt;
  final int openCounters;
  final List<NowServing> nowServing;

  factory QueueInfo.fromJson(Map<String, dynamic>? json) {
    if (json == null) return const QueueInfo();

    return QueueInfo(
      peopleAhead: _asIntOrNull(json['people_ahead']),
      etaMinutes: _asIntOrNull(json['eta_minutes']),
      estimatedCallAt: _asDate(json['estimated_call_at']),
      openCounters: _asInt(json['open_counters']),
      nowServing: (json['now_serving'] as List? ?? const [])
          .map((item) => NowServing.fromJson(item as Map<String, dynamic>))
          .toList(),
    );
  }
}