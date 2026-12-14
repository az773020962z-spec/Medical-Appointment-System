import 'dart:io';

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:medical/main.dart' show MyApp;

// Android development entry point. Run against the loopback-only CLOUD server.
Future<void> main() async {
  runApp(const MyApp());
  if (!kDebugMode) return;

  const port = int.fromEnvironment('CLOUD_PROBE_PORT', defaultValue: 18081);
  const host = String.fromEnvironment(
    'CLOUD_PROBE_HOST',
    defaultValue: '10.0.2.2',
  );
  final uri = Uri.http('$host:$port', '/up');
  final client = HttpClient()..connectionTimeout = const Duration(seconds: 10);
  try {
    final request = await client.getUrl(uri);
    request.followRedirects = false;
    final response = await request.close().timeout(const Duration(seconds: 10));
    await response.drain<void>().timeout(const Duration(seconds: 10));
    debugPrint('CLOUD_HEALTH $uri HTTP ${response.statusCode}');
  } on Exception catch (error) {
    debugPrint('CLOUD_HEALTH $uri FAILED ${error.runtimeType}');
  } finally {
    client.close(force: true);
  }
}
