import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:http/http.dart' as http;

import '../config.dart';

/// Kesalahan dari API, sudah dalam bahasa Indonesia.
class ApiException implements Exception {
  ApiException(
    this.message, {
    this.statusCode,
    this.errors = const {},
    this.body = const {},
  });

  final String message;
  final int? statusCode;

  /// Pesan validasi per kolom (422), mis. errors['guest_name'].
  final Map<String, String> errors;

  /// Isi respons lengkap, untuk data tambahan seperti tiket aktif saat 409.
  final Map<String, dynamic> body;

  @override
  String toString() => message;
}

class ApiClient {
  ApiClient({http.Client? client, this.baseUrl = apiBaseUrl})
      : _client = client ?? http.Client();

  final http.Client _client;
  final String baseUrl;

  /// Token Sanctum pelanggan yang sedang masuk (null untuk tamu).
  String? token;

  static const Duration _timeout = Duration(seconds: 15);

  Future<Map<String, dynamic>> get(
    String path, {
    Map<String, String>? query,
    Map<String, String>? headers,
  }) {
    return _send(() => _client.get(_uri(path, query), headers: _headers(headers)));
  }

  Future<Map<String, dynamic>> post(
    String path, {
    Object? body,
    Map<String, String>? headers,
  }) {
    return _send(() => _client.post(
          _uri(path),
          headers: _headers(headers),
          body: jsonEncode(body ?? const <String, dynamic>{}),
        ));
  }

  Future<Map<String, dynamic>> put(
    String path, {
    Object? body,
    Map<String, String>? headers,
  }) {
    return _send(() => _client.put(
          _uri(path),
          headers: _headers(headers),
          body: jsonEncode(body ?? const <String, dynamic>{}),
        ));
  }

  Future<Map<String, dynamic>> delete(
    String path, {
    Object? body,
    Map<String, String>? headers,
  }) {
    return _send(() => _client.delete(
          _uri(path),
          headers: _headers(headers),
          body: jsonEncode(body ?? const <String, dynamic>{}),
        ));
  }

  Uri _uri(String path, [Map<String, String>? query]) {
    final uri = Uri.parse('$baseUrl$path');
    if (query == null || query.isEmpty) {
      return uri;
    }
    return uri.replace(queryParameters: query);
  }

  Map<String, String> _headers(Map<String, String>? extra) {
    return {
      'Accept': 'application/json',
      'Content-Type': 'application/json',
      if (token != null) 'Authorization': 'Bearer $token',
      ...?extra,
    };
  }

  Future<Map<String, dynamic>> _send(Future<http.Response> Function() request) async {
    final http.Response response;

    try {
      response = await request().timeout(_timeout);
    } on TimeoutException {
      throw ApiException('Server tidak merespons. Coba lagi sebentar lagi.');
    } on SocketException {
      throw ApiException('Tidak bisa terhubung ke server. Periksa koneksi internet.');
    } on http.ClientException {
      throw ApiException('Tidak bisa terhubung ke server. Periksa koneksi internet.');
    }

    final body = _decode(response);

    if (response.statusCode >= 200 && response.statusCode < 300) {
      return body;
    }

    final errors = <String, String>{};
    final raw = body['errors'];
    if (raw is Map) {
      raw.forEach((key, value) {
        if (value is List && value.isNotEmpty) {
          errors['$key'] = '${value.first}';
        } else if (value is String) {
          errors['$key'] = value;
        }
      });
    }

    final message = body['message'];

    throw ApiException(
      message is String && message.isNotEmpty
          ? message
          : 'Terjadi kesalahan di server (${response.statusCode}).',
      statusCode: response.statusCode,
      errors: errors,
      body: body,
    );
  }

  Map<String, dynamic> _decode(http.Response response) {
    if (response.bodyBytes.isEmpty) {
      return {};
    }

    try {
      // Laravel tidak menyebut charset, jadi dekode UTF-8 secara eksplisit.
      final decoded = jsonDecode(utf8.decode(response.bodyBytes));
      return decoded is Map<String, dynamic> ? decoded : {'data': decoded};
    } on FormatException {
      return {};
    }
  }
}

/// Satu klien untuk seluruh aplikasi.
final ApiClient api = ApiClient();