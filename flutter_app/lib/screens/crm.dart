import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../api.dart';
import '../state.dart';
import '../util.dart';
import '../widgets.dart';

const _leadColors = {'new': Color(0xFF4F7CFF), 'contacted': Color(0xFFF5A524), 'qualified': Color(0xFF2FA866), 'unqualified': Colors.grey, 'converted': Color(0xFF7C5CFF)};
const _actIcons = {'note': Icons.sticky_note_2_outlined, 'call': Icons.call_outlined, 'meeting': Icons.groups_outlined, 'task': Icons.check_box_outlined, 'email': Icons.mail_outline};

class CrmTab extends StatefulWidget {
  const CrmTab({super.key});
  @override
  State<CrmTab> createState() => _CrmTabState();
}

class _CrmTabState extends State<CrmTab> {
  String _view = 'deals';
  int _rev = 0;

  @override
  Widget build(BuildContext context) {
    final s = context.read<AppState>();
    return Scaffold(
      backgroundColor: Colors.transparent,
      floatingActionButton: _view == 'leads'
          ? FloatingActionButton.extended(
              onPressed: () async {
                final ok = await showLeadForm(context);
                if (ok == true) setState(() => _rev++);
              },
              icon: const Icon(Icons.add),
              label: const Text('Lead'),
            )
          : null,
      body: Column(children: [
        FutureBuilder<Json>(
          key: ValueKey('sum$_rev'),
          future: s.api.get('crm/summary'),
          builder: (context, snap) {
            final m = snap.data?['summary'] as Json?;
            Widget k(String l, String v) => Expanded(child: Column(children: [Text(v, style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800)), Text(l, style: TextStyle(fontSize: 11.5, color: Colors.grey.shade600))]));
            return Container(
              color: Colors.white,
              padding: const EdgeInsets.fromLTRB(8, 12, 8, 12),
              child: Row(children: [
                k('Open leads', m == null ? '–' : '${m['open_leads']}'),
                k('Open deals', m == null ? '–' : '${m['open_deals']}'),
                k('Pipeline', m == null ? '–' : fmtMoney(m['pipeline'] as num)),
                k('Won this month', m == null ? '–' : fmtMoney(m['won_month'] as num)),
              ]),
            );
          },
        ),
        Padding(
          padding: const EdgeInsets.all(12),
          child: SegmentedButton<String>(
            segments: const [ButtonSegment(value: 'deals', label: Text('Deals'), icon: Icon(Icons.handshake_outlined)), ButtonSegment(value: 'leads', label: Text('Leads'), icon: Icon(Icons.person_search_outlined))],
            selected: {_view},
            onSelectionChanged: (v) => setState(() => _view = v.first),
            showSelectedIcon: false,
          ),
        ),
        Expanded(child: _view == 'deals' ? DealsView(key: ValueKey('d$_rev')) : LeadsView(key: ValueKey('l$_rev'))),
      ]),
    );
  }
}

class DealsView extends StatefulWidget {
  const DealsView({super.key});
  @override
  State<DealsView> createState() => _DealsViewState();
}

class _DealsViewState extends State<DealsView> {
  int? _stage;

