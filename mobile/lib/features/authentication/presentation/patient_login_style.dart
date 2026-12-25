import 'package:flutter/material.dart';

/// APP-02 only. See docs/08-ui-ux/Patient-App.md, D02–D03.
abstract final class PatientLoginStyle {
  static const logo = 'assets/images/mawaeedi_logo.png';
  static const logoWidth = 144.0;

  static const primary = Color(0xFF0D9488);
  static const primaryDark = Color(0xFF006A61);
  static const deepNavy = Color(0xFF0F172A);
  static const background = Color(0xFFF8FAFC);
  static const surface = Color(0xFFFFFFFF);
  static const secondaryText = Color(0xFF64748B);
  static const border = Color(0xFFCBD5E1);
  static const borderSubtle = Color(0xFFE2E8F0);
  static const error = Color(0xFFDC2626);
  static const errorContainer = Color(0xFFFEF2F2);
  static const warning = Color(0xFFD97706);
  static const success = Color(0xFF16A34A);

  static const fontFamily = 'Cairo';

  // Flutter expresses line height as a multiple of the font size.
  static const title = TextStyle(
    fontFamily: fontFamily,
    fontSize: 26,
    height: 34 / 26,
    fontWeight: FontWeight.w700,
  );
  static const description = TextStyle(
    fontFamily: fontFamily,
    fontSize: 16,
    height: 24 / 16,
    fontWeight: FontWeight.w600,
  );
  static const input = TextStyle(
    fontFamily: fontFamily,
    fontSize: 14,
    height: 22 / 14,
    fontWeight: FontWeight.w400,
  );
  static const helper = TextStyle(
    fontFamily: fontFamily,
    fontSize: 13,
    height: 20 / 13,
    fontWeight: FontWeight.w400,
  );
  static const button = TextStyle(
    fontFamily: fontFamily,
    fontSize: 14,
    height: 20 / 14,
    fontWeight: FontWeight.w600,
  );
  static const fieldLabel = TextStyle(
    fontFamily: fontFamily,
    fontSize: 12,
    height: 18 / 12,
    fontWeight: FontWeight.w600,
  );
}
