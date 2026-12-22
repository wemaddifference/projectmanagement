import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:projecthub/util.dart';
import 'package:projecthub/widgets.dart';

void main() {
  test('formatters', () {
    expect(fmtMinutes(90), '1h 30m');
    expect(fmtMinutes(120), '2h');
    expect(fmtMinutes(0), '0m');
    expect(fmtMoney(1234567), '1,234,567');
    expect(fmtElapsed(const Duration(hours: 1, minutes: 2, seconds: 3)), '01:02:03');
    expect(ymd(DateTime(2026, 3, 5)), '2026-03-05');
    expect(hex('#4f7cff'), const Color(0xFF4F7CFF));
    expect(hex('nope'), kBrand);
  });

  testWidgets('TaskTile shows name, status and calls toggle', (t) async {
    var toggled = false;
    await t.pumpWidget(MaterialApp(
      home: Scaffold(
        body: TaskTile(
          task: {
            'id': 1,
            'key': 'WEB-1',
            'name': 'Design homepage',
            'priority': 'high',
            'is_closed': false,
            'is_overdue': false,
            'due_date': null,
            'status': {'id': 1, 'name': 'In Progress', 'color': '#4f7cff'},
            'assignees': [
              {'id': 1, 'name': 'A', 'initials': 'AA', 'color': '#ff0000'}
            ],
          },
          onTap: () {},
          onToggle: () => toggled = true,
        ),
      ),
    ));
    expect(find.text('Design homepage'), findsOneWidget);
    expect(find.text('In Progress'), findsOneWidget);
    expect(find.text('High'), findsOneWidget);
    await t.tap(find.byType(Checkbox));
    expect(toggled, isTrue);
  });
}
