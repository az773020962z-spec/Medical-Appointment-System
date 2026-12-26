import 'dart:convert';
import 'dart:ui' as ui;

import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:medical/features/authentication/presentation/patient_login_style.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  test('APP-02 bundles the Cairo font and its SIL license', () async {
    final fonts =
        jsonDecode(await rootBundle.loadString('FontManifest.json')) as List;
    final cairo = fonts.singleWhere((font) => font['family'] == 'Cairo');
    final path = cairo['fonts'].single['asset'] as String;
    final loader = FontLoader('Cairo')..addFont(rootBundle.load(path));
    await loader.load();
    expect(
      await rootBundle.loadString('assets/fonts/cairo/OFL.txt'),
      contains('SIL Open Font License, Version 1.1'),
    );
  });

  test('APP-02 logo decodes at the original Stitch dimensions', () async {
    final bytes = await rootBundle.load(PatientLoginStyle.logo);
    final codec = await ui.instantiateImageCodec(Uint8List.sublistView(bytes));
    addTearDown(codec.dispose);
    final frame = await codec.getNextFrame();
    addTearDown(frame.image.dispose);
    expect((frame.image.width, frame.image.height), (1536, 1024));
    expect(PatientLoginStyle.logoWidth, 144);
  });

  test(
    'APP-02 typography follows the approved size, line height and weight',
    () {
      for (final (style, size, line, weight) in [
        (PatientLoginStyle.title, 26, 34, ui.FontWeight.w700),
        (PatientLoginStyle.description, 16, 24, ui.FontWeight.w600),
        (PatientLoginStyle.input, 14, 22, ui.FontWeight.w400),
        (PatientLoginStyle.helper, 13, 20, ui.FontWeight.w400),
        (PatientLoginStyle.button, 14, 20, ui.FontWeight.w600),
        (PatientLoginStyle.fieldLabel, 12, 18, ui.FontWeight.w600),
      ]) {
        expect(style.fontFamily, 'Cairo');
        expect(style.fontSize, size);
        expect(style.height! * size, closeTo(line, 0.001));
        expect(style.fontWeight, weight);
      }
    },
  );
}
