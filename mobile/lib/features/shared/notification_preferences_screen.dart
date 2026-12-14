import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import '../candidate/candidate_widgets.dart';

/// Notification preferences: `GET/PUT account/notification-preferences`.
///
/// Payload shape:
/// `{ preferences: { email_enabled, push_enabled, sms_enabled,
///   event_preferences: { job_alerts, application_updates, messages,
///   marketing, system_updates } } }` (preferences may be null).
class NotificationPreferencesScreen extends StatefulWidget {
  const NotificationPreferencesScreen({super.key});

  @override
  State<NotificationPreferencesScreen> createState() =>
      _NotificationPreferencesScreenState();
}

class _NotificationPreferencesScreenState
    extends State<NotificationPreferencesScreen> {
  static const _channels = [
    ('email_enabled', 'Email', Icons.email_outlined),
    ('push_enabled', 'Push notifications', Icons.notifications_outlined),
    ('sms_enabled', 'SMS', Icons.sms_outlined),
  ];

  static const _events = [
    ('job_alerts', 'Job alerts', 'New jobs matching your preferences'),
    (
      'application_updates',
      'Application updates',
      'Status changes on your applications',
    ),
    ('messages', 'Messages', 'New chat messages'),
    ('marketing', 'Marketing', 'Promotions and offers'),
    ('system_updates', 'System updates', 'Account and service announcements'),
  ];

  Map<String, dynamic>? _prefs;
  bool _loading = true;
  Object? _error;
  final Set<String> _saving = {};

  @override
  void initState() {
    super.initState();
    _load();
  }

  bool _channel(String key) => _prefs?[key] == true;

  bool _event(String key) {
    final events = asMap(_prefs?['event_preferences']);
    // Default to enabled when the API has no explicit preference stored.
    return events[key] != false;
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final auth = context.read<AuthState>();
      final data = await auth.api.get(
        'account/notification-preferences',
        token: auth.token,
      );
      if (!mounted) return;
      setState(() {
        _prefs = asMap(asMap(data)['preferences']);
        _loading = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e;
        _loading = false;
      });
    }
  }

  Future<void> _update(String key, bool value) async {
    final auth = context.read<AuthState>();
    final previous = _prefs;
    setState(() {
      _prefs = Map<String, dynamic>.from(_prefs ?? {});
      if (_channels.any((c) => c.$1 == key)) {
        _prefs![key] = value;
      } else {
        final events = Map<String, dynamic>.from(
          asMap(_prefs!['event_preferences']),
        );
        events[key] = value;
        _prefs!['event_preferences'] = events;
      }
      _saving.add(key);
    });
    try {
      final data = await auth.api.put('account/notification-preferences', {
        key: value,
      }, token: auth.token);
      if (!mounted) return;
      final fresh = asMap(asMap(data)['preferences']);
      if (fresh.isNotEmpty) {
        setState(() => _prefs = fresh);
      }
    } catch (e) {
      if (!mounted) return;
      setState(() => _prefs = previous);
      showApiError(context, e);
    } finally {
      if (mounted) setState(() => _saving.remove(key));
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Notification preferences')),
      body: _loading
          ? const LoadingView()
          : _error != null
          ? ErrorView(error: _error!, onRetry: _load)
          : ListView(
              padding: const EdgeInsets.all(16),
              children: [
                const SectionHeader(title: 'Channels'),
                AppCard(
                  padding: EdgeInsets.zero,
                  child: Column(
                    children: [
                      for (var i = 0; i < _channels.length; i++) ...[
                        if (i > 0) const Divider(height: 1),
                        _switchTile(
                          icon: _channels[i].$3,
                          title: _channels[i].$2,
                          value: _channel(_channels[i].$1),
                          busy: _saving.contains(_channels[i].$1),
                          onChanged: (v) => _update(_channels[i].$1, v),
                        ),
                      ],
                    ],
                  ),
                ),
                const SizedBox(height: 16),
                const SectionHeader(title: 'What to notify me about'),
                AppCard(
                  padding: EdgeInsets.zero,
                  child: Column(
                    children: [
                      for (var i = 0; i < _events.length; i++) ...[
                        if (i > 0) const Divider(height: 1),
                        _switchTile(
                          icon: Icons.notifications_active_outlined,
                          title: _events[i].$2,
                          subtitle: _events[i].$3,
                          value: _event(_events[i].$1),
                          busy: _saving.contains(_events[i].$1),
                          onChanged: (v) => _update(_events[i].$1, v),
                        ),
                      ],
                    ],
                  ),
                ),
              ],
            ),
    );
  }

  Widget _switchTile({
    required IconData icon,
    required String title,
    String? subtitle,
    required bool value,
    required bool busy,
    required ValueChanged<bool> onChanged,
  }) {
    return ListTile(
      leading: Icon(icon, color: AppColors.primary),
      title: Text(title, style: const TextStyle(fontWeight: FontWeight.w600)),
      subtitle: subtitle == null
          ? null
          : Text(subtitle, style: const TextStyle(fontSize: 12)),
      trailing: busy
          ? const SizedBox(
              width: 20,
              height: 20,
              child: CircularProgressIndicator(strokeWidth: 2),
            )
          : Switch(value: value, onChanged: onChanged),
    );
  }
}
