import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/widgets/app_widgets.dart';
import '../candidate/candidate_widgets.dart';

/// Create a support ticket.
///
/// `POST support/tickets` →
/// `{support_category_id, subject, message, priority}` where priority is
/// one of `low, medium, high, urgent`.
class NewTicketScreen extends StatefulWidget {
  const NewTicketScreen({super.key, this.initialCategoryId});

  final int? initialCategoryId;

  @override
  State<NewTicketScreen> createState() => _NewTicketScreenState();
}

class _NewTicketScreenState extends State<NewTicketScreen> {
  static const _priorities = ['low', 'medium', 'high', 'urgent'];

  final _formKey = GlobalKey<FormState>();
  final _subject = TextEditingController();
  final _message = TextEditingController();

  List<Map<String, dynamic>> _categories = [];
  int? _categoryId;
  String _priority = 'medium';
  bool _loadingCategories = true;
  bool _saving = false;

  @override
  void initState() {
    super.initState();
    _categoryId = widget.initialCategoryId;
    _loadCategories();
  }

  @override
  void dispose() {
    _subject.dispose();
    _message.dispose();
    super.dispose();
  }

  Future<void> _loadCategories() async {
    try {
      final auth = context.read<AuthState>();
      final data = await auth.api.get('support/categories', token: auth.token);
      if (!mounted) return;
      setState(() {
        _categories = asMapList(data);
        _loadingCategories = false;
        if (_categoryId == null && _categories.isNotEmpty) {
          _categoryId = (_categories.first['id'] as num?)?.toInt();
        }
      });
    } catch (_) {
      if (mounted) setState(() => _loadingCategories = false);
    }
  }

  Future<void> _submit() async {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    setState(() => _saving = true);
    try {
      final auth = context.read<AuthState>();
      await auth.api.post('support/tickets', {
        if (_categoryId != null) 'support_category_id': _categoryId,
        'subject': _subject.text.trim(),
        'message': _message.text.trim(),
        'priority': _priority,
      }, token: auth.token);
      if (!mounted) return;
      showSuccess(context, 'Ticket created.');
      Navigator.of(context).pop(true);
    } catch (e) {
      if (mounted) showApiError(context, e);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('New support ticket')),
      body: Form(
        key: _formKey,
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            if (_loadingCategories)
              const Padding(
                padding: EdgeInsets.only(bottom: 12),
                child: LinearProgressIndicator(),
              ),
            DropdownButtonFormField<int>(
              initialValue: _categoryId,
              decoration: const InputDecoration(
                labelText: 'Category',
                prefixIcon: Icon(Icons.support_agent, size: 20),
              ),
              items: _categories
                  .map(
                    (c) => DropdownMenuItem<int>(
                      value: (c['id'] as num?)?.toInt(),
                      child: Text(
                        c['name']?.toString() ?? 'Category',
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                  )
                  .toList(),
              onChanged: (v) => setState(() => _categoryId = v),
            ),
            const SizedBox(height: 14),
            AppTextField(
              controller: _subject,
              label: 'Subject',
              hint: 'Brief summary of your issue',
              prefixIcon: Icons.title,
              validator: (v) {
                if (v == null || v.trim().isEmpty) return 'Required';
                if (v.trim().length > 200) return 'Max 200 characters';
                return null;
              },
            ),
            const SizedBox(height: 14),
            DropdownButtonFormField<String>(
              initialValue: _priority,
              decoration: const InputDecoration(
                labelText: 'Priority',
                prefixIcon: Icon(Icons.flag_outlined, size: 20),
              ),
              items: _priorities
                  .map(
                    (p) => DropdownMenuItem(
                      value: p,
                      child: Text(p[0].toUpperCase() + p.substring(1)),
                    ),
                  )
                  .toList(),
              onChanged: (v) => setState(() => _priority = v ?? 'medium'),
            ),
            const SizedBox(height: 14),
            AppTextField(
              controller: _message,
              label: 'Describe your issue',
              hint: 'Tell us what happened and what you expected…',
              prefixIcon: Icons.notes,
              maxLines: 6,
              validator: (v) {
                if (v == null || v.trim().isEmpty) return 'Required';
                if (v.trim().length > 5000) return 'Max 5000 characters';
                return null;
              },
            ),
            const SizedBox(height: 20),
            AppButton(
              label: 'Submit ticket',
              icon: Icons.send,
              loading: _saving,
              onPressed: _submit,
            ),
            const SizedBox(height: 24),
          ],
        ),
      ),
    );
  }
}
