import 'package:antriku/services/ticket_store.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  setUp(() => SharedPreferences.setMockInitialValues({}));

  test('keeps newest tokens first without duplicates', () async {
    await TicketStore.add('a');
    await TicketStore.add('b');
    await TicketStore.add('a');

    expect(await TicketStore.tokens(), ['a', 'b']);
  });

  test('removes a token', () async {
    await TicketStore.add('a');
    await TicketStore.add('b');
    await TicketStore.remove('a');

    expect(await TicketStore.tokens(), ['b']);
  });

  test('ignores empty tokens', () async {
    await TicketStore.add('');

    expect(await TicketStore.tokens(), isEmpty);
  });
}