  @override
  Widget build(BuildContext context) {
    final s = context.read<AppState>();
    return AsyncView<Json>(
      load: () => s.api.get('crm/deals'),
      builder: (context, d, reload) {
        final stages = (d['stages'] as List).cast<Json>();
        final deals = (d['deals'] as List).cast<Json>();
        final sel = _stage ?? (stages.isNotEmpty ? stages.first['id'] as int : null);
        final list = deals.where((x) => (x['stage'] as Json?)?['id'] == sel).toList();
        final total = list.fold<num>(0, (a, x) => a + (x['amount'] as num? ?? 0));
        return ListView(children: [
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.symmetric(horizontal: 12),
            child: Row(children: [
              for (final st in stages)
                Padding(
                  padding: const EdgeInsets.only(right: 8),
                  child: ChoiceChip(
                    label: Text('${st['name']} · ${deals.where((x) => (x['stage'] as Json?)?['id'] == st['id']).length}'),
                    selected: st['id'] == sel,
                    onSelected: (_) => setState(() => _stage = st['id'] as int),
                  ),
                ),
            ]),
          ),
          Padding(padding: const EdgeInsets.fromLTRB(16, 10, 16, 6), child: Text('${list.length} deals · ${fmtMoney(total)}', style: TextStyle(color: Colors.grey.shade600, fontSize: 13))),
          if (list.isEmpty) const Empty('No deals in this stage.', icon: Icons.handshake_outlined),
          for (final x in list)
            Padding(
              padding: const EdgeInsets.fromLTRB(12, 0, 12, 8),
              child: Card(
                child: ListTile(
                  onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => DealScreen(dealId: x['id'] as int))).then((_) => reload()),
                  title: Text(x['name'] as String, style: const TextStyle(fontWeight: FontWeight.w700)),
                  subtitle: Text([(x['account'] as Json?)?['name'], if (x['expected_close_date'] != null) 'closes ${fmtDate(x['expected_close_date'] as String?)}'].whereType<String>().join(' · ')),
                  trailing: Column(mainAxisAlignment: MainAxisAlignment.center, crossAxisAlignment: CrossAxisAlignment.end, children: [
                    Text(fmtMoney(x['amount'] as num?), style: const TextStyle(fontWeight: FontWeight.w800)),
                    if (x['is_overdue'] == true) const Text('Overdue', style: TextStyle(color: Color(0xFFE5484D), fontSize: 11.5)),
                  ]),
                ),
              ),
            ),
          const SizedBox(height: 80),
        ]);
      },
    );
  }
}

class LeadsView extends StatefulWidget {
  const LeadsView({super.key});
  @override
  State<LeadsView> createState() => _LeadsViewState();
}

class _LeadsViewState extends State<LeadsView> {
  String _status = 'open';
  final _q = TextEditingController();
  String _query = '';

  @override
  Widget build(BuildContext context) {
    final s = context.read<AppState>();
    return Column(children: [
      Padding(
        padding: const EdgeInsets.symmetric(horizontal: 12),
        child: TextField(controller: _q, textInputAction: TextInputAction.search, onSubmitted: (v) => setState(() => _query = v.trim()), decoration: InputDecoration(hintText: 'Search leads', prefixIcon: const Icon(Icons.search), suffixIcon: _query.isEmpty ? null : IconButton(icon: const Icon(Icons.clear), onPressed: () => setState(() { _q.clear(); _query = ''; })))),
      ),
      SingleChildScrollView(
        scrollDirection: Axis.horizontal,
        padding: const EdgeInsets.fromLTRB(12, 8, 12, 0),
        child: Row(children: [for (final v in ['open', 'new', 'contacted', 'qualified', 'converted', 'unqualified']) Padding(padding: const EdgeInsets.only(right: 8), child: ChoiceChip(label: Text(cap(v)), selected: _status == v, onSelected: (_) => setState(() => _status = v)))]),
      ),
      Expanded(
        child: AsyncView<Json>(
          key: ValueKey('$_status|$_query'),
          load: () => s.api.get('crm/leads', query: {'status': _status, if (_query.isNotEmpty) 'q': _query}),
          builder: (context, d, reload) {
            final leads = (d['leads'] as List).cast<Json>();
            if (leads.isEmpty) return ListView(children: const [Empty('No leads found.', icon: Icons.person_search_outlined)]);
            return ListView.separated(
              padding: const EdgeInsets.only(top: 8, bottom: 90),
              itemCount: leads.length,
              separatorBuilder: (_, __) => const Divider(height: 1),
              itemBuilder: (_, i) {
                final l = leads[i];
                return ListTile(
                  onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => LeadScreen(leadId: l['id'] as int))).then((_) => reload()),
                  title: Text(l['name'] as String, style: const TextStyle(fontWeight: FontWeight.w700)),
                  subtitle: Text([l['company'], l['email']].whereType<String>().where((e) => e.isNotEmpty).join(' · ')),
                  trailing: Pill(cap(l['status'] as String), color: _leadColors[l['status']] ?? Colors.grey),
                );
              },
            );
          },
        ),
      ),
    ]);
  }
}

