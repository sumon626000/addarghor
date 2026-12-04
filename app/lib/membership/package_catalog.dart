import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../account/account_scaffold.dart';
import '../design/app_theme.dart';
import '../design/controls.dart';
import '../design/states.dart';
import '../l10n/app_formats.dart';
import '../l10n/generated/app_localizations.dart';
import '../network/api_client.dart';
import '../network/public_cache.dart';
import '../shell/shell_state.dart';
import 'checkout.dart';
import 'payment_history.dart';

typedef CatalogPackage = ({
  Map<String, dynamic> names,
  Map<String, dynamic> descriptions,
  String kind,
  String? code,
  int price,
  int? months,
  int? total,
  int? monthly,
  bool includesRegistration,
});

PublicCache<List<CatalogPackage>> packageCatalogCache(
  ApiClient client, {
  PublicCacheStore? store,
}) {
  return PublicCache(
    store: store ?? HivePublicCache(),
    key: 'membership-packages-v1:${client.origin}',
    decode: decodePackageCatalog,
    fetch: () => client.get('/api/v1/packages'),
  );
}

List<CatalogPackage>? decodePackageCatalog(Object? payload) {
  if (payload is! Map || payload['packages'] is! List) return null;
  final packages = <CatalogPackage>[];
  for (final item in payload['packages'] as List) {
    if (item is! Map ||
        item['currency'] != 'BDT' ||
        item['name'] is! Map ||
        item['description'] is! Map ||
        item['price_bdt'] is! int ||
        item['kind'] is! String ||
        (item['price_bdt'] as int) < 0) {
      return null;
    }
    final names = (item['name'] as Map).cast<String, dynamic>();
    final descriptions = (item['description'] as Map).cast<String, dynamic>();
    if (!['bn', 'en'].every(
      (locale) => names[locale] is String && descriptions[locale] is String,
    )) {
      return null;
    }
    packages.add((
      names: names,
      descriptions: descriptions,
      kind: item['kind'] as String,
      code: item['code'] is String ? item['code'] as String : null,
      price: item['price_bdt'] as int,
      months: item['duration_months'] is int
          ? item['duration_months'] as int
          : null,
      total: item['booking_total'] is int ? item['booking_total'] as int : null,
      monthly: item['booking_per_month'] is int
          ? item['booking_per_month'] as int
          : null,
      includesRegistration: item['includes_registration'] == true,
    ));
  }
  return packages;
}

class PackageCatalog extends StatefulWidget {
  const PackageCatalog({
    required this.controller,
    required this.api,
    this.cache,
    super.key,
  });

  final ShellController controller;
  final ApiClient api;
  final PublicCache<List<CatalogPackage>>? cache;

  @override
  State<PackageCatalog> createState() => _PackageCatalogState();
}

class _PackageCatalogState extends State<PackageCatalog> {
  late final _cache = widget.cache ?? packageCatalogCache(widget.api);
  late Stream<List<CatalogPackage>> _updates = _cache.watch();

  void _retry() => setState(() {
    _updates = Stream.fromFuture(
      _cache.refresh(),
    ).where((items) => items != null).cast();
  });

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final locale = Localizations.localeOf(context);
    final format = AppFormats(locale);
    String translated(Map<String, dynamic> map) =>
        map[locale.languageCode] as String? ?? map['en'] as String;
    return StreamBuilder<List<CatalogPackage>>(
      stream: _updates,
      builder: (context, snapshot) {
        final items = snapshot.data;
        final checking =
            snapshot.connectionState != ConnectionState.done && items == null;
        return AccountScaffold(
          controller: widget.controller,
          title: l.packagesTitle,
          children: [
            if (widget.controller.connection == ShellConnection.offline)
              OfflineBanner(message: l.shellOffline),
            if (checking) SkeletonList(label: l.checkingConnection),
            if (!checking && items == null)
              ErrorRetry(
                message: l.serverUnavailable,
                retryLabel: l.retry,
                onRetry: _retry,
              ),
            if (items != null && items.isEmpty)
              EmptyState(title: l.packagesTitle, message: l.packagesEmpty),
            for (final item in items ?? const <CatalogPackage>[])
              AppCard(
                onTap: () => showModalBottomSheet<void>(
                  context: context,
                  showDragHandle: true,
                  isScrollControlled: true,
                  builder: (sheet) => SafeArea(
                    child: SingleChildScrollView(
                      padding: AppSpace.padding,
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Text(
                            translated(item.names),
                            style: Theme.of(sheet).textTheme.headlineSmall,
                          ),
                          const SizedBox(height: AppSpace.md),
                          Text(translated(item.descriptions)),
                          Text(format.bdt(item.price * 100)),
                          if (item.months case final months?)
                            Text(l.packageDuration(format.number(months))),
                          if (item.total case final total?)
                            Text(l.packageTotal(format.number(total))),
                          if (item.monthly case final monthly?)
                            Text(l.packageMonthly(format.number(monthly))),
                          if (item.includesRegistration)
                            Text(l.packageRegistrationIncluded),
                          if ((item.kind == 'membership' ||
                                  item.kind == 'single_adda') &&
                              item.code != null)
                            AppButton(
                              label: l.payCheckout,
                              onPressed: () {
                                Navigator.pop(sheet);
                                Navigator.of(context).push(
                                  MaterialPageRoute(
                                    builder: (_) => CheckoutPage(
                                      controller: widget.controller,
                                      api: widget.api,
                                      packageCode: item.code,
                                      packageName: translated(item.names),
                                    ),
                                  ),
                                );
                              },
                            ),
                        ],
                      ),
                    ),
                  ),
                ),
                child: ListTile(
                  contentPadding: EdgeInsets.zero,
                  title: Text(translated(item.names)),
                  subtitle: Text(format.bdt(item.price * 100)),
                  trailing: const Icon(Icons.chevron_right),
                ),
              ),
            AppButton(
              label: l.communityAddas,
              action: AppAction.secondary,
              onPressed: () => context.push('/addas'),
            ),
            AppButton(
              label: l.noticeTitle,
              action: AppAction.secondary,
              onPressed: () => context.push('/notifications'),
            ),
            AppButton(
              label: l.payHistory,
              action: AppAction.secondary,
              onPressed: () => Navigator.of(context).push(
                MaterialPageRoute(
                  builder: (_) => PaymentHistory(
                    controller: widget.controller,
                    api: widget.api,
                  ),
                ),
              ),
            ),
            AppButton(
              label: l.authAccount,
              action: AppAction.secondary,
              onPressed: () => context.go('/account'),
            ),
          ],
        );
      },
    );
  }
}
