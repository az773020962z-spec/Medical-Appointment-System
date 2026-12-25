import 'dart:convert';

/// Validate in memory without storing credentials in a state or changing them.
abstract final class PasswordChangeInput {
  static bool validCurrent(String value) =>
      value.isNotEmpty &&
      !value.contains('\u0000') &&
      value.runes.length <= 255;

  static bool validNew({required String current, required String next}) =>
      next != current &&
      !next.contains('\u0000') &&
      // Login's required rule rejects an entirely blank password.
      !RegExp(r'^[ \t\n\r\x0B]*$').hasMatch(next) &&
      next.runes.length >= 15 &&
      utf8.encode(next).length <= 72;

  static bool confirmed(String next, String confirmation) =>
      confirmation.isNotEmpty &&
      !confirmation.contains('\u0000') &&
      next == confirmation;
}
