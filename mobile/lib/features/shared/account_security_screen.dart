import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import '../candidate/candidate_widgets.dart';

/// Account security: change password, active sessions, sign out other
/// sessions, and delete account.
///
/// Endpoints:
/// - `PUT account/password` `{current_password, password, password_confirmation}`
/// - `GET account/sessions` → `{sessions: [{id, name, last_used_at,
///   created_at, current}]}`
/// - `POST account/logout-others`
/// - `DELETE account` `{password}`
///
/// Set [showPasswordChange] to false when the host screen already has its
/// own password form (e.g. candidate settings).
class AccountSecurityScreen extends StatefulWidget {
  const AccountSecurityScreen({super.key, this.showPasswordChange = true});

  final bool showPasswordChange;

  @override
  State<AccountSecurityScreen> createState() => _AccountSecurityScreenState();
}

class _AccountSecurityScreenState extends State<AccountSecurityScreen> {
  final _passwordFormKey = GlobalKey<FormState>();
  final _current = TextEditingController();
  final _new = TextEditingController();
  final _confirm = TextEditingController();
  bool _savingPassword = false;

  List<Map<String, dynamic>> _sessions = [];
  bool _loadingSessions = true;
  bool _signingOutOthers = false;

  @override
  void initState() {
    super.initState();
    _loadSessions();
  }

  @override
  void dispose() {
    _current.dispose();
    _new.dispose();
    _confirm.dispose();
    super.dispose();
  }

  Future<void> _changePassword() async {
    if (!(_passwordFormKey.currentState?.validate() ?? false)) return;
    setState(() => _savingPassword = true);
    try {
      final auth = context.read<AuthState>();
      await auth.api.put('account/password', {
        'current_password': _current.text,
        'password': _new.text,
        'password_confirmation': _confirm.text,
      }, token: auth.token);
      if (!mounted) return;
      _current.clear();
      _new.clear();
      _confirm.clear();
      _passwordFormKey.currentState?.reset();
      showSuccess(context, 'Password updated.');
    } catch (e) {
      if (mounted) showApiError(context, e);
    } finally {
      if (mounted) setState(() => _savingPassword = false);
    }
  }