Widget _activities(BuildContext context, List<Json> acts, Future<void> Function() reload) {
  final s = context.read<AppState>();
  if (acts.isEmpty) return Padding(padding: const EdgeInsets.symmetric(horizontal: 16), child: Text('No activity yet.', style: TextStyle(color: Colors.grey.shade600)));
  return Column(children: [
    for (final a in acts)
      ListTile(
        dense: true,
        leading: Icon(_actIcons[a['type']] ?? Icons.event_note, color: a['is_overdue'] == true ? const Color(0xFFE5484D) : kBrand),
        title: Text(a['subject'] as String, style: TextStyle(decoration: a['completed'] == true ? TextDecoration.lineThrough : null)),
        subtitle: Text([cap(a['type'] as String), if (a['due_at'] != null) 'due ${fmtDate(a['due_at'] as String?)}', (a['owner'] as Json?)?['name']].whereType<String>().join(' · ')),
        trailing: a['type'] == 'note' ? null : Checkbox(value: a['completed'] == true, onChanged: (_) async { try { await s.api.post('crm/activities/${a['id']}/toggle'); await reload(); } on ApiException catch (e) { if (context.mounted) toast(context, e.message); } }),
      ),
  ]);
}

class DealScreen extends StatefulWidget {
  const DealScreen({super.key, required this.dealId});
  final int dealId;
  @override
  State<DealScreen> createState() => _DealScreenState();
}

class _DealScreenState extends State<DealScreen> {
  int _rev = 0;
  List<Json> _stages = [];

  @override
  Widget build(BuildContext context) {
    final s = context.read<AppState>();
    return Scaffold(
      appBar: AppBar(title: const Text('Deal')),
      body: AsyncView<Json>(
        key: ValueKey(_rev),
        load: () async {
          final r = await Future.wait([s.api.get('crm/deals/${widget.dealId}'), s.api.get('crm/deals')]);
          _stages = (r[1]['stages'] as List).cast<Json>();
          return r[0]['deal'] as Json;
        },
        builder: (context, d, reload) {
          final stage = d['stage'] as Json?;
          final acts = (d['activities'] as List).cast<Json>();
          return ListView(padding: const EdgeInsets.only(bottom: 24), children: [
            Container(
              color: Colors.white,
              padding: const EdgeInsets.all(16),
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text(d['name'] as String, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800)),
                const SizedBox(height: 4),
                Text(fmtMoney(d['amount'] as num?), style: const TextStyle(fontSize: 26, fontWeight: FontWeight.w800, color: kBrand)),
                const SizedBox(height: 12),
                DropdownButtonFormField<int>(
                  initialValue: stage?['id'] as int?,
                  decoration: const InputDecoration(labelText: 'Stage'),
                  items: [for (final st in _stages) DropdownMenuItem(value: st['id'] as int, child: Text('${st['name']} (${st['probability']}%)'))],
                  onChanged: (v) async {
                    if (v == null) return;
                    try {
                      await s.api.post('crm/deals/${widget.dealId}/move', {'stage_id': v});
                      setState(() => _rev++);
                    } on ApiException catch (e) {
                      if (context.mounted) toast(context, e.message);
                    }
                  },
                ),
                const SizedBox(height: 10),
                if (d['account'] != null) _row(Icons.apartment, 'Account', (d['account'] as Json)['name'] as String),
                if (d['contact'] != null) _row(Icons.person_outline, 'Contact', (d['contact'] as Json)['name'] as String),
                _row(Icons.event_outlined, 'Close date', d['expected_close_date'] == null ? '—' : fmtDate(d['expected_close_date'] as String?)),
                if (d['owner'] != null) _row(Icons.badge_outlined, 'Owner', (d['owner'] as Json)['name'] as String),
              ]),
            ),
            if ((d['description'] as String?)?.isNotEmpty ?? false) Padding(padding: const EdgeInsets.fromLTRB(16, 12, 16, 0), child: Text(d['description'] as String)),
            SectionTitle('Activity', trailing: TextButton.icon(onPressed: () async { final ok = await showActivityForm(context, 'deal', widget.dealId); if (ok == true) setState(() => _rev++); }, icon: const Icon(Icons.add), label: const Text('Add'))),
            _activities(context, acts, reload),
          ]);
        },
      ),
    );
  }
}

