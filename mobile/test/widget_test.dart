import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:jobportal/core/theme/app_theme.dart';
import 'package:jobportal/core/widgets/app_widgets.dart';

void main() {
  testWidgets('StatusBadge renders status label', (WidgetTester tester) async {
    await tester.pumpWidget(
      const MaterialApp(home: Scaffold(body: StatusBadge(status: 'in_review'))),
    );
    expect(find.text('in review'), findsOneWidget);
  });

  test('brand colors match design tokens', () {
    expect(AppColors.primary, const Color(0xFF7138E8));
    expect(AppColors.secondary, const Color(0xFF3155EF));
    expect(AppColors.accent, const Color(0xFF13B8A6));
  });
}
