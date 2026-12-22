import 'package:antriku/models/ticket.dart';
import 'package:flutter_test/flutter_test.dart';

Map<String, dynamic> ticketJson(Map<String, dynamic> overrides) => {
      'id': 3020,
      'code': 'A005',
      'number': 5,
      'status': 'waiting',
      'is_priority': false,
      'public_token': 'tok-123',
      'queue_date': '2026-12-22',
      'guest_name': 'Tamu Empat',
      'call_count': 0,
      'taken_at': '2026-12-22T10:00:00+07:00',
      'rating': null,
      'rated_at': null,
      'service': {'id': 10, 'name': 'Potong Rambut', 'prefix': 'A'},
      'location': {'id': 2, 'name': 'Barber Rapi', 'slug': 'barber-rapi', 'unit_label': 'Kursi'},
      'counter': null,
      ...overrides,
    };

void main() {
  test('waiting ticket can be cancelled but not rated', () {
    final ticket = Ticket.fromJson(ticketJson({}));

    expect(ticket.code, 'A005');
    expect(ticket.statusLabel, 'Menunggu');
    expect(ticket.isActive, isTrue);
    expect(ticket.canCancel, isTrue);
    expect(ticket.canRate, isFalse);
    expect(ticket.counterLabel, 'Kursi');
    expect(ticket.takenAt, isNotNull);
  });

  test('called ticket shows the counter name', () {
    final ticket = Ticket.fromJson(ticketJson({
      'status': 'called',
      'call_count': 2,
      'counter': {'id': 5, 'name': 'Kursi 2'},
    }));

    expect(ticket.counterLabel, 'Kursi 2');
    expect(ticket.callCount, 2);
    expect(ticket.canCancel, isTrue);
  });

  test('done ticket can be rated once', () {
    final unrated = Ticket.fromJson(ticketJson({'status': 'done'}));
    final rated = Ticket.fromJson(ticketJson({
      'status': 'done',
      'rating': 5,
      'rated_at': '2026-12-22T11:00:00+07:00',
    }));

    expect(unrated.isActive, isFalse);
    expect(unrated.canRate, isTrue);
    expect(rated.canRate, isFalse);
    expect(rated.rating, 5);
  });

  test('queue info reads position, eta and now serving', () {
    final queue = QueueInfo.fromJson({
      'people_ahead': 2,
      'eta_minutes': 40,
      'estimated_call_at': '2026-12-22T10:40:00+07:00',
      'open_counters': 1,
      'now_serving': [
        {'code': 'A003', 'status': 'called', 'counter': 'Kursi 1'},
      ],
    });

    expect(queue.peopleAhead, 2);
    expect(queue.etaMinutes, 40);
    expect(queue.estimatedCallAt, isNotNull);
    expect(queue.nowServing.single.counter, 'Kursi 1');
    expect(QueueInfo.fromJson(null).openCounters, 0);
  });
}