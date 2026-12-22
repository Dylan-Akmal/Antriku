import 'dart:convert';

import 'package:antriku/api/api_client.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

void main() {
  const baseUrl = 'http://test/api';

  test('sends json headers, token and query parameters', () async {
    late http.Request captured;
    final client = ApiClient(
      baseUrl: baseUrl,
      client: MockClient((request) async {
        captured = request;
        return http.Response(jsonEncode({'data': []}), 200);
      }),
    )..token = 'abc';

    await client.get('/locations', query: {'search': 'barber'});

    expect(captured.url.toString(), '$baseUrl/locations?search=barber');
    expect(captured.headers['Accept'], 'application/json');
    expect(captured.headers['Authorization'], 'Bearer abc');
  });

  test('decodes utf-8 text even without a charset header', () async {
    final client = ApiClient(
      baseUrl: baseUrl,
      client: MockClient((_) async => http.Response.bytes(
            utf8.encode(jsonEncode({'message': '10:00–20:00'})),
            200,
            headers: {'content-type': 'application/json'},
          )),
    );

    final body = await client.get('/x');

    expect(body['message'], '10:00–20:00');
  });

  test('turns validation errors into field messages', () async {
    final client = ApiClient(
      baseUrl: baseUrl,
      client: MockClient((_) async => http.Response(
            jsonEncode({
              'message': 'Data tidak valid.',
              'errors': {'guest_name': ['Nama wajib diisi.']},
            }),
            422,
          )),
    );

    expect(
      () => client.post('/x', body: {}),
      throwsA(isA<ApiException>()
          .having((e) => e.statusCode, 'statusCode', 422)
          .having((e) => e.errors['guest_name'], 'guest_name', 'Nama wajib diisi.')),
    );
  });

  test('reports connection problems in Indonesian', () async {
    final client = ApiClient(
      baseUrl: baseUrl,
      client: MockClient((_) async => throw http.ClientException('down')),
    );

    expect(
      () => client.get('/x'),
      throwsA(isA<ApiException>()
          .having((e) => e.message, 'message', contains('Tidak bisa terhubung'))),
    );
  });
}