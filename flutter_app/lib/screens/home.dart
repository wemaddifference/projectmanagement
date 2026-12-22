import 'dart:async';

import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../api.dart';
import '../state.dart';
import '../util.dart';
import '../widgets.dart';
import 'crm.dart';
import 'my_work.dart';
import 'notifications.dart';
import 'projects.dart';
import 'task_detail.dart';

class HomeShell extends StatefulWidget {
  const HomeShell({super.key});
  @override
  State<HomeShell> createState() => _HomeShellState();
}

class _HomeShellState extends State<HomeShell> {
  int _i = 0;

  @override
  Widget build(BuildContext context) {
    final s = context.watch<AppState>();
    final tabs = <_Tab>[
      _Tab('Home', Icons.home_outlined, Icons.home, const DashboardTab()),
      _Tab('My Work', Icons.check_circle_outline, Icons.check_circle, const MyWorkTab()),
      _Tab('Projects', Icons.folder_outlined, Icons.folder, const ProjectsTab()),
      if (!s.isClient) _Tab('CRM', Icons.business_center_outlined, Icons.business_center, const CrmTab()),
      _Tab('Alerts', Icons.notifications_outlined, Icons.notifications, const NotificationsTab()),
    ];
    final idx = _i.clamp(0, tabs.length - 1);
    return Scaffold(
      appBar: AppBar(
        title: Text(tabs[idx].label, style: const TextStyle(fontWeight: FontWeight.w800)),
        actions: [
          PopupMenuButton<String>(
            icon: Avatar(s.user, size: 32),
            onSelected: (v) async {
              if (v == 'out') {
                final ok = await showDialog<bool>(
                  context: context,
                  builder: (c) => AlertDialog(title: const Text('Sign out?'), actions: [TextButton(onPressed: () => Navigator.pop(c, false), child: const Text('Cancel')), FilledButton(onPressed: () => Navigator.pop(c, true), child: const Text('Sign out'))]),
                );
                if (ok == true) await s.logout();
              }
            },
            itemBuilder: (_) => [
              PopupMenuItem(enabled: false, child: Text('${s.user!['name']}\n${s.user!['email']}\n${s.user!['role_label']}', style: const TextStyle(fontSize: 13))),
              const PopupMenuDivider(),
              const PopupMenuItem(value: 'out', child: ListTile(leading: Icon(Icons.logout), title: Text('Sign out'), contentPadding: EdgeInsets.zero)),
            ],
          ),
          const SizedBox(width: 8),
        ],
      ),
      body: Column(children: [
        if (s.timer != null) const TimerBanner(),
        Expanded(child: IndexedStack(index: idx, children: [for (final t in tabs) t.page])),
      ]),
      bottomNavigationBar: NavigationBar(
        selectedIndex: idx,
        onDestinationSelected: (v) => setState(() => _i = v),
        destinations: [for (final t in tabs) NavigationDestination(icon: Icon(t.icon), selectedIcon: Icon(t.activeIcon), label: t.label)],
      ),
    );
  }
}

class _Tab {
  _Tab(this.label, this.icon, this.activeIcon, this.page);
  final String label;
  final IconData icon, activeIcon;
  final Widget page;
}

/// Shows the running timer with a live clock and stop button.
class TimerBanner extends StatefulWidget {
  const TimerBanner({super.key});
  @override
  State<TimerBanner> createState() => _TimerBannerState();
}

class _TimerBannerState extends State<TimerBanner> {
  Timer? _t;
  bool _busy = false;

  @override
  void initState() {
    super.initState();
    _t = Timer.periodic(const Duration(seconds: 1), (_) => mounted ? setState(() {}) : null);
  }