Widget _row(IconData i, String l, String v) => Padding(
      padding: const EdgeInsets.symmetric(vertical: 5),
      child: Row(children: [Icon(i, size: 18, color: Colors.grey), const SizedBox(width: 10), SizedBox(width: 80, child: Text(l, style: TextStyle(color: Colors.grey.shade600, fontSize: 13))), Expanded(child: Text(v))]),
    );

class LeadScreen extends StatefulWidget {
  const LeadScreen({super.key, required this.leadId});
  final int leadId;
  @override
  State<LeadScreen> createState() => _LeadScreenState();
}

class _LeadScreenState extends State<LeadScreen> {
  int _rev = 0;

  @override
  Widget build(BuildContext context) {
    final s = context.read<AppState>();
    return Scaffold(
      appBar: AppBar(title: const Text('Lead')),
      body: AsyncView<Json>(
        key: ValueKey(_rev),
        load: () async => (await s.api.get('crm/leads/${widget.leadId}'))['lead'] as Json,
        builder: (context, l, reload) {
          final acts = (l['activities'] as List).cast<Json>();
          return ListView(padding: const EdgeInsets.only(bottom: 24), children: [
            Container(
              color: Colors.white,
              padding: const EdgeInsets.all(16),
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Row(children: [Expanded(child: Text(l['name'] as String, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800))), Pill(cap(l['status'] as String), color: _leadColors[l['status']] ?? Colors.grey)]),
                const SizedBox(height: 10),
                if ((l['company'] as String?)?.isNotEmpty ?? false) _row(Icons.apartment, 'Company', l['company'] as String),
                if ((l['job_title'] as String?)?.isNotEmpty ?? false) _row(Icons.work_outline, 'Title', l['job_title'] as String),
                if ((l['email'] as String?)?.isNotEmpty ?? false) _row(Icons.mail_outline, 'Email', l['email'] as String),
                if ((l['phone'] as String?)?.isNotEmpty ?? false) _row(Icons.call_outlined, 'Phone', l['phone'] as String),
                if (l['rating'] != null) _row(Icons.local_fire_department_outlined, 'Rating', cap(l['rating'] as String)),
                if ((l['estimated_value'] as num? ?? 0) > 0) _row(Icons.payments_outlined, 'Value', fmtMoney(l['estimated_value'] as num)),
                if (l['owner'] != null) _row(Icons.badge_outlined, 'Owner', (l['owner'] as Json)['name'] as String),
              ]),
            ),
            if ((l['description'] as String?)?.isNotEmpty ?? false) Padding(padding: const EdgeInsets.fromLTRB(16, 12, 16, 0), child: Text(l['description'] as String)),
            SectionTitle('Activity', trailing: TextButton.icon(onPressed: () async { final ok = await showActivityForm(context, 'lead', widget.leadId); if (ok == true) setState(() => _rev++); }, icon: const Icon(Icons.add), label: const Text('Add'))),
            _activities(context, acts, reload),
          ]);
        },
      ),
    );
  }
}

