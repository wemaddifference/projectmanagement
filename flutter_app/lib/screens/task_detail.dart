import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../api.dart';
import '../state.dart';
import '../util.dart';
import '../widgets.dart';

/// Opens a task from a list that only knows the task summary (it carries its project).
Future<void> openTask(BuildContext context, Json task, {Future<void> Function()? onChanged}) async {
  final pid = (task['project'] as Json)['id'] as int;
  await Navigator.push(context, MaterialPageRoute(builder: (_) => TaskScreen(projectId: pid, taskId: task['id'] as int)));
  await onChanged?.call();
}

class TaskScreen extends StatefulWidget {
  const TaskScreen({super.key, required this.projectId, required this.taskId});
  final int projectId, taskId;
  @override
  State<TaskScreen> createState() => _TaskScreenState();
}

class _TaskScreenState extends State<TaskScreen> {
  int _rev = 0;
  final _comment = TextEditingController();
  bool _sending = false;
  Json? _project;

  AppState get _s => context.read<AppState>();

  Future<Json> _load() async {
    final r = await Future.wait([_s.api.get('projects/${widget.projectId}/tasks/${widget.taskId}'), _s.api.get('projects/${widget.projectId}')]);
    final first = _project == null;
    _project = r[1]['project'] as Json;
    if (first && mounted) setState(() {});
    return r[0]['task'] as Json;
  }

  void _refresh() => setState(() => _rev++);

  Future<void> _run(Future<void> Function() f) async {
    try {
      await f();
    } on ApiException catch (e) {
      if (mounted) toast(context, e.message);
    }
  }

  Future<void> _sendComment() async {
    final body = _comment.text.trim();
    if (body.isEmpty) return;
    setState(() => _sending = true);
    await _run(() async {
      await _s.api.post('comments', {'type': 'task', 'id': widget.taskId, 'body': body});
      _comment.clear();
      _refresh();
    });
    if (mounted) setState(() => _sending = false);
  }

