part of 'discussion_room.dart';

class _DiscussionPeople extends StatefulWidget {
  const _DiscussionPeople({required this.api, required this.path});
  final ApiClient api;
  final String path;

  @override
  State<_DiscussionPeople> createState() => _DiscussionPeopleState();
}

class _DiscussionPeopleState extends State<_DiscussionPeople> {
  late Future<Map<String, dynamic>> _data = _load();
  bool _busy = false;
  bool _failed = false;

  Future<Map<String, dynamic>> _load() =>
      widget.api.get('${widget.path}/members', authenticated: true);

  Future<void> _decide(int member, String status) async {
    setState(() {
      _busy = true;
      _failed = false;
    });
    try {
      await widget.api.send(
        'PUT',
        '${widget.path}/members/$member',
        body: {'status': status},
        authenticated: true,
      );
      if (mounted) setState(() => _data = _load());
    } on Exception {
      if (mounted) setState(() => _failed = true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    return Scaffold(
      appBar: AppBar(title: Text(l.groupsMembers)),
      body: FutureBuilder(
        future: _data,
        builder: (context, snapshot) {
          if (snapshot.hasError) {
            return ErrorRetry(
              message: l.serverUnavailable,
              retryLabel: l.retry,
              onRetry: () => setState(() => _data = _load()),
            );
          }
          final data = snapshot.data;
          if (data == null) return SkeletonList(label: l.checkingConnection);
          final rows = (data['items'] as List).cast<Map>();
          if (rows.isEmpty) {
            return EmptyState(
              title: l.groupsMembers,
              message: l.communityEmpty,
            );
          }
          return ListView(
            padding: AppSpace.padding,
            children: [
              if (_failed) Text(l.serverUnavailable),
              for (final member in rows)
                ListTile(
                  title: Text('@${member['nickname']}'),
                  subtitle: member['status'] == 'pending'
                      ? Wrap(
                          children: [
                            TextButton(
                              onPressed: _busy
                                  ? null
                                  : () => _decide(
                                      member['id'] as int,
                                      'approved',
                                    ),
                              child: Text(l.groupsApprove),
                            ),
                            TextButton(
                              onPressed: _busy
                                  ? null
                                  : () => _decide(
                                      member['id'] as int,
                                      'rejected',
                                    ),
                              child: Text(l.groupsReject),
                            ),
                          ],
                        )
                      : null,
                ),
            ],
          );
        },
      ),
    );
  }
}
