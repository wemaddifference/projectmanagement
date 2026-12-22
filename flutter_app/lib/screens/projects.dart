import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../api.dart';
import '../state.dart';
import '../util.dart';
import '../widgets.dart';
import 'task_detail.dart';

class ProjectsTab extends StatelessWidget {
  const ProjectsTab({super.key});

  @override
  Widget build(BuildContext context) {
    final s = context.read<AppState>();
    return AsyncView<Json>(
      load: () => s.api.get('projects'),
      builder: (context, d, reload) {
        final ps = (d['projects'] as List).cast<Json>();
        if (ps.isEmpty) return ListView(children: const [Empty('No projects yet.', icon: Icons.folder_open)]);
        return ListView.separated(
          padding: const EdgeInsets.all(12),
          itemCount: ps.length,
          separatorBuilder: (_, __) => const SizedBox(height: 10),
          itemBuilder: (_, i) {
            final p = ps[i];
            final c = hex(p['color'] as String?);
            return Card(
              child: InkWell(
                borderRadius: BorderRadius.circular(14),
                onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => ProjectScreen(projectId: p['id'] as int, title: p['name'] as String))).then((_) => reload()),
                child: Padding(
                  padding: const EdgeInsets.all(14),
                  child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    Row(children: [
                      Container(width: 38, height: 38, alignment: Alignment.center, decoration: BoxDecoration(color: c.withValues(alpha: 0.15), borderRadius: BorderRadius.circular(10)), child: Text(p['key'] as String, style: TextStyle(color: c, fontWeight: FontWeight.w800, fontSize: 12))),
                      const SizedBox(width: 12),
                      Expanded(child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                        Text(p['name'] as String, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 16)),
                        Text('${p['open_tasks']} open tasks${p['end_date'] != null ? ' · due ${fmtDate(p['end_date'] as String?)}' : ''}', style: TextStyle(color: Colors.grey.shade600, fontSize: 12.5)),
                      ])),
                      Pill(p['status_label'] as String, color: p['status'] == 'active' ? const Color(0xFF2FA866) : Colors.blueGrey),
                    ]),
                    const SizedBox(height: 12),
                    Row(children: [
                      Expanded(child: ClipRRect(borderRadius: BorderRadius.circular(4), child: LinearProgressIndicator(value: ((p['progress'] as num?) ?? 0) / 100, minHeight: 6, color: c, backgroundColor: Colors.grey.shade200))),
                      const SizedBox(width: 10),
                      Text('${p['progress']}%', style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 12.5)),
                    ]),
                  ]),
                ),
              ),
            );
          },
        );
      },
    );
  }
}

class ProjectScreen extends StatefulWidget {
  const ProjectScreen({super.key, required this.projectId, required this.title});
  final int projectId;
  final String title;
  @override
  State<ProjectScreen> createState() => _ProjectScreenState();
}

class _ProjectScreenState extends State<ProjectScreen> {
  int _rev = 0;
  String _filter = 'open'; // open | all | mine | status:<id>
  Json? _project;

  Future<List<Json>> _load() async {
    final s = context.read<AppState>();
    final q = <String, String>{};
    if (_filter == 'open') q['show'] = 'open';
    if (_filter == 'mine') q['assignee'] = 'me';
    if (_filter.startsWith('status:')) q['status'] = _filter.substring(7);
    final r = await Future.wait([s.api.get('projects/${widget.projectId}'), s.api.get('projects/${widget.projectId}/tasks', query: q)]);
    _project = (r[0]['project'] as Json);
    if (mounted) setState(() {});
    return (r[1]['tasks'] as List).cast<Json>();
  }

  @override
  Widget build(BuildContext context) {
    final s = context.read<AppState>();
    final statuses = ((_project?['statuses'] as List?) ?? []).cast<Json>();
    final canEdit = _project?['can_contribute'] == true;
    Widget chip(String id, String label) => Padding(
          padding: const EdgeInsets.only(right: 8),
          child: ChoiceChip(label: Text(label), selected: _filter == id, onSelected: (_) => setState(() => _filter = id)),
        );
    return Scaffold(
      appBar: AppBar(title: Text(widget.title), actions: [
        if (!s.isClient && s.timer == null && canEdit)
          IconButton(
            tooltip: 'Start timer',
            icon: const Icon(Icons.timer_outlined),
            onPressed: () async {
              try {
                await s.startTimer(widget.projectId);
                if (context.mounted) toast(context, 'Timer started');
              } on ApiException catch (e) {
                if (context.mounted) toast(context, e.message);
              }
            },
          ),
      ]),
      floatingActionButton: canEdit
          ? FloatingActionButton.extended(
              onPressed: () async {
                final ok = await showTaskForm(context, _project!);
                if (ok == true) setState(() => _rev++);
              },
              icon: const Icon(Icons.add),
              label: const Text('Task'),
            )
          : null,
      body: Column(children: [
        SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          padding: const EdgeInsets.fromLTRB(12, 10, 12, 6),
          child: Row(children: [chip('open', 'Not done'), chip('all', 'All'), if (!s.isClient) chip('mine', 'Mine'), for (final st in statuses) chip('status:${st['id']}', st['name'] as String)]),
        ),
        if (_project != null)
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 2, 16, 6),
            child: Row(children: [
              Text('${_project!['task_closed']}/${_project!['task_total']} done', style: TextStyle(color: Colors.grey.shade600, fontSize: 12.5)),
              if ((_project!['overdue'] as int) > 0) ...[const SizedBox(width: 10), Pill('${_project!['overdue']} overdue', color: const Color(0xFFE5484D))],
            ]),
          ),
        Expanded(
          child: AsyncView<List<Json>>(
            key: ValueKey('$_filter-$_rev'),
            load: _load,
            builder: (context, tasks, reload) {
              if (tasks.isEmpty) return ListView(children: const [Empty('No tasks match.', icon: Icons.task_alt)]);
              return ListView.separated(
                padding: const EdgeInsets.only(bottom: 90),
                itemCount: tasks.length,
                separatorBuilder: (_, __) => const Divider(height: 1),
                itemBuilder: (_, i) {
                  final t = tasks[i];
                  return TaskTile(
                    task: t,
                    onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => TaskScreen(projectId: widget.projectId, taskId: t['id'] as int))).then((_) => reload()),
                    onToggle: canEdit
                        ? () async {
                            try {
                              await s.api.post('projects/${widget.projectId}/tasks/${t['id']}/toggle');
                              await reload();
                            } on ApiException catch (e) {
                              if (context.mounted) toast(context, e.message);
                            }
                          }
                        : null,
                  );
                },
              );
            },
          ),
        ),
      ]),
    );
  }
}