  @override
  void dispose() {
    _t?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final s = context.watch<AppState>();
    final t = s.timer;
    if (t == null) return const SizedBox.shrink();
    final started = DateTime.tryParse(t['started_at'] as String)?.toLocal() ?? DateTime.now();
    final el = DateTime.now().difference(started);
    final task = t['task'] as Json?;
    return Material(
      color: kInk,
      child: SafeArea(
        top: false,
        bottom: false,
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
          child: Row(children: [
            const Icon(Icons.timer_outlined, color: Colors.white70, size: 20),
            const SizedBox(width: 10),
            Text(fmtElapsed(el.isNegative ? Duration.zero : el), style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w800, fontFeatures: [FontFeature.tabularFigures()])),
            const SizedBox(width: 10),
            Expanded(child: Text(task != null ? task['name'] as String : (t['project'] as Json)['name'] as String, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(color: Colors.white70, fontSize: 13))),
            TextButton.icon(
              onPressed: _busy
                  ? null
                  : () async {
                      setState(() => _busy = true);
                      try {
                        final log = await s.stopTimer();
                        if (context.mounted) toast(context, 'Logged ${fmtMinutes(log['minutes'] as num)}');
                      } on ApiException catch (e) {
                        if (context.mounted) toast(context, e.message);
                      } finally {
                        if (mounted) setState(() => _busy = false);
                      }
                    },
              icon: const Icon(Icons.stop_circle_outlined, color: Color(0xFFFF8A8A)),
              label: const Text('Stop', style: TextStyle(color: Color(0xFFFF8A8A))),
            ),
          ]),
        ),
      ),
    );
  }
}

class DashboardTab extends StatelessWidget {
  const DashboardTab({super.key});

  @override
  Widget build(BuildContext context) {
    final s = context.read<AppState>();
    return AsyncView<Json>(
      load: () => s.api.get('dashboard'),
      builder: (context, d, reload) {
        final st = d['stats'] as Json;
        final tasks = (d['my_tasks'] as List).cast<Json>();
        final miles = (d['milestones'] as List).cast<Json>();
        Widget stat(String label, Object value, IconData icon, Color c) => Expanded(
              child: Card(
                child: Padding(
                  padding: const EdgeInsets.all(12),
                  child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    Icon(icon, color: c, size: 22),
                    const SizedBox(height: 8),
                    Text('$value', style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w800)),
                    Text(label, style: TextStyle(fontSize: 12, color: Colors.grey.shade600)),
                  ]),
                ),
              ),
            );
        return ListView(padding: const EdgeInsets.only(bottom: 24), children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 0),
            child: Text('Hi, ${(s.user!['name'] as String).split(' ').first} 👋', style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800)),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 0),
            child: Row(children: [
              stat('Active projects', st['projects'], Icons.folder_open, kBrand),
              const SizedBox(width: 10),
              stat('My open tasks', st['my_open_tasks'], Icons.check_circle_outline, const Color(0xFF2FA866)),
            ]),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 10, 16, 0),
            child: Row(children: [
              stat('Overdue', st['overdue'], Icons.warning_amber_rounded, const Color(0xFFE5484D)),
              const SizedBox(width: 10),
              if (s.isClient) stat('Milestones', miles.length, Icons.flag_outlined, const Color(0xFF7C5CFF)) else stat('Hours this week', st['week_hours'], Icons.schedule, const Color(0xFF7C5CFF)),
            ]),
          ),
          const SectionTitle('Due soon for you'),
          if (tasks.isEmpty) const Empty('Nothing assigned to you right now.', icon: Icons.celebration_outlined),
          for (final t in tasks)
            Column(children: [
              TaskTile(task: t, showProject: true, onTap: () => openTask(context, t, onChanged: reload)),
              const Divider(height: 1),
            ]),
          if (miles.isNotEmpty) ...[
            const SectionTitle('Upcoming milestones'),
            for (final m in miles)
              ListTile(
                leading: const Icon(Icons.flag_outlined, color: Color(0xFF7C5CFF)),
                title: Text(m['name'] as String),
                subtitle: Text('${(m['project'] as Json)['name']}'),
                trailing: Text(fmtDate(m['end_date'] as String?), style: const TextStyle(fontSize: 12, color: Colors.grey)),
              ),
          ],
        ]);
      },
    );
  }
}
