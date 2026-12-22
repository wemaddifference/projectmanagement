import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../api.dart';
import '../state.dart';
import '../util.dart';
import '../widgets.dart';

class NotificationsTab extends StatelessWidget {
  const NotificationsTab({super.key});

  IconData _icon(String? n) {
    switch (n) {
      case 'message':
        return Icons.chat_bubble_outline;
      case 'check':
        return Icons.check_circle_outline;
      case 'clock':
        return Icons.schedule;
      case 'user':
        return Icons.person_outline;
      default:
        return Icons.notifications_none;
    }
  }

  String _ago(String iso) {
    final d = DateTime.tryParse(iso)?.toLocal();
    if (d == null) return '';
    final diff = DateTime.now().difference(d);
    if (diff.inMinutes < 1) return 'just now';
    if (diff.inMinutes < 60) return '${diff.inMinutes}m ago';
    if (diff.inHours < 24) return '${diff.inHours}h ago';
    return fmtDate(iso);
  }

  @override
  Widget build(BuildContext context) {
    final s = context.read<AppState>();
    return AsyncView<Json>(
      load: () => s.api.get('notifications'),
      builder: (context, d, reload) {
        final items = (d['items'] as List).cast<Map<String, dynamic>>();
        return ListView(children: [
          if ((d['unread'] as int) > 0)
            Align(alignment: Alignment.centerRight, child: TextButton(onPressed: () async { await s.api.post('notifications/read-all'); await reload(); }, child: const Text('Mark all as read'))),
          if (items.isEmpty) const Empty("You're all caught up.", icon: Icons.notifications_none),
          for (final n in items)
            Column(children: [
              ListTile(
                tileColor: n['read'] == true ? null : const Color(0xFFEEF3FF),
                leading: Icon(_icon(n['icon'] as String?), color: kBrand),
                title: Text(n['message'] as String, style: TextStyle(fontWeight: n['read'] == true ? FontWeight.w400 : FontWeight.w600)),
                subtitle: Text(_ago(n['created_at'] as String)),
              ),
              const Divider(height: 1),
            ]),
        ]);
      },
    );
  }
}


