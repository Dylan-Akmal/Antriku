import 'package:antriku/models/location.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  test('parses a location detail with hours and services', () {
    final location = Location.fromJson({
      'id': 2,
      'name': 'Barber Rapi',
      'slug': 'barber-rapi',
      'category': 'barbershop',
      'address': 'Jl. Raya',
      'city': 'Bandung',
      'unit_label': 'Kursi',
      'is_paused': false,
      'pause_reason': null,
      'is_open_now': true,
      'hours': [
        {'day_of_week': 1, 'day_name': 'Senin', 'is_closed': false, 'open_time': '10:00', 'close_time': '20:00'},
        {'day_of_week': 7, 'day_name': 'Minggu', 'is_closed': true, 'open_time': null, 'close_time': null},
      ],
      'services': [
        {'id': 10, 'name': 'Potong Rambut', 'prefix': 'A', 'default_service_minutes': 20},
      ],
    });

    expect(location.unitLabel, 'Kursi');
    expect(location.isOpenNow, isTrue);
    expect(location.hours, hasLength(2));
    expect(location.hours.first.label, '10:00 – 20:00');
    expect(location.hours.last.label, 'Tutup');
    expect(location.services.single.prefix, 'A');
    expect(location.services.single.defaultServiceMinutes, 20);
  });

  test('list items without hours or services use safe defaults', () {
    final location = Location.fromJson({
      'id': 1,
      'name': 'Klinik',
      'slug': 'klinik',
      'category': 'clinic',
      'address': 'Jl. Sehat',
      'city': 'Bandung',
      'unit_label': null,
      'is_paused': 1,
    });

    expect(location.isPaused, isTrue);
    expect(location.isOpenNow, isNull);
    expect(location.unitLabel, 'Loket');
    expect(location.hours, isEmpty);
    expect(location.services, isEmpty);
  });
}