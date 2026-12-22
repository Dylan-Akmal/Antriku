import 'dart:convert';

import 'package:antriku/api/api_client.dart';
import 'package:antriku/services/auth_state.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:shared_preferences/shared_preferences.dart';

Map<String, dynamic> userJson(String role) => {
      'id': 7,
      'name': 'Leeah',
      'email': 'leeah@antriku.test',
      'phone': '081234567890',
      'role': role,
    };

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  setUp(() => SharedPreferences.setMockInitialValues({}));

  test('customer login stores the token and user', () async {
    final client = ApiClient(
      baseUrl: 'http://test/api',
      client: MockClient((request) async => http.Response(
            jsonEncode({'token': 'tok-1', 'user': userJson('customer')}),
            200,
          )),
    );
    final state = AuthState(client: client);

    await state.login('leeah@antriku.test', 'rahasia123');

    final prefs = await SharedPreferences.getInstance();
    expect(state.isLoggedIn, isTrue);
    expect(state.user!.initial, 'L');
    expect(client.token, 'tok-1');
    expect(prefs.getString('antriku_token'), 'tok-1');
  });

  test('owner login is rejected and its token is revoked', () async {
    final paths = <String>[];
    final client = ApiClient(
      baseUrl: 'http://test/api',
      client: MockClient((request) async {
        paths.add(request.url.path);
        if (request.url.path.endsWith('/auth/login')) {
          return http.Response(jsonEncode({'token': 'tok-owner', 'user': userJson('owner')}), 200);
        }
        return http.Response(jsonEncode({'message': 'Berhasil keluar.'}), 200);
      }),
    );
    final state = AuthState(client: client);

    await expectLater(
      state.login('owner@antriku.test', 'rahasia456'),
      throwsA(isA<ApiException>().having((e) => e.message, 'message', contains('khusus pelanggan'))),
    );

    expect(state.isLoggedIn, isFalse);
    expect(client.token, isNull);
    expect(paths, contains('/api/auth/logout'));
  });

  test('restore clears an expired token', () async {
    SharedPreferences.setMockInitialValues({'antriku_token': 'old'});
    final client = ApiClient(
      baseUrl: 'http://test/api',
      client: MockClient((_) async => http.Response(jsonEncode({'message': 'Unauthenticated.'}), 401)),
    );
    final state = AuthState(client: client);

    await state.restore();

    final prefs = await SharedPreferences.getInstance();
    expect(state.isLoggedIn, isFalse);
    expect(client.token, isNull);
    expect(prefs.getString('antriku_token'), isNull);
  });

  test('restore keeps the saved token when the server is unreachable', () async {
    SharedPreferences.setMockInitialValues({'antriku_token': 'saved'});
    final client = ApiClient(
      baseUrl: 'http://test/api',
      client: MockClient((_) async => throw http.ClientException('down')),
    );
    final state = AuthState(client: client);

    await state.restore();

    final prefs = await SharedPreferences.getInstance();
    expect(state.isLoggedIn, isFalse);
    expect(client.token, isNull);
    expect(prefs.getString('antriku_token'), 'saved');
  });
}