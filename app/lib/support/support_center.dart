import 'package:flutter/material.dart';

import '../design/app_theme.dart';
import '../design/controls.dart';
import '../design/states.dart';
import '../l10n/generated/app_localizations.dart';
import '../network/api_client.dart';
import 'help_documents.dart';

class SupportCenter extends StatefulWidget {
  const SupportCenter({required this.api, this.ticket, super.key});
  final ApiClient api;
  final int? ticket;

  @override
  State<SupportCenter> createState() => _SupportCenterState();
}

class _SupportCenterState extends State<SupportCenter> {
  late Future<Map<String, dynamic>> _rows = _read();
  int _page = 1;

  Future<Map<String, dynamic>> _read() => widget.api.get(
    widget.ticket == null
        ? '/api/v1/tickets?page=$_page'
        : '/api/v1/tickets/${widget.ticket}?page=$_page',
    authenticated: true,
  );

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    return Scaffold(
      appBar: AppBar(title: Text(l.helpTickets)),
      body: ListView(
        padding: AppSpace.padding,
        children: [
          if (widget.ticket == null) ...[
            AppButton(
              label: l.helpNewTicket,
              onPressed: () async {
                await Navigator.of(context).push<void>(
                  MaterialPageRoute(
                    builder: (_) => SupportForm(api: widget.api),
                  ),
                );
                if (mounted) {
                  setState(() {
                    _page = 1;
                    _rows = _read();
                  });
                }
              },
            ),
            ListTile(
              title: Text(l.helpFaq),
              onTap: () => Navigator.of(context).push<void>(
                MaterialPageRoute(
                  builder: (_) => HelpDocuments(api: widget.api, faq: true),
                ),
              ),
            ),
            ListTile(
              title: Text(l.helpPolicies),
              onTap: () => Navigator.of(context).push<void>(
                MaterialPageRoute(
                  builder: (_) => HelpDocuments(api: widget.api),
                ),
              ),
            ),
          ],
          FutureBuilder(
            future: _rows,
            builder: (context, snapshot) {
              if (snapshot.hasError) {
                return ErrorRetry(
                  message: l.serverUnavailable,
                  retryLabel: l.retry,
                  onRetry: () => setState(() => _rows = _read()),
                );
              }
              final data = snapshot.data;
              if (data == null) {
                return SkeletonList(label: l.checkingConnection);
              }
              final ticket = data['ticket'] as Map?;
              final rows =
                  ((ticket == null ? data['items'] : data['replies']) as List)
                      .cast<Map>();
              return Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  if (ticket != null)
                    AppCard(
                      child: ListTile(
                        title: Text(ticket['subject'] as String),
                        subtitle: Text(ticket['body'] as String),
                      ),
                    ),
                  if (rows.isEmpty)
                    EmptyState(title: l.helpTickets, message: l.communityEmpty),
                  for (final row in rows)
                    AppCard(
                      child: ListTile(
                        title: Text(
                          (ticket == null ? row['subject'] : row['body'])
                              as String,
                        ),
                        subtitle: Text(
                          ticket != null
                              ? (row['created_at'] as String).split(' ').first
                              : switch (row['status']) {
                                  'resolved' => l.helpResolved,
                                  'waiting' => l.helpWaiting,
                                  _ => l.helpOpen,
                                },
                        ),
                        onTap: ticket == null
                            ? () => Navigator.of(context).push<void>(
                                MaterialPageRoute(
                                  builder: (_) => SupportCenter(
                                    api: widget.api,
                                    ticket: row['id'] as int,
                                  ),
                                ),
                              )
                            : null,
                      ),
                    ),
                  if (_page > 1)
                    AppButton(
                      label: l.profilePrevious,
                      onPressed: () => setState(() {
                        _page--;
                        _rows = _read();
                      }),
                    ),
                  if (data['next_page'] case final int page)
                    AppButton(
                      label: l.communityMore,
                      onPressed: () => setState(() {
                        _page = page;
                        _rows = _read();
                      }),
                    ),
                ],
              );
            },
          ),
        ],
      ),
    );
  }
}

class SupportForm extends StatefulWidget {
  const SupportForm({required this.api, this.book, super.key});
  final ApiClient api;
  final int? book;

  @override
  State<SupportForm> createState() => _SupportFormState();
}

class _SupportFormState extends State<SupportForm> {
  final _subject = TextEditingController();
  final _body = TextEditingController();
  final _form = GlobalKey<FormState>();
  late String _kind = widget.book == null ? 'question' : 'copyright';
  bool _busy = false;
  bool _failed = false;

  Future<void> _submit() async {
    if (!_form.currentState!.validate()) return;
    setState(() {
      _busy = true;
      _failed = false;
    });
    try {
      await widget.api.send(
        'POST',
        '/api/v1/tickets',
        authenticated: true,
        body: {
          'subject': _subject.text.trim(),
          'body': _body.text.trim(),
          'kind': _kind,
          if (widget.book != null) 'book_id': widget.book,
        },
      );
      if (mounted) Navigator.of(context).pop();
    } on Exception {
      if (mounted) setState(() => _failed = true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  void dispose() {
    _subject.dispose();
    _body.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final types = {
      'question': l.helpQuestion,
      'complaint': l.helpComplaint,
      'feedback': l.helpFeedback,
      'bug': l.helpBug,
      'copyright': l.helpCopyright,
    };
    return Scaffold(
      appBar: AppBar(title: Text(l.helpNewTicket)),
      body: Form(
        key: _form,
        child: ListView(
          padding: AppSpace.padding,
          children: [
            DropdownButtonFormField<String>(
              initialValue: _kind,
              decoration: InputDecoration(labelText: l.helpType),
              items: [
                for (final type in types.entries)
                  DropdownMenuItem(value: type.key, child: Text(type.value)),
              ],
              onChanged: _busy || widget.book != null
                  ? null
                  : (value) => setState(() => _kind = value ?? 'question'),
            ),
            TextFormField(
              controller: _subject,
              maxLength: 160,
              decoration: InputDecoration(labelText: l.helpSubject),
              validator: (value) => value == null || value.trim().isEmpty
                  ? l.apiValidation
                  : null,
            ),
            TextFormField(
              controller: _body,
              minLines: 3,
              maxLines: 6,
              maxLength: 6000,
              decoration: InputDecoration(labelText: l.helpMessage),
              validator: (value) => value == null || value.trim().isEmpty
                  ? l.apiValidation
                  : null,
            ),
            if (_failed) Text(l.serverUnavailable),
            AppButton(label: l.groupsSend, onPressed: _busy ? null : _submit),
          ],
        ),
      ),
    );
  }
}
