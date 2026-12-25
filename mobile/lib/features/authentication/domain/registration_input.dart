import 'dart:convert';

import 'package:medical/core/security/password_content.dart';

/// BE-02 accepts a local number in the form and an international number on the wire.
abstract final class RegistrationInput {
  static String? name(String input) {
    final value = input.trim();
    return value.isNotEmpty && value.runes.length <= 150 ? value : null;
  }

  static String? phone(String local) =>
      RegExp(r'^7[0-9]{8}$').hasMatch(local) ? '+967$local' : null;

  static bool validPassword(String raw) =>
      hasPasswordContent(raw) &&
      !raw.contains('\u0000') &&
      raw.runes.length >= 15 &&
      utf8.encode(raw).length <= 72;

  static bool matches(String password, String confirmation) =>
      password == confirmation;
}