  @override
  Widget build(BuildContext context) {
    final s = context.watch<AppState>();
    return Scaffold(
      appBar: AppBar(title: const Text('Task')),
      body: AsyncView<Json>(
        key: ValueKey(_rev),
        load: _load,
        builder: (context, t, reload) {
          final canEdit = t['can_edit'] == true;
          final closed = t['is_closed'] == true;
          final statuses = ((_project?['statuses'] as List?) ?? []).cast<Json>();
          final subs = (t['subtasks'] as List).cast<Json>();
          final comments = (t['comments'] as List).cast<Json>();
          final logs = (t['time_logs'] as List).cast<Json>();
          final blocked = (t['blocked_by'] as List).cast<Json>().where((b) => b['is_closed'] != true).toList();
          final assignees = (t['assignees'] as List).cast<Json>();
          final tags = (t['tags'] as List).cast<String>();
          final pr = priorityVisual(t['priority'] as String?);
          final statusId = (t['status'] as Json?)?['id'];

          Widget row(IconData i, String label, Widget v) => Padding(
                padding: const EdgeInsets.symmetric(vertical: 7),
                child: Row(children: [Icon(i, size: 18, color: Colors.grey), const SizedBox(width: 10), SizedBox(width: 86, child: Text(label, style: TextStyle(color: Colors.grey.shade600, fontSize: 13))), Expanded(child: v)]),
              );

          return ListView(padding: const EdgeInsets.only(bottom: 24), children: [
            Container(
              color: Colors.white,
              padding: const EdgeInsets.all(16),
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text(t['key'] as String, style: const TextStyle(color: Colors.grey, fontSize: 12.5, fontWeight: FontWeight.w600)),
                const SizedBox(height: 4),
                Text(t['name'] as String, style: TextStyle(fontSize: 20, fontWeight: FontWeight.w800, decoration: closed ? TextDecoration.lineThrough : null)),
                if (blocked.isNotEmpty)
                  Padding(padding: const EdgeInsets.only(top: 10), child: Row(children: [const Icon(Icons.lock_outline, size: 16, color: Color(0xFFE5484D)), const SizedBox(width: 6), Expanded(child: Text('Blocked by: ${blocked.map((b) => b['name']).join(', ')}', style: const TextStyle(color: Color(0xFFE5484D), fontSize: 13)))])),
                const SizedBox(height: 12),
                if (canEdit)
                  Row(children: [
                    Expanded(
                      child: FilledButton.icon(
                        onPressed: () => _run(() async {
                          await s.api.post('projects/${widget.projectId}/tasks/${widget.taskId}/toggle');
                          _refresh();
                        }),
                        icon: Icon(closed ? Icons.undo : Icons.check),
                        label: Text(closed ? 'Reopen' : 'Mark complete'),
                        style: closed ? FilledButton.styleFrom(backgroundColor: Colors.blueGrey) : null,
                      ),
                    ),
                    const SizedBox(width: 8),
                    IconButton.outlined(
                      tooltip: 'Edit',
                      onPressed: () async {
                        final ok = await showTaskForm(context, _project!, task: t);
                        if (ok == true) _refresh();
                      },
                      icon: const Icon(Icons.edit_outlined),
                    ),
                    IconButton.outlined(
                      tooltip: 'Delete',
                      onPressed: () async {
                        final ok = await showDialog<bool>(
                          context: context,
                          builder: (c) => AlertDialog(title: const Text('Delete this task?'), content: const Text('This also removes its subtasks and comments.'), actions: [TextButton(onPressed: () => Navigator.pop(c, false), child: const Text('Cancel')), FilledButton(onPressed: () => Navigator.pop(c, true), child: const Text('Delete'))]),
                        );
                        if (ok == true) {
                          await _run(() async {
                            await s.api.delete('projects/${widget.projectId}/tasks/${widget.taskId}');
                            if (context.mounted) Navigator.pop(context);
                          });
                        }
                      },
                      icon: const Icon(Icons.delete_outline, color: Color(0xFFE5484D)),
                    ),
                  ]),
              ]),
            ),
            const SizedBox(height: 8),
            Container(
              color: Colors.white,
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
              child: Column(children: [
                row(Icons.folder_outlined, 'Project', Text((t['project'] as Json?)?['name']?.toString() ?? (_project?['name'] as String? ?? ''))),
                row(
                  Icons.flag_outlined,
                  'Status',
                  canEdit && statuses.isNotEmpty
                      ? DropdownButton<int>(
                          value: statuses.any((x) => x['id'] == statusId) ? statusId as int : null,
                          isDense: true,
                          underline: const SizedBox.shrink(),
                          items: [for (final st in statuses) DropdownMenuItem(value: st['id'] as int, child: Text(st['name'] as String))],
                          onChanged: (v) => v == null ? null : _run(() async {
                            await s.api.put('projects/${widget.projectId}/tasks/${widget.taskId}', {'status_id': v});
                            _refresh();
                          }),
                        )
                      : Align(alignment: Alignment.centerLeft, child: Pill((t['status'] as Json?)?['name']?.toString() ?? '—', color: hex((t['status'] as Json?)?['color'] as String?))),
                ),
                row(Icons.priority_high, 'Priority', Align(alignment: Alignment.centerLeft, child: pr.label.isEmpty ? const Text('None') : Pill(pr.label, color: pr.color))),
                row(Icons.event_outlined, 'Due', Text(t['due_date'] == null ? '—' : fmtDate(t['due_date'] as String?), style: TextStyle(color: t['is_overdue'] == true ? const Color(0xFFE5484D) : null, fontWeight: t['is_overdue'] == true ? FontWeight.w700 : null))),
                row(Icons.people_outline, 'Assignees', assignees.isEmpty ? const Text('Unassigned') : Wrap(spacing: 10, runSpacing: 4, children: [for (final a in assignees) Row(mainAxisSize: MainAxisSize.min, children: [Avatar(a, size: 22), const SizedBox(width: 5), Text(a['name'] as String)])])),
                if (t['list'] != null) row(Icons.view_list_outlined, 'List', Text((t['list'] as Json)['name'] as String)),
                if (!s.isClient) row(Icons.schedule, 'Time', Text('${fmtMinutes(t['logged_minutes'] as num)} logged${(t['estimated_hours'] as num? ?? 0) > 0 ? ' of ${t['estimated_hours']}h' : ''}')),
                if (tags.isNotEmpty) row(Icons.sell_outlined, 'Tags', Wrap(spacing: 6, children: [for (final g in tags) Pill(g)])),
              ]),
            ),
            if ((t['description'] as String?)?.trim().isNotEmpty ?? false) ...[
              const SectionTitle('Description'),
              Container(width: double.infinity, color: Colors.white, padding: const EdgeInsets.all(16), child: Text(t['description'] as String)),
            ],
            if (subs.isNotEmpty) ...[
              SectionTitle('Subtasks (${subs.where((x) => x['is_closed'] == true).length}/${subs.length})'),
              for (final sub in subs) Column(children: [TaskTile(task: sub, onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => TaskScreen(projectId: widget.projectId, taskId: sub['id'] as int))).then((_) => _refresh())), const Divider(height: 1)]),
            ],
            if (!s.isClient) ...[
              SectionTitle('Time', trailing: canEdit ? Row(mainAxisSize: MainAxisSize.min, children: [
                if (s.timer == null) TextButton.icon(onPressed: () => _run(() async { await s.startTimer(widget.projectId, taskId: widget.taskId); if (context.mounted) toast(context, 'Timer started'); }), icon: const Icon(Icons.play_arrow), label: const Text('Start')),
                TextButton.icon(onPressed: () async { final ok = await showLogTime(context, widget.projectId, widget.taskId); if (ok == true) _refresh(); }, icon: const Icon(Icons.add), label: const Text('Log')),
              ]) : null),
              if (logs.isEmpty) Padding(padding: const EdgeInsets.symmetric(horizontal: 16), child: Text('No time logged yet.', style: TextStyle(color: Colors.grey.shade600))),
              for (final l in logs)
                ListTile(
                  dense: true,
                  leading: Avatar(l['user'] as Json?, size: 28),
                  title: Text('${fmtMinutes(l['minutes'] as num)}${(l['notes'] as String?)?.isNotEmpty == true ? ' · ${l['notes']}' : ''}'),
                  subtitle: Text('${l['user']?['name'] ?? ''} · ${fmtDate(l['date'] as String?)}'),
                  trailing: l['billable'] == true ? const Pill('Billable', color: Color(0xFF2FA866)) : null,
                ),
            ],
            SectionTitle('Comments (${comments.length})'),
            if (comments.isEmpty) Padding(padding: const EdgeInsets.symmetric(horizontal: 16), child: Text('No comments yet.', style: TextStyle(color: Colors.grey.shade600))),
            for (final c in comments)
              Container(
                color: Colors.white,
                margin: const EdgeInsets.only(bottom: 1),
                padding: const EdgeInsets.all(14),
                child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Avatar(c['user'] as Json?, size: 30),
                  const SizedBox(width: 10),
                  Expanded(child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    Text('${c['user']?['name'] ?? 'Someone'}  ·  ${fmtDate(c['created_at'] as String?)}', style: TextStyle(fontSize: 12.5, color: Colors.grey.shade600)),
                    const SizedBox(height: 3),
                    Text(c['body'] as String),
                  ])),
                ]),
              ),
          ]);
        },
      ),
      bottomNavigationBar: SafeArea(
        child: Padding(
          padding: EdgeInsets.fromLTRB(12, 8, 12, 8 + MediaQuery.of(context).viewInsets.bottom),
          child: _projectCanComment()
              ? Row(children: [
                  Expanded(child: TextField(controller: _comment, minLines: 1, maxLines: 4, textInputAction: TextInputAction.newline, decoration: const InputDecoration(hintText: 'Write a comment…'))),
                  const SizedBox(width: 8),
                  IconButton.filled(onPressed: _sending ? null : _sendComment, icon: _sending ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white)) : const Icon(Icons.send)),
                ])
              : const SizedBox.shrink(),
        ),
      ),
    );
  }

  bool _projectCanComment() => _project?['can_contribute'] == true;
}

