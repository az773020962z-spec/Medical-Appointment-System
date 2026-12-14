import 'dart:async';
import 'dart:io';

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';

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

class MyApp extends StatelessWidget {
  const MyApp({super.key, this.checkConnection = checkCloudConnection});
  final Future<bool> Function() checkConnection;

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'المركز الطبي',
      theme: ThemeData(
        colorScheme: ColorScheme.fromSeed(seedColor: const Color(0xff0f766e)),
        scaffoldBackgroundColor: const Color(0xfff8fafc),
      ),
      builder: (context, child) =>
          Directionality(textDirection: TextDirection.rtl, child: child!),
      home: Scaffold(
        appBar: AppBar(title: const Text('المركز الطبي')),
        body: Builder(
          builder: (context) => ListView(
            padding: const EdgeInsets.all(24),
            children: [
              Text(
                'تطبيق المرضى',
                style: Theme.of(context).textTheme.headlineMedium,
              ),
              const SizedBox(height: 16),
              Card(
                child: ListTile(
                  leading: const Icon(Icons.cloud_outlined),
                  title: const Text('اتصال المركز'),
                  subtitle: const Text('التحقق من توفر خدمة المواعيد'),
                  trailing: const Icon(Icons.arrow_back_ios_new, size: 18),
                  onTap: () => Navigator.push(
                    context,
                    MaterialPageRoute<void>(
                      builder: (_) =>
                          ConnectionPage(checkConnection: checkConnection),
                    ),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class ConnectionPage extends StatefulWidget {
  const ConnectionPage({super.key, required this.checkConnection});
  final Future<bool> Function() checkConnection;

  @override
  State<ConnectionPage> createState() => _ConnectionPageState();
}

class _ConnectionPageState extends State<ConnectionPage> {
  late Future<bool> result;

  @override
  void initState() {
    super.initState();
    result = widget.checkConnection();
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: const Text('اتصال المركز')),
    body: ListView(
      padding: const EdgeInsets.all(24),
      children: [
        FutureBuilder<bool>(
          future: result,
          builder: (context, state) {
            if (state.connectionState != ConnectionState.done) {
              return const Column(
                children: [
                  CircularProgressIndicator(),
                  SizedBox(height: 16),
                  Text('جارٍ فحص الاتصال…'),
                ],
              );
            }
            final online = state.data == true;
            return Column(
              children: [
                Icon(
                  online ? Icons.cloud_done_outlined : Icons.cloud_off_outlined,
                  size: 48,
                ),
                const SizedBox(height: 16),
                Text(
                  online ? 'خادم المركز متصل' : 'تعذّر الاتصال بخادم المركز',
                ),
                const SizedBox(height: 16),
                FilledButton(
                  onPressed: () => setState(() {
                    result = widget.checkConnection();
                  }),
                  child: Text(online ? 'تحديث الحالة' : 'إعادة المحاولة'),
                ),
              ],
            );
          },
        ),
      ],
    ),
  );
}
