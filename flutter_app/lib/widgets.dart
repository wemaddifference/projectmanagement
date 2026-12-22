import 'package:flutter/material.dart';

import 'api.dart';
import 'util.dart';

/// Loads data, shows a spinner / error with retry, and supports pull-to-refresh.
/// [builder] must return a scrollable (ListView) so pull-to-refresh works.
class AsyncView<T> extends StatefulWidget {
  const AsyncView({super.key, required this.load, required this.builder});
  final Future<T> Function() load;
  final Widget Function(BuildContext, T data, Future<void> Function() reload) builder;

  @override
  State<AsyncView<T>> createState() => AsyncViewState<T>();
}

class AsyncViewState<T> extends State<AsyncView<T>> {
  T? data;
  Object? error;
  bool loading = true;

  @override
  void initState() {
    super.initState();
    reload();
  }

  Future<void> reload() async {
    try {
      final d = await widget.load();
      if (!mounted) return;
      setState(() {
        data = d;
        error = null;
        loading = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        error = e;
        loading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    if (loading) return const Center(child: CircularProgressIndicator());
    if (data == null) {
      return ListView(children: [
        const SizedBox(height: 120),
        Icon(Icons.cloud_off, size: 48, color: Colors.grey.shade400),
        const SizedBox(height: 12),
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 32),
          child: Text(error is ApiException ? (error as ApiException).message : 'Something went wrong.', textAlign: TextAlign.center),
        ),
        const SizedBox(height: 12),
        Center(
          child: FilledButton.tonal(
            onPressed: () {
              setState(() => loading = true);
              reload();
            },
            child: const Text('Try again'),
          ),
        ),
      ]);
    }
    return RefreshIndicator(onRefresh: reload, child: widget.builder(context, data as T, reload));
  }
}

class Avatar extends StatelessWidget {
  const Avatar(this.person, {super.key, this.size = 26});
  final Json? person;
  final double size;
  @override
  Widget build(BuildContext context) {
    final p = person;
    return CircleAvatar(
      radius: size / 2,
      backgroundColor: hex(p?['color'] as String?),
      child: Text((p?['initials'] ?? '?').toString(), style: TextStyle(color: Colors.white, fontSize: size * 0.38, fontWeight: FontWeight.w700)),
    );
  }
}

class Pill extends StatelessWidget {
  const Pill(this.text, {super.key, this.color = Colors.blueGrey});
  final String text;
  final Color color;
  @override
  Widget build(BuildContext context) => Container(
        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
        decoration: BoxDecoration(color: color.withValues(alpha: 0.14), borderRadius: BorderRadius.circular(20)),
        child: Text(text, style: TextStyle(color: color, fontSize: 11.5, fontWeight: FontWeight.w600)),
      );
}

class Empty extends StatelessWidget {
  const Empty(this.text, {super.key, this.icon = Icons.inbox_outlined});
  final String text;
  final IconData icon;
  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.all(40),
        child: Column(children: [Icon(icon, size: 44, color: Colors.grey.shade400), const SizedBox(height: 10), Text(text, style: TextStyle(color: Colors.grey.shade600), textAlign: TextAlign.center)]),
      );
}

class SectionTitle extends StatelessWidget {
  const SectionTitle(this.text, {super.key, this.trailing});
  final String text;
  final Widget? trailing;
  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.fromLTRB(16, 18, 16, 6),
        child: Row(children: [Expanded(child: Text(text, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700))), if (trailing != null) trailing!]),
      );
}

PriorityVisual priorityVisual(String? p) {
  switch (p) {
    case 'high':
      return const PriorityVisual('High', Color(0xFFE5484D));
    case 'medium':
      return const PriorityVisual('Medium', Color(0xFFF5A524));
    case 'low':
      return const PriorityVisual('Low', Color(0xFF2FA866));
    default:
      return const PriorityVisual('', Colors.grey);
  }
}

class PriorityVisual {
  const PriorityVisual(this.label, this.color);
  final String label;
  final Color color;
}

class TaskTile extends StatelessWidget {
  const TaskTile({super.key, required this.task, required this.onTap, this.onToggle, this.showProject = false});
  final Json task;
  final VoidCallback onTap;
  final VoidCallback? onToggle;
  final bool showProject;

  @override
  Widget build(BuildContext context) {
    final closed = task['is_closed'] == true;
    final overdue = task['is_overdue'] == true;
    final pr = priorityVisual(task['priority'] as String?);
    final assignees = (task['assignees'] as List? ?? []).cast<Json>();
    return ListTile(
      onTap: onTap,
      leading: onToggle == null
          ? null
          : Checkbox(value: closed, onChanged: (_) => onToggle!(), shape: const CircleBorder()),
      title: Text(task['name'] as String, maxLines: 2, overflow: TextOverflow.ellipsis, style: TextStyle(decoration: closed ? TextDecoration.lineThrough : null, color: closed ? Colors.grey : null, fontWeight: FontWeight.w600)),
      subtitle: Padding(
        padding: const EdgeInsets.only(top: 4),
        child: Wrap(spacing: 8, runSpacing: 4, crossAxisAlignment: WrapCrossAlignment.center, children: [
          Text(task['key'] as String, style: const TextStyle(fontSize: 12, color: Colors.grey)),
          if (showProject && task['project'] != null) Pill((task['project'] as Json)['name'] as String, color: hex((task['project'] as Json)['color'] as String?)),
          if (task['status'] != null) Pill((task['status'] as Json)['name'] as String, color: hex((task['status'] as Json)['color'] as String?)),
          if (pr.label.isNotEmpty) Pill(pr.label, color: pr.color),
          if (task['due_date'] != null)
            Text(fmtDate(task['due_date'] as String?), style: TextStyle(fontSize: 12, color: overdue ? const Color(0xFFE5484D) : Colors.grey.shade600, fontWeight: overdue ? FontWeight.w700 : null)),
        ]),
      ),
      trailing: assignees.isEmpty ? null : Avatar(assignees.first),
    );
  }
}