/// Create (task == null) or edit a task. Returns true if saved.
Future<bool?> showTaskForm(BuildContext context, Json project, {Json? task}) {
  return showModalBottomSheet<bool>(
    context: context,
    isScrollControlled: true,
    useSafeArea: true,
    showDragHandle: true,
    builder: (_) => Padding(padding: EdgeInsets.only(bottom: MediaQuery.of(context).viewInsets.bottom), child: _TaskForm(project: project, task: task)),
  );
}

class _TaskForm extends StatefulWidget {
  const _TaskForm({required this.project, this.task});
  final Json project;
  final Json? task;
  @override
  State<_TaskForm> createState() => _TaskFormState();
}

class _TaskFormState extends State<_TaskForm> {
  late final TextEditingController _name = TextEditingController(text: widget.task?['name'] as String? ?? '');
  late final TextEditingController _desc = TextEditingController(text: widget.task?['description'] as String? ?? '');
  late String _priority = (widget.task?['priority'] as String?) ?? 'none';
  int? _list, _assignee;
  late final int? _assigneeInitial;
  DateTime? _due;
  bool _busy = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    final t = widget.task;
    _list = (t?['list'] as Json?)?['id'] as int? ?? ((widget.project['task_lists'] as List).isNotEmpty ? (widget.project['task_lists'] as List).first['id'] as int : null);
    final as = (t?['assignees'] as List?)?.cast<Json>() ?? [];
    _assignee = as.isNotEmpty ? as.first['id'] as int : null;
    _assigneeInitial = _assignee;
    _due = DateTime.tryParse((t?['due_date'] as String?) ?? '');
  }

  Future<void> _save() async {
    if (_name.text.trim().isEmpty) {
      setState(() => _error = 'Give the task a name.');
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    final s = context.read<AppState>();
    final data = <String, dynamic>{'name': _name.text.trim(), 'description': _desc.text.trim().isEmpty ? null : _desc.text.trim(), 'priority': _priority, 'due_date': _due == null ? null : ymd(_due!), if (_list != null) 'task_list_id': _list};
    if (widget.task == null || _assignee != _assigneeInitial) data['assignees'] = _assignee == null ? <int>[] : [_assignee];
    try {
      if (widget.task == null) {
        await s.api.post('projects/${widget.project['id']}/tasks', data);
      } else {
        await s.api.put('projects/${widget.project['id']}/tasks/${widget.task!['id']}', data);
      }
      if (mounted) Navigator.pop(context, true);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final lists = (widget.project['task_lists'] as List).cast<Json>();
    final members = (widget.project['members'] as List).cast<Json>().where((m) => m['project_role'] != 'client').toList();
    return SingleChildScrollView(
      padding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
      child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        Text(widget.task == null ? 'New task' : 'Edit task', style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
        const SizedBox(height: 14),
        TextField(controller: _name, autofocus: widget.task == null, textCapitalization: TextCapitalization.sentences, decoration: const InputDecoration(labelText: 'Task name')),
        const SizedBox(height: 12),
        TextField(controller: _desc, minLines: 2, maxLines: 5, textCapitalization: TextCapitalization.sentences, decoration: const InputDecoration(labelText: 'Description (optional)')),
        const SizedBox(height: 12),
        if (lists.isNotEmpty) ...[
          DropdownButtonFormField<int>(initialValue: _list, decoration: const InputDecoration(labelText: 'Task list'), items: [for (final l in lists) DropdownMenuItem(value: l['id'] as int, child: Text(l['name'] as String))], onChanged: (v) => setState(() => _list = v)),
          const SizedBox(height: 12),
        ],
        Row(children: [
          Expanded(
            child: DropdownButtonFormField<String>(
              initialValue: _priority,
              decoration: const InputDecoration(labelText: 'Priority'),
              items: const [DropdownMenuItem(value: 'none', child: Text('None')), DropdownMenuItem(value: 'low', child: Text('Low')), DropdownMenuItem(value: 'medium', child: Text('Medium')), DropdownMenuItem(value: 'high', child: Text('High'))],
              onChanged: (v) => setState(() => _priority = v ?? 'none'),
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: OutlinedButton.icon(
              style: OutlinedButton.styleFrom(minimumSize: const Size.fromHeight(48), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10))),
              icon: const Icon(Icons.event_outlined, size: 18),
              label: Text(_due == null ? 'Due date' : fmtDate(ymd(_due!))),
              onPressed: () async {
                final d = await showDatePicker(context: context, initialDate: _due ?? DateTime.now(), firstDate: DateTime(2000), lastDate: DateTime(2100));
                if (d != null) setState(() => _due = d);
              },
            ),
          ),
          if (_due != null) IconButton(onPressed: () => setState(() => _due = null), icon: const Icon(Icons.clear, size: 18)),
        ]),
        const SizedBox(height: 12),
        DropdownButtonFormField<int?>(
          initialValue: members.any((m) => m['id'] == _assignee) ? _assignee : null,
          decoration: const InputDecoration(labelText: 'Assignee'),
          items: [const DropdownMenuItem<int?>(value: null, child: Text('Unassigned')), for (final m in members) DropdownMenuItem<int?>(value: m['id'] as int, child: Text(m['name'] as String))],
          onChanged: (v) => setState(() => _assignee = v),
        ),
        if (_error != null) Padding(padding: const EdgeInsets.only(top: 10), child: Text(_error!, style: const TextStyle(color: Color(0xFFE5484D)))),
        const SizedBox(height: 16),
        FilledButton(onPressed: _busy ? null : _save, style: FilledButton.styleFrom(minimumSize: const Size.fromHeight(48)), child: Text(_busy ? 'Saving…' : 'Save')),
      ]),
    );
  }
}

