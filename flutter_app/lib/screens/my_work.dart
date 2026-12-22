import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../api.dart';
import '../state.dart';
import '../util.dart';
import '../widgets.dart';
import 'task_detail.dart';

class MyWorkTab extends StatefulWidget {
  const MyWorkTab({super.key});
  @override
  State<MyWorkTab> createState() => _MyWorkTabState();
}

class _MyWorkTabState extends State<MyWorkTab> {
  String _show = 'open';

  @override
  Widget build(BuildContext context) {
    final s = context.read<AppState>();
    return Column(children: [
      Padding(
        padding: const EdgeInsets.all(12),
        child: SegmentedButton<String>(
          segments: const [ButtonSegment(value: 'open', label: Text('Open')), ButtonSegment(value: 'closed', label: Text('Done')), ButtonSegment(value: 'created', label: Text('Created by me'))],
          selected: {_show},
          onSelectionChanged: (v) => setState(() => _show = v.first),
          showSelectedIcon: false,
        ),
      ),
      Expanded(
        child: AsyncView<Json>(
          key: ValueKey(_show),
          load: () => s.api.get('my-work', query: {'show': _show}),
          builder: (context, d, reload) {
            final tasks = (d['tasks'] as List).cast<Json>();
            if (tasks.isEmpty) return ListView(children: const [Empty('No tasks here.', icon: Icons.task_alt)]);
            return ListView.separated(
              itemCount: tasks.length,
              separatorBuilder: (_, __) => const Divider(height: 1),
              itemBuilder: (_, i) {
                final t = tasks[i];
                final pid = (t['project'] as Json)['id'];
                return TaskTile(
                  task: t,
                  showProject: true,
                  onTap: () => openTask(context, t, onChanged: reload),
                  onToggle: s.isClient
                      ? null
                      : () async {
                          try {
                            await s.api.post('projects/$pid/tasks/${t['id']}/toggle');
                            await reload();
                          } on ApiException catch (e) {
                            if (context.mounted) toast(context, e.message);
                          }
                        },
                );
              },
            );
          },
        ),
      ),
    ]);
  }
}
