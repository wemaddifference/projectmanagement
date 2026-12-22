import 'package:flutter/material.dart';

const Color kBrand = Color(0xFF4F7CFF);
const Color kInk = Color(0xFF151A2B);

Color hex(String? v, [Color fallback = kBrand]) {
  if (v == null) return fallback;
  var s = v.replaceAll('#', '');
  if (s.length == 3) s = s.split('').map((c) => '$c$c').join();
  final n = int.tryParse(s, radix: 16);
  return (s.length == 6 && n != null) ? Color(0xFF000000 | n) : fallback;
}

const _months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

String fmtDate(String? iso) {
  if (iso == null || iso.length < 10) return '';
  final d = DateTime.tryParse(iso.substring(0, 10));
  if (d == null) return '';
  final now = DateTime.now();
  return '${_months[d.month - 1]} ${d.day}${d.year == now.year ? '' : ', ${d.year}'}';
}

String fmtMinutes(num? m) {
  final t = (m ?? 0).round();
  if (t <= 0) return '0m';
  final h = t ~/ 60, r = t % 60;
  return h == 0 ? '${r}m' : (r == 0 ? '${h}h' : '${h}h ${r}m');
}

String fmtElapsed(Duration d) {
  String two(int n) => n.toString().padLeft(2, '0');
  return '${two(d.inHours)}:${two(d.inMinutes % 60)}:${two(d.inSeconds % 60)}';
}

String fmtMoney(num? v) {
  final n = (v ?? 0).round().toString();
  final b = StringBuffer();
  for (var i = 0; i < n.length; i++) {
    if (i > 0 && (n.length - i) % 3 == 0) b.write(',');
    b.write(n[i]);
  }
  return b.toString();
}

String ymd(DateTime d) => '${d.year.toString().padLeft(4, '0')}-${d.month.toString().padLeft(2, '0')}-${d.day.toString().padLeft(2, '0')}';

String cap(String s) => s.isEmpty ? s : s[0].toUpperCase() + s.substring(1);

void toast(BuildContext c, String m) => ScaffoldMessenger.of(c)
  ..hideCurrentSnackBar()
  ..showSnackBar(SnackBar(content: Text(m), behavior: SnackBarBehavior.floating));
