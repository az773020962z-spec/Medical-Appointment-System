/// يطابق فراغات PCRE في قاعدة Laravel /\S/u، بما فيها U+180E.
/// يختلف عن فراغات Dart في U+0085 وU+180E وU+FEFF.
final _nonWhitespace = RegExp(
  r'[^\u0009-\u000D\u0020\u0085\u00A0\u1680\u180E\u2000-\u200A'
  r'\u2028\u2029\u202F\u205F\u3000]',
);

/// يفحص وجود محتوى فقط دون تغيير النص أو حساب طوله بعد حذف الفراغات.
bool hasPasswordContent(String raw) => _nonWhitespace.hasMatch(raw);
