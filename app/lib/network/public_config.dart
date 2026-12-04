import '../shell/shell_state.dart';
import 'api_client.dart';
import 'public_cache.dart';

PublicCache<NavStyle> publicConfigCache(
  ApiClient client,
  Uri origin, {
  PublicCacheStore? store,
}) {
  return PublicCache<NavStyle>(
    store: store ?? HivePublicCache(),
    key: 'public-config-v2:${origin.origin}',
    decode: (value) {
      if (value is! Map) return null;
      final flags = value['flags'];
      final style =
          (flags is Map ? flags['nav_style'] : null) ?? value['nav_style'];
      return switch (style) {
        'six_tabs' => NavStyle.sixTabs,
        'five_tabs_profile_top' => NavStyle.fiveTabsProfileTop,
        _ => null,
      };
    },
    fetch: () => client.get('/api/v1/config'),
  );
}
