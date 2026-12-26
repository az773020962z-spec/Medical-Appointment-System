import 'package:flutter/material.dart';

import '../core/network/cloud_health.dart';
import '../features/authentication/domain/patient_auth_repository.dart';
import '../features/connectivity/presentation/connection_page.dart';
import 'patient_session_entry.dart';

// Keep the existing public imports available to the current entrypoint and tests.
export '../core/network/cloud_health.dart' show checkCloudConnection;
export '../features/connectivity/presentation/connection_page.dart'
    show ConnectionPage;

class MyApp extends StatelessWidget {
  const MyApp({
    super.key,
    this.checkConnection = checkCloudConnection,
    this.sessions,
  });
  final PatientSessionRepository? sessions;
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
              PatientSessionEntry(repository: sessions),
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
