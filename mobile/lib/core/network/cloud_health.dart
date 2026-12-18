import 'dart:async';
import 'dart:io';

import 'package:flutter/foundation.dart';

Future<bool> checkCloudConnection() async {
  const address = String.fromEnvironment(
    'CLOUD_BASE_URL',
    defaultValue: kDebugMode ? 'http://10.0.2.2:8001' : '',
  );
  final base = Uri.tryParse(address);
  if (base == null ||
      base.host.isEmpty ||
      !(base.scheme == 'https' || (kDebugMode && base.scheme == 'http'))) {
    return false;
  }
  const limit = Duration(seconds: 8);
  final client = HttpClient()..connectionTimeout = limit;
  try {
    final request = await client.getUrl(base.resolve('/up')).timeout(limit);
    request.followRedirects = false;
    final response = await request.close().timeout(limit);
    await response.drain<void>().timeout(limit);
    return response.statusCode == HttpStatus.ok;
  } on Exception {
    return false;
  } finally {
    client.close(force: true);
  }
}
