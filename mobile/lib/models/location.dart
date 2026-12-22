bool _asBool(Object? value) => value == true || value == 1 || value == '1';

int _asInt(Object? value) => value is int ? value : int.tryParse('$value') ?? 0;

class LocationHour {
  const LocationHour({
    required this.dayOfWeek,
    required this.dayName,
    required this.isClosed,
    this.openTime,
    this.closeTime,
  });

  /// 1 = Senin ... 7 = Minggu, sama dengan DateTime.weekday.
  final int dayOfWeek;
  final String dayName;
  final bool isClosed;
  final String? openTime;
  final String? closeTime;

  factory LocationHour.fromJson(Map<String, dynamic> json) {
    return LocationHour(
      dayOfWeek: _asInt(json['day_of_week']),
      dayName: json['day_name'] as String? ?? '',
      isClosed: _asBool(json['is_closed']),
      openTime: json['open_time'] as String?,
      closeTime: json['close_time'] as String?,
    );
  }

  String get label => isClosed || openTime == null ? 'Tutup' : '$openTime – $closeTime';
}

class ServiceItem {
  const ServiceItem({
    required this.id,
    required this.name,
    required this.prefix,
    required this.defaultServiceMinutes,
  });

  final int id;
  final String name;
  final String prefix;
  final int defaultServiceMinutes;

  factory ServiceItem.fromJson(Map<String, dynamic> json) {
    return ServiceItem(
      id: _asInt(json['id']),
      name: json['name'] as String? ?? '',
      prefix: json['prefix'] as String? ?? '',
      defaultServiceMinutes: _asInt(json['default_service_minutes']),
    );
  }
}

/// Tempat dari katalog publik. Daftar tidak membawa hours dan services,
/// detail membawa keduanya.
class Location {
  const Location({
    required this.id,
    required this.name,
    required this.slug,
    required this.category,
    required this.address,
    required this.city,
    required this.unitLabel,
    required this.isPaused,
    this.pauseReason,
    this.isOpenNow,
    this.hours = const [],
    this.services = const [],
  });

  final int id;
  final String name;
  final String slug;
  final String category;
  final String address;
  final String city;
  final String unitLabel;
  final bool isPaused;
  final String? pauseReason;
  final bool? isOpenNow;
  final List<LocationHour> hours;
  final List<ServiceItem> services;

  factory Location.fromJson(Map<String, dynamic> json) {
    final unitLabel = json['unit_label'] as String?;

    return Location(
      id: _asInt(json['id']),
      name: json['name'] as String? ?? '',
      slug: json['slug'] as String? ?? '',
      category: json['category'] as String? ?? '',
      address: json['address'] as String? ?? '',
      city: json['city'] as String? ?? '',
      unitLabel: unitLabel == null || unitLabel.isEmpty ? 'Loket' : unitLabel,
      isPaused: _asBool(json['is_paused']),
      pauseReason: json['pause_reason'] as String?,
      isOpenNow: json.containsKey('is_open_now') ? _asBool(json['is_open_now']) : null,
      hours: (json['hours'] as List? ?? const [])
          .map((item) => LocationHour.fromJson(item as Map<String, dynamic>))
          .toList(),
      services: (json['services'] as List? ?? const [])
          .map((item) => ServiceItem.fromJson(item as Map<String, dynamic>))
          .toList(),
    );
  }
}