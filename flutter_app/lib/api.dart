import 'dart:convert';

import 'package:http/http.dart' as http;

typedef Json = Map<String, dynamic>;

class ApiException implements Exception {
  ApiException(this.message, {this.status});
  final String message;
  final int? status;
  @override
  String toString() => message;
}

/// Thin client for the ProjectHub JSON API (`/api/v1`).
class Api {
  Api({required this.baseUrl, this.token, this.onUnauthorized, http.Client? client}) : _c = client ?? http.Client();

  String baseUrl;
  String? token;
  void Function()? onUnauthorized;
  final http.Client _c;

  Uri _u(String path, [Map<String, String>? q]) =>
      Uri.parse('${baseUrl.replaceAll(RegExp(r'/+$'), '')}/api/v1/$path').replace(queryParameters: (q == null || q.isEmpty) ? null : q);

  Map<String, String> get _h => {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        if (token != null) 'Authorization': 'Bearer $token',
      };

  Future<Json> _send(Future<http.Response> Function() f) async {
    http.Response r;
    try {
      r = await f().timeout(const Duration(seconds: 45));
    } on Exception {
      throw ApiException('Could not reach the server. Check your connection and the server address.');
    }
    Json body = {};
    try {
      final d = jsonDecode(r.body);
      if (d is Map<String, dynamic>) body = d;
    } catch (_) {}
    if (r.statusCode == 401 && token != null) {
      onUnauthorized?.call();
      throw ApiException('Your session expired. Please sign in again.', status: 401);
    }
    if (r.statusCode >= 200 && r.statusCode < 300) return body;
    var msg = body['message']?.toString() ?? 'Something went wrong (${r.statusCode}).';
    final errs = body['errors'];
    if (errs is Map && errs.isNotEmpty) {
      final first = errs.values.first;
      if (first is List && first.isNotEmpty) msg = first.first.toString();
    }
    throw ApiException(msg, status: r.statusCode);
  }

  Future<Json> get(String path, {Map<String, String>? query}) => _send(() => _c.get(_u(path, query), headers: _h));
  Future<Json> post(String path, [Json? data]) => _send(() => _c.post(_u(path), headers: _h, body: jsonEncode(data ?? {})));
  Future<Json> put(String path, Json data) => _send(() => _c.put(_u(path), headers: _h, body: jsonEncode(data)));
  Future<Json> delete(String path) => _send(() => _c.delete(_u(path), headers: _h));
}
