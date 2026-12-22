import 'package:flutter/foundation.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

import 'api.dart';

const String kDefaultServer = String.fromEnvironment('API_BASE', defaultValue: 'https://projecthub-demo.onrender.com');

/// App-wide state: server address, signed-in user, and the running timer.
class AppState extends ChangeNotifier {
  AppState({FlutterSecureStorage? storage}) : _storage = storage ?? const FlutterSecureStorage() {
    api = Api(baseUrl: baseUrl, onUnauthorized: _expired);
  }

  final FlutterSecureStorage _storage;
  late Api api;
  String baseUrl = kDefaultServer;
  String? token;
  Json? user;
  Json? timer;
  bool ready = false;
  String? startupError;

  bool get signedIn => token != null && user != null;
  bool get isClient => user?['role'] == 'client';
  bool get isManager => user?['role'] == 'admin' || user?['role'] == 'manager';

  Future<void> init() async {
    try {
      baseUrl = await _storage.read(key: 'server') ?? kDefaultServer;
      token = await _storage.read(key: 'token');
    } catch (_) {}
    api = Api(baseUrl: baseUrl, token: token, onUnauthorized: _expired);
    startupError = null;
    if (token != null) {
      try {
        user = (await api.get('me'))['user'] as Json;
        await refreshTimer();
      } on ApiException catch (e) {
        if (e.status != 401) startupError = e.message;
      }
    }
    ready = true;
    notifyListeners();
  }

  Future<void> login(String server, String email, String password) async {
    final base = server.trim().replaceAll(RegExp(r'/+$'), '');
    final a = Api(baseUrl: base, onUnauthorized: _expired);
    final r = await a.post('auth/login', {'email': email.trim(), 'password': password, 'device_name': 'ProjectHub app'});
    token = r['token'] as String;
    user = r['user'] as Json;
    baseUrl = base;
    api = Api(baseUrl: base, token: token, onUnauthorized: _expired);
    try {
      await _storage.write(key: 'server', value: base);
      await _storage.write(key: 'token', value: token);
    } catch (_) {}
    await refreshTimer();
    notifyListeners();
  }

  Future<void> logout() async {
    try {
      await api.post('auth/logout');
    } catch (_) {}
    await _clear();
  }

  void _expired() {
    _clear();
  }

  Future<void> _clear() async {
    token = null;
    user = null;
    timer = null;
    api.token = null;
    try {
      await _storage.delete(key: 'token');
    } catch (_) {}
    notifyListeners();
  }

  Future<void> refreshTimer() async {
    if (isClient) return;
    try {
      timer = (await api.get('timer'))['timer'] as Json?;
    } on ApiException {
      timer = null;
    }
    notifyListeners();
  }

  Future<void> startTimer(int projectId, {int? taskId, String? notes}) async {
    timer = (await api.post('timer/start', {'project_id': projectId, if (taskId != null) 'task_id': taskId, if (notes != null && notes.isNotEmpty) 'notes': notes}))['timer'] as Json?;
    notifyListeners();
  }

  Future<Json> stopTimer() async {
    final r = await api.post('timer/stop');
    timer = null;
    notifyListeners();
    return r['log'] as Json;
  }

  Future<void> discardTimer() async {
    await api.post('timer/discard');
    timer = null;
    notifyListeners();
  }
}
