import 'dart:convert';

enum Strength { empty, weak, fair, strong, veryStrong }

/// تقدير إرشادي فقط. لا تحتوي النتيجة على النص، ولا تدخل في قرار قبول الطلب.
typedef StrengthAdvice = ({Strength level, String tip, String? limit});

final _common = RegExp(
  r'password|passphrase|letmein|welcome|iloveyou|qwerty|asdfgh|admin|sunshine|football|monkey|changeme|trustnoone|correcthorsebatterystaple|mawaeedi|كلمةالمرور|كلمهالمرور|كلمةالسر|مواعيدي|بسماللهالرحمنالرحيم|الحمدللهربالعالمين|السلامعليكم|احبك|لاالهالاالله',
);

/// ننشئ نسخة للمقارنة فقط حتى لا يرفع التشكيل والتطويل أو اختلاف شكل الأرقام التقييم.
String _forComparison(String raw) => raw
    .toLowerCase()
    .replaceAll(RegExp(r'[\u0640\u064B-\u065F\u0670\u200B-\u200F\uFE0F]'), '')
    .replaceAll(RegExp('[أإآٱ]'), 'ا')
    .replaceAllMapped(
      RegExp('[٠-٩۰-۹]'),
      (m) => (m[0]!.codeUnitAt(0) & 15).toString(),
    );

/// نبحث عن ستة مفاتيح متتابعة في الاتجاهين، بما فيها مسارات الأعمدة.
bool _keyboardRun(String compact) {
  const rows = [
    'qwertyuiop',
    '1qaz2wsx3edc4rfv5tgb6yhn7ujm8ik9ol0p',
    '1q2w3e4r5t6y7u8i9o0p',
    'asdfghjkl',
    'zxcvbnm',
    'ابتثجحخدذرزسشصضطظعغفقكلمنهوي',
    'ضصثقفغعهخحجد',
    'شسيبلاتنمكط',
  ];
  for (final row in rows) {
    for (var start = 0; start + 6 <= row.length; start++) {
      final part = row.substring(start, start + 6);
      if (compact.contains(part) ||
          compact.contains(part.split('').reversed.join())) {
        return true;
      }
    }
  }
  return false;
}

final _letters = RegExp(r'\p{L}', unicode: true);
final _digits = RegExp(r'\p{N}', unicode: true);
final _separators = RegExp(r'[^\p{L}\p{N}]+', unicode: true);

/// نكشف التكرار حتى مع لاحقة قصيرة، ونجمع أطوال السلاسل المتصاعدة والهابطة.
bool _predictable(List<int> runes) {
  final n = runes.length;
  if (n < 4) return false;

  for (var width = 1; width <= n ~/ 2; width++) {
    var i = width;
    while (i < n && runes[i] == runes[i % width]) {
      i++;
    }
    if (i == n || (i >= 2 * width && i >= 6 && i * 4 >= n * 3)) return true;
  }
  var run = 1;
  var previous = 0;
  var predictable = 0;
  for (var i = 1; i < n; i++) {
    final delta = runes[i] - runes[i - 1];
    run = delta.abs() <= 1 ? (delta == previous ? run + 1 : 2) : 1;
    previous = delta;
    if (run == 4) predictable += 4;
    if (run > 4) predictable++;
  }
  return predictable * 2 >= n;
}

/// لا نحتسب سنة أو أرقامًا وزخارف عند الأطراف ككلمة مستقلة أو دليل تنوع.
final _edgePadding = RegExp(r'^[^\p{L}]+|[^\p{L}]+$', unicode: true);

/// نحسب حدود العقد من الأصل، ثم نقيّم الأنماط في نسخة منفصلة دون تعديل المدخل.
StrengthAdvice assessStrength(String raw) {
  if (raw.isEmpty) return (level: Strength.empty, tip: '', limit: null);
  // نتوقف مبكرًا عند لصق نص طويل لتجنّب تحليله مع كل ضغطة.
  if (raw.length > 72 || utf8.encode(raw).length > 72) {
    return (
      level: Strength.empty,
      tip: '',
      limit: 'تجاوزت 72 بايتًا. اختصر العبارة.',
    );
  }
  final n = raw.runes.length;
  final limit = n < 15 ? 'عدد المحارف: $n من 15.' : null;
  StrengthAdvice advice(Strength level, String tip) =>
      (level: level, tip: tip, limit: limit);
  final lower = _forComparison(raw);
  if (n < 4) return advice(Strength.weak, 'ابدأ بعبارة من كلمات غير مترابطة.');
  final folded = lower
      .replaceAll('@', 'a')
      .replaceAll('0', 'o')
      .replaceAll('4', 'a')
      .replaceAll('3', 'e')
      .replaceAll(r'$', 's')
      .replaceAll('5', 's')
      .replaceAll('1', 'i');
  final compact = lower.replaceAll(_separators, '');
  if (_common.hasMatch(compact) ||
      _common.hasMatch(folded.replaceAll(_separators, ''))) {
    return advice(Strength.weak, 'تجنّب الكلمات الشائعة واسم التطبيق.');
  }
  final base = lower.replaceAll(_edgePadding, '');
  final letters = base.replaceAll(RegExp(r'[^\p{L}]', unicode: true), '');
  final symbols = lower.replaceAll(RegExp(r'\s+'), '').runes.toList();
  final distinct = symbols.toSet().length;
  if (_keyboardRun(compact) ||
      (letters.runes.length >= 6 && _predictable(letters.runes.toList())) ||
      distinct < 5 ||
      distinct * 4 < symbols.length ||
      _predictable(symbols) ||
      _predictable(compact.runes.toList())) {
    return advice(Strength.weak, 'تجنّب التكرار والتسلسلات المتوقعة.');
  }
  if (n < 12 || symbols.length < 10) {
    return advice(Strength.weak, 'جرّب عبارة أطول من كلمات غير مترابطة.');
  }
  if (base.isNotEmpty && base != lower && base.runes.length < 12) {
    return advice(
      Strength.weak,
      'استبدل الأرقام والرموز الطرفية بكلمات غير متوقعة.',
    );
  }
  final words = lower
      .split(_separators)
      .where((w) => w.runes.length >= 3 && _letters.hasMatch(w))
      .toList();
  if (words.length >= 3 && words.toSet().length * 2 <= words.length) {
    return advice(Strength.weak, 'استخدم كلمات مختلفة بدل تكرار العبارة.');
  }
  final uniqueWords = words.toSet().length;
  final phrase = uniqueWords >= 4 && uniqueWords == words.length;
  final innerMix = _digits.hasMatch(base) || _separators.hasMatch(base);
  // لا تكفي كثرة الرموز أو اختلاف حالة الأحرف للانتقال إلى الدرجات العليا.
  if (n < 15 ||
      symbols.length < 13 ||
      distinct < 9 ||
      letters.runes.toSet().length < 6 ||
      (words.length >= 3 && uniqueWords < words.length) ||
      (!innerMix &&
          (base.runes.length < 19 || base.runes.toSet().length < 13))) {
    return advice(Strength.fair, 'أضف كلمة غير مرتبطة ببقية العبارة.');
  }
  if (distinct >= 13 &&
      ((phrase && n >= 20) ||
          (base.runes.length >= 22 &&
              innerMix &&
              words.length < 3 &&
              distinct >= 16))) {
    return advice(Strength.veryStrong, 'استخدمها لهذا الحساب فقط.');
  }
  return advice(Strength.strong, 'لتحسينها، أضف كلمة غير متوقعة.');
}