  Future<void> _loadSessions() async {
    setState(() => _loadingSessions = true);
    try {
      final auth = context.read<AuthState>();
      final data = await auth.api.get('account/sessions', token: auth.token);
      if (!mounted) return;
      setState(() {
        _sessions = asMapList(asMap(data)['sessions']);
        _loadingSessions = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() => _loadingSessions = false);
      showApiError(context, e);
    }
  }

  Future<void> _logoutOthers() async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Sign out other sessions?'),
        content: const Text(
          'You will stay signed in on this device. All other devices and '
          'browsers will be signed out.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: const Text('Cancel'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('Sign out'),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;

    setState(() => _signingOutOthers = true);
    try {
      final auth = context.read<AuthState>();
      await auth.api.post('account/logout-others', const {}, token: auth.token);
      await _loadSessions();
      if (mounted) showSuccess(context, 'Other sessions signed out.');
    } catch (e) {
      if (mounted) showApiError(context, e);
    } finally {
      if (mounted) setState(() => _signingOutOthers = false);
    }
  }

  Future<void> _deleteAccount() async {
    final password = await showDialog<String>(
      context: context,
      builder: (ctx) => const _DeleteAccountDialog(),
    );
    if (password == null || !mounted) return;

    try {
      final auth = context.read<AuthState>();
      await auth.api.delete(
        'account',
        token: auth.token,
        body: {'password': password},
      );
      if (!mounted) return;
      // The token is already revoked server-side; clear local state.
      await auth.logout();
    } catch (e) {
      if (mounted) showApiError(context, e);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Account security')),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          if (widget.showPasswordChange) ...[
            AppCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text(
                    'Change password',
                    style: TextStyle(fontSize: 15, fontWeight: FontWeight.w700),
                  ),
                  const SizedBox(height: 4),
                  const Text(
                    'Use at least 8 characters.',
                    style: TextStyle(
                      fontSize: 12,
                      color: AppColors.textSecondary,
                    ),
                  ),
                  const SizedBox(height: 16),
                  Form(
                    key: _passwordFormKey,
                    child: Column(
                      children: [
                        AppTextField(
                          controller: _current,
                          label: 'Current password',
                          obscure: true,
                          prefixIcon: Icons.lock_outline,
                          validator: (v) =>
                              (v == null || v.isEmpty) ? 'Required' : null,
                        ),
                        const SizedBox(height: 12),
                        AppTextField(
                          controller: _new,
                          label: 'New password',
                          obscure: true,
                          prefixIcon: Icons.lock_reset,
                          validator: (v) {
                            if (v == null || v.isEmpty) return 'Required';
                            if (v.length < 8) {
                              return 'At least 8 characters';
                            }
                            return null;
                          },
                        ),
                        const SizedBox(height: 12),
                        AppTextField(
                          controller: _confirm,
                          label: 'Confirm new password',
                          obscure: true,
                          prefixIcon: Icons.lock_outline,
                          validator: (v) =>
                              v != _new.text ? 'Passwords do not match' : null,
                        ),
                        const SizedBox(height: 20),
                        AppButton(
                          label: 'Update password',
                          icon: Icons.check,
                          loading: _savingPassword,
                          onPressed: _changePassword,
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 20),
          ],
          SectionHeader(
            title: 'Active sessions',
            action: _sessions.length > 1 ? 'Sign out others' : null,
            onAction: _sessions.length > 1 && !_signingOutOthers
                ? _logoutOthers
                : null,
          ),
          AppCard(
            padding: EdgeInsets.zero,
            child: _loadingSessions
                ? const Padding(
                    padding: EdgeInsets.all(24),
                    child: Center(child: CircularProgressIndicator()),
                  )
                : _sessions.isEmpty
                ? const Padding(
                    padding: EdgeInsets.all(16),
                    child: Text(
                      'No active sessions found.',
                      style: TextStyle(color: AppColors.textSecondary),
                    ),
                  )
                : Column(
                    children: [
                      for (var i = 0; i < _sessions.length; i++) ...[
                        if (i > 0) const Divider(height: 1),
                        _sessionTile(_sessions[i]),
                      ],
                    ],
                  ),
          ),
          if (_signingOutOthers) ...[
            const SizedBox(height: 8),
            const Center(
              child: SizedBox(
                width: 20,
                height: 20,
                child: CircularProgressIndicator(strokeWidth: 2),
              ),
            ),
          ],
          const SizedBox(height: 24),
          const SectionHeader(title: 'Danger zone'),
          AppCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'Delete account',
                  style: TextStyle(
                    fontSize: 15,
                    fontWeight: FontWeight.w700,
                    color: AppColors.danger,
                  ),
                ),
                const SizedBox(height: 4),
                const Text(
                  'Permanently delete your account, profile, applications and '
                  'sessions. This cannot be undone.',
                  style: TextStyle(
                    fontSize: 12,
                    color: AppColors.textSecondary,
                  ),
                ),
                const SizedBox(height: 14),
                SizedBox(
                  width: double.infinity,
                  child: OutlinedButton.icon(
                    style: OutlinedButton.styleFrom(
                      foregroundColor: AppColors.danger,
                      side: const BorderSide(color: AppColors.danger),
                    ),
                    onPressed: _deleteAccount,
                    icon: const Icon(Icons.delete_forever_outlined, size: 18),
                    label: const Text('Delete my account'),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 24),
        ],
      ),
    );
  }

  Widget _sessionTile(Map<String, dynamic> session) {
    final isCurrent = session['current'] == true;
    final name = session['name']?.toString() ?? 'Session';
    final lastUsed = fmtDate(session['last_used_at'], withTime: true);
    final created = fmtDate(session['created_at']);

    return ListTile(
      leading: Icon(
        isCurrent ? Icons.smartphone : Icons.devices_other,
        color: isCurrent ? AppColors.success : AppColors.textMuted,
      ),
      title: Row(
        children: [
          Flexible(
            child: Text(
              name,
              style: const TextStyle(fontWeight: FontWeight.w600),
              overflow: TextOverflow.ellipsis,
            ),
          ),
          if (isCurrent) ...[
            const SizedBox(width: 8),
            const StatusBadge(status: 'active'),
          ],
        ],
      ),
      subtitle: Text(
        [
          if (lastUsed.isNotEmpty) 'Last used $lastUsed',
          if (created.isNotEmpty) 'Created $created',
        ].join('  ·  '),
        style: const TextStyle(fontSize: 12),
      ),
    );
  }
}

/// Password + "type DELETE to confirm" dialog for account deletion.
/// Returns the entered password, or null when cancelled.
class _DeleteAccountDialog extends StatefulWidget {
  const _DeleteAccountDialog();

  @override
  State<_DeleteAccountDialog> createState() => _DeleteAccountDialogState();
}

class _DeleteAccountDialogState extends State<_DeleteAccountDialog> {
  final _password = TextEditingController();
  final _confirm = TextEditingController();
  String? _error;

  @override
  void dispose() {
    _password.dispose();
    _confirm.dispose();
    super.dispose();
  }

  void _submit() {
    if (_password.text.isEmpty) {
      setState(() => _error = 'Password is required.');
      return;
    }
    if (_confirm.text.trim().toUpperCase() != 'DELETE') {
      setState(() => _error = 'Type DELETE to confirm.');
      return;
    }
    Navigator.of(context).pop(_password.text);
  }

  @override
  Widget build(BuildContext context) {
    return AlertDialog(
      title: const Text('Delete account?'),
      content: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'This permanently deletes your account and all associated data. '
              'This action cannot be undone.',
              style: TextStyle(fontSize: 13, color: AppColors.textSecondary),
            ),
            const SizedBox(height: 14),
            TextField(
              controller: _password,
              obscureText: true,
              decoration: const InputDecoration(
                labelText: 'Current password',
                prefixIcon: Icon(Icons.lock_outline, size: 20),
              ),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: _confirm,
              decoration: const InputDecoration(
                labelText: 'Type DELETE to confirm',
                prefixIcon: Icon(Icons.warning_amber_outlined, size: 20),
              ),
              onSubmitted: (_) => _submit(),
            ),
            if (_error != null) ...[
              const SizedBox(height: 8),
              Text(
                _error!,
                style: const TextStyle(color: AppColors.danger, fontSize: 12),
              ),
            ],
          ],
        ),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(context),
          child: const Text('Cancel'),
        ),
        FilledButton(
          style: FilledButton.styleFrom(backgroundColor: AppColors.danger),
          onPressed: _submit,
          child: const Text('Delete account'),
        ),
      ],
    );
  }
}
