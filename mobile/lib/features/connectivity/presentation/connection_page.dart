import 'package:flutter/material.dart';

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
