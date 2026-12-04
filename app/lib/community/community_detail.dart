part of 'community_feed.dart';

class _CommunityDetail extends StatefulWidget {
  const _CommunityDetail({
    required this.title,
    required this.body,
    required this.date,
    required this.venue,
    required this.link,
    required this.api,
    required this.item,
    required this.canChange,
    required this.booked,
  });

  final String title;
  final String body;
  final String? date;
  final String? venue;
  final Uri? link;
  final ApiClient api;
  final Map<String, dynamic> item;
  final bool canChange;
  final bool booked;

  @override
  State<_CommunityDetail> createState() => _CommunityDetailState();
}

class _CommunityDetailState extends State<_CommunityDetail> {
  bool _meal = false;
  bool _busy = false;
  bool _failed = false;

  Future<void> _reserve() async {
    final l = AppLocalizations.of(context)!;
    if (widget.booked) {
      final cancel = await showDialog<bool>(
        context: context,
        builder: (_) => AppDialog(
          title: l.communityCancel,
          message: l.communityCancelConfirm,
          cancel: l.communityKeep,
          confirm: l.communityCancel,
          destructive: true,
        ),
      );
      if (!mounted || cancel != true) return;
    }
    setState(() {
      _busy = true;
      _failed = false;
    });
    try {
      await widget.api.send(
        widget.booked ? 'DELETE' : 'POST',
        '/api/v1/addas/${widget.item['id']}/booking',
        body: widget.booked ? null : {'night_meal': _meal},
        authenticated: true,
      );
      if (mounted) Navigator.of(context).pop(true);
    } on Exception {
      if (mounted) {
        setState(() {
          _failed = true;
          _busy = false;
        });
      }
    }
  }

  Future<void> _calendar() async {
    final l = AppLocalizations.of(context)!;
    final start = DateTime.tryParse(widget.item['starts_at']?.toString() ?? '');
    if (start == null) return;
    try {
      final opened = await const MethodChannel('addar/community')
          .invokeMethod<bool>('openCalendar', {
            'title': widget.title,
            'venue': widget.venue,
            'start': start.millisecondsSinceEpoch,
          });
      if (opened == true) return;
    } on Exception {
      // The calendar handler is optional on the device.
    }
    if (mounted) {
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text(l.communityCalendarUnavailable)));
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    return Scaffold(
      appBar: AppBar(title: Text(widget.title)),
      body: SafeArea(
        child: ListView(
          padding: AppSpace.padding,
          children: [
            if (widget.date case final date?) Text(date),
            if (widget.venue case final venue?) Text(venue),
            const SizedBox(height: AppSpace.md),
            SelectableText(widget.body),
            if (widget.booked && widget.item['status'] == 'open')
              AppButton(label: l.communityCalendar, onPressed: _calendar),
            if (widget.link case final link?)
              AppButton(
                label: l.communityOpenLink,
                onPressed: () async {
                  final opened = await launchUrl(
                    link,
                    mode: LaunchMode.externalApplication,
                  );
                  if (!opened && mounted) setState(() => _failed = true);
                },
              ),
            if (_failed)
              Text(
                widget.canChange
                    ? l.communityBookingError
                    : l.serverUnavailable,
              ),
            if (widget.canChange &&
                !widget.booked &&
                widget.item['night_meal'] == true)
              CheckboxListTile(
                value: _meal,
                title: Text(l.communityMeal),
                onChanged: _busy
                    ? null
                    : (value) => setState(() => _meal = value ?? false),
              ),
            if (widget.canChange)
              AppButton(
                label: widget.booked ? l.communityCancel : l.communityBook,
                onPressed: _busy ? null : _reserve,
              ),
          ],
        ),
      ),
    );
  }
}
