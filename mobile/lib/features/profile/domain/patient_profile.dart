/// الهاتف للعرض فقط وقد يغيب عند الاتصال بنسخة أقدم من الخادم.
final class PatientProfile {
  const PatientProfile({required this.id, required this.fullName, this.phone});

  final String id;
  final String fullName;
  final String? phone;

  /// يعيد الحفظ المعرّف والاسم فقط. نحتفظ بالهاتف عند تطابق الحسابين.
  PatientProfile? afterRename({
    required String accountId,
    required String savedName,
  }) {
    if (accountId != id || savedName.trim().isEmpty) return null;
    return PatientProfile(id: id, fullName: savedName, phone: phone);
  }
}

final class ProfileName {
  const ProfileName._(this.value);

  final String value;

  /// نزيل الفراغات الطرفية من الاسم ثم نحسب محارف Unicode وفق BE-03.
  static ProfileName? parse(String input) {
    final name = input.trim();
    if (name.isEmpty || name.runes.length > 150) return null;
    return ProfileName._(name);
  }
}
