import 'package:antriku/utils/qr_link.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  test('poster link opens the location, whatever the host', () {
    final local = parseQr('http://localhost:5173/l/barber-rapi-dayeuhkolot');
    final lan = parseQr('http://192.168.1.7:5173/l/klinik-sehat/?ref=poster');

    expect(local, isA<LocationTarget>().having((t) => t.slug, 'slug', 'barber-rapi-dayeuhkolot'));
    expect(lan, isA<LocationTarget>().having((t) => t.slug, 'slug', 'klinik-sehat'));
  });

  test('display link also opens the location', () {
    final target = parseQr('https://antriku.example/display/layanan-kampus');

    expect(target, isA<LocationTarget>().having((t) => t.slug, 'slug', 'layanan-kampus'));
  });

  test('ticket link opens the ticket', () {
    final target = parseQr('http://localhost:5173/t/oQRkLl3p7bHUNSrvFujfsJ8s7jUj3x4X');

    expect(target, isA<TicketTarget>().having((t) => t.token, 'token', 'oQRkLl3p7bHUNSrvFujfsJ8s7jUj3x4X'));
  });

  test('plain slug is accepted only when typed by hand', () {
    expect(parseQr('barber-rapi-dayeuhkolot'), isNull);
    expect(
      parseQr('  Barber-Rapi-Dayeuhkolot ', allowPlainSlug: true),
      isA<LocationTarget>().having((t) => t.slug, 'slug', 'barber-rapi-dayeuhkolot'),
    );
  });

  test('other qr codes are ignored', () {
    expect(parseQr('https://google.com'), isNull);
    expect(parseQr('WIFI:S:RumahKu;T:WPA;P:rahasia;;'), isNull);
    expect(parseQr('hello world', allowPlainSlug: true), isNull);
    expect(parseQr(''), isNull);
  });
}