Future<bool?> showLogTime(BuildContext context, int projectId, int taskId) {
  final dur = TextEditingController();
  final notes = TextEditingController();
  String? error;
  bool busy = false;
  return showModalBottomSheet<bool>(
    context: context,
    isScrollControlled: true,
    useSafeArea: true,
    showDragHandle: true,
    builder: (sheet) => StatefulBuilder(
      builder: (ctx, set) => Padding(
        padding: EdgeInsets.fromLTRB(16, 0, 16, 16 + MediaQuery.of(ctx).viewInsets.bottom),
        child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
          const Text('Log time', style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
          const SizedBox(height: 14),
          TextField(controller: dur, autofocus: true, decoration: const InputDecoration(labelText: 'Duration', hintText: '1:30, 1.5, 90m or 2h 15m')),
          const SizedBox(height: 12),
          TextField(controller: notes, decoration: const InputDecoration(labelText: 'Notes (optional)')),
          if (error != null) Padding(padding: const EdgeInsets.only(top: 10), child: Text(error!, style: const TextStyle(color: Color(0xFFE5484D)))),
          const SizedBox(height: 16),
          FilledButton(
            style: FilledButton.styleFrom(minimumSize: const Size.fromHeight(48)),
            onPressed: busy
                ? null
                : () async {
                    set(() {
                      busy = true;
                      error = null;
                    });
                    try {
                      await context.read<AppState>().api.post('projects/$projectId/time-logs', {'duration': dur.text.trim(), 'task_id': taskId, 'notes': notes.text.trim().isEmpty ? null : notes.text.trim()});
                      if (ctx.mounted) Navigator.pop(ctx, true);
                    } on ApiException catch (e) {
                      set(() {
                        busy = false;
                        error = e.message;
                      });
                    }
                  },
            child: const Text('Save'),
          ),
        ]),
      ),
    ),
  );
}