Future<bool?> showLeadForm(BuildContext context) {
  final first = TextEditingController(), last = TextEditingController(), company = TextEditingController(), email = TextEditingController(), phone = TextEditingController();
  String? error;
  bool busy = false;
  return showModalBottomSheet<bool>(
    context: context,
    isScrollControlled: true,
    useSafeArea: true,
    showDragHandle: true,
    builder: (sheet) => StatefulBuilder(
      builder: (ctx, set) => SingleChildScrollView(
        padding: EdgeInsets.fromLTRB(16, 0, 16, 16 + MediaQuery.of(ctx).viewInsets.bottom),
        child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
          const Text('New lead', style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
          const SizedBox(height: 14),
          Row(children: [Expanded(child: TextField(controller: first, textCapitalization: TextCapitalization.words, decoration: const InputDecoration(labelText: 'First name'))), const SizedBox(width: 10), Expanded(child: TextField(controller: last, textCapitalization: TextCapitalization.words, decoration: const InputDecoration(labelText: 'Last name *')))]),
          const SizedBox(height: 12),
          TextField(controller: company, textCapitalization: TextCapitalization.words, decoration: const InputDecoration(labelText: 'Company')),
          const SizedBox(height: 12),
          TextField(controller: email, keyboardType: TextInputType.emailAddress, decoration: const InputDecoration(labelText: 'Email')),
          const SizedBox(height: 12),
          TextField(controller: phone, keyboardType: TextInputType.phone, decoration: const InputDecoration(labelText: 'Phone')),
          if (error != null) Padding(padding: const EdgeInsets.only(top: 10), child: Text(error!, style: const TextStyle(color: Color(0xFFE5484D)))),
          const SizedBox(height: 16),
          FilledButton(
            style: FilledButton.styleFrom(minimumSize: const Size.fromHeight(48)),
            onPressed: busy
                ? null
                : () async {
                    if (last.text.trim().isEmpty) {
                      set(() => error = 'Last name is required.');
                      return;
                    }
                    set(() {
                      busy = true;
                      error = null;
                    });
                    String? n(TextEditingController c) => c.text.trim().isEmpty ? null : c.text.trim();
                    try {
                      await context.read<AppState>().api.post('crm/leads', {'first_name': n(first), 'last_name': last.text.trim(), 'company': n(company), 'email': n(email), 'phone': n(phone)});
                      if (ctx.mounted) Navigator.pop(ctx, true);
                    } on ApiException catch (e) {
                      set(() {
                        busy = false;
                        error = e.message;
                      });
                    }
                  },
            child: const Text('Save lead'),
          ),
        ]),
      ),
    ),
  );
}

Future<bool?> showActivityForm(BuildContext context, String related, int id) {
  final subject = TextEditingController(), desc = TextEditingController();
  String type = 'call';
  DateTime? due;
  String? error;
  bool busy = false;
  return showModalBottomSheet<bool>(
    context: context,
    isScrollControlled: true,
    useSafeArea: true,
    showDragHandle: true,
    builder: (sheet) => StatefulBuilder(
      builder: (ctx, set) => SingleChildScrollView(
        padding: EdgeInsets.fromLTRB(16, 0, 16, 16 + MediaQuery.of(ctx).viewInsets.bottom),
        child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
          const Text('Add activity', style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
          const SizedBox(height: 14),
          Wrap(spacing: 8, children: [for (final t in ['call', 'meeting', 'task', 'email', 'note']) ChoiceChip(avatar: Icon(_actIcons[t], size: 16), label: Text(cap(t)), selected: type == t, onSelected: (_) => set(() => type = t))]),
          const SizedBox(height: 12),
          TextField(controller: subject, textCapitalization: TextCapitalization.sentences, decoration: const InputDecoration(labelText: 'Subject')),
          const SizedBox(height: 12),
          TextField(controller: desc, minLines: 2, maxLines: 4, decoration: const InputDecoration(labelText: 'Details (optional)')),
          if (type != 'note') ...[
            const SizedBox(height: 12),
            OutlinedButton.icon(
              style: OutlinedButton.styleFrom(minimumSize: const Size.fromHeight(48), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10))),
              icon: const Icon(Icons.event_outlined, size: 18),
              label: Text(due == null ? 'Due date (optional)' : fmtDate(ymd(due!))),
              onPressed: () async {
                final d = await showDatePicker(context: ctx, initialDate: due ?? DateTime.now(), firstDate: DateTime(2000), lastDate: DateTime(2100));
                if (d != null) set(() => due = d);
              },
            ),
          ],
          if (error != null) Padding(padding: const EdgeInsets.only(top: 10), child: Text(error!, style: const TextStyle(color: Color(0xFFE5484D)))),
          const SizedBox(height: 16),
          FilledButton(
            style: FilledButton.styleFrom(minimumSize: const Size.fromHeight(48)),
            onPressed: busy
                ? null
                : () async {
                    if (subject.text.trim().isEmpty) {
                      set(() => error = 'Enter a subject.');
                      return;
                    }
                    set(() {
                      busy = true;
                      error = null;
                    });
                    try {
                      await context.read<AppState>().api.post('crm/activities', {'related': related, 'related_id': id, 'type': type, 'subject': subject.text.trim(), 'description': desc.text.trim().isEmpty ? null : desc.text.trim(), if (due != null && type != 'note') 'due_at': ymd(due!)});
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
