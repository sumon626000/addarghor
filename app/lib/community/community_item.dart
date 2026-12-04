part of 'community_feed.dart';

class _CommunityItem extends StatelessWidget {
  const _CommunityItem({
    required this.item,
    required this.isAdda,
    required this.api,
    required this.onChange,
  });

  final Map<String, dynamic> item;
  final bool isAdda;
  final ApiClient api;
  final Future<void> Function() onChange;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final fmt = AppFormats(Localizations.localeOf(context));
    String translation(String key) {
      final value = item[key] as Map?;
      return (value?[fmt.locale.languageCode] ?? value?['en'] ?? '').toString();
    }

    final starts = DateTime.tryParse(
      item['starts_at']?.toString() ?? '',
    )?.toLocal();
    final date = starts == null
        ? null
        : '${fmt.date(starts)} · ${TimeOfDay.fromDateTime(starts).format(context)}';
    final booked = item['my_reservation'] == 1;
    final seats = isAdda
        ? (item['seats'] as int) - (item['reserved'] as int)
        : 0;
    final open = item['status'] == 'open';
    final cutoff = DateTime.tryParse(
      (booked ? item['cancellation_closes_at'] : item['booking_closes_at'])
              ?.toString() ??
          '',
    );
    final canChange =
        isAdda &&
        open &&
        cutoff != null &&
        cutoff.isAfter(DateTime.now()) &&
        (booked || seats > 0);
    final label = switch (item['kind']) {
      'live' => l.communityLive,
      'question' => l.communityQuestion,
      'good_work' => l.communityGoodWork,
      'quote' => l.fullQuote,
      _ => null,
    };
    final link = Uri.tryParse(item['url']?.toString() ?? '');
    final live = item['kind'] == 'live';
    final announcement = item['kind'] == 'announcement';
    return AppCard(
      child: ListTile(
        contentPadding: EdgeInsets.zero,
        leading: item['pinned'] == true
            ? const Icon(Icons.push_pin_outlined)
            : null,
        trailing: const Icon(Icons.chevron_right),
        title: Text(translation('title')),
        subtitle: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              [
                ?label,
                ?date,
                if (isAdda) translation('venue'),
                if (isAdda && open)
                  l.communitySeats(
                    fmt.number(seats),
                    fmt.number(item['seats'] as int),
                  ),
                if (isAdda && item['status'] == 'cancelled')
                  l.communityCancelled,
                if (booked) l.communityBooked,
                if (announcement && item['read_at'] == null) l.communityUnread,
              ].join('\n'),
            ),
            if (live && starts != null) _LiveCountdown(start: starts),
          ],
        ),
        onTap: () async {
          if (announcement && item['read_at'] == null) {
            try {
              await api.send(
                'PUT',
                '/api/v1/announcements/${item['id']}/read',
                authenticated: true,
              );
              item['read_at'] = DateTime.now().toIso8601String();
            } on Exception {
              // Opening the available text still works when the read update fails.
            }
          }
          if (!context.mounted) return;
          final changed = await Navigator.of(context).push<bool>(
            MaterialPageRoute(
              builder: (_) => _CommunityDetail(
                title: translation('title'),
                body: translation('body'),
                date: date,
                venue: isAdda ? translation('venue') : null,
                link: link?.scheme == 'https' ? link : null,
                api: api,
                item: item,
                canChange: canChange,
                booked: booked,
              ),
            ),
          );
          if (changed == true || announcement) await onChange();
        },
      ),
    );
  }
}

class _LiveCountdown extends StatefulWidget {
  const _LiveCountdown({required this.start});

  final DateTime start;

  @override
  State<_LiveCountdown> createState() => _LiveCountdownState();
}

class _LiveCountdownState extends State<_LiveCountdown> {
  late final Timer _clock;

  @override
  void initState() {
    super.initState();
    _clock = Timer.periodic(const Duration(minutes: 1), (_) => setState(() {}));
  }

  @override
  void dispose() {
    _clock.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final left = widget.start.difference(DateTime.now());
    if (left.isNegative) return const SizedBox.shrink();
    final fmt = AppFormats(Localizations.localeOf(context));
    return Text(
      AppLocalizations.of(context)!.communityLiveCountdown(
        fmt.number(left.inHours),
        fmt.number(left.inMinutes.remainder(60)),
      ),
    );
  }
}
