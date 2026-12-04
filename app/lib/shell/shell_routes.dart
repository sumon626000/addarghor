import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../l10n/generated/app_localizations.dart';
import '../account/account_settings.dart';
import '../account/otp_screen.dart';
import '../account/profile_setup.dart';
import '../community/community_feed.dart';
import '../community/notice_inbox.dart';
import '../groups/discussion_list.dart';
import '../full/email_otp_screen.dart';
import '../full/store_front.dart';
import '../full/rewards_and_refunds.dart';
import '../private_chat/private_inbox.dart';
import '../support/help_documents.dart';
import '../support/support_center.dart';
import '../music/music_library.dart';
import '../library/library_shelf.dart';
import '../membership/package_catalog.dart';
import '../membership/payment_history.dart';
import 'shell_pages.dart';
import 'shell_state.dart';
import 'shell_tabs.dart';

enum ShellTab {
  home('/home', Icons.home_outlined, Icons.home),
  groups('/groups', Icons.groups_outlined, Icons.groups),
  chat('/chat', Icons.forum_outlined, Icons.forum),
  books('/books', Icons.menu_book_outlined, Icons.menu_book),
  music('/music', Icons.headphones_outlined, Icons.headphones),
  profile('/profile', Icons.person_outline, Icons.person);

  const ShellTab(this.path, this.icon, this.selectedIcon);
  final String path;
  final IconData icon;
  final IconData selectedIcon;

  String label(AppLocalizations strings) => switch (this) {
    home => strings.tabHome,
    groups => strings.tabGroups,
    chat => strings.tabChat,
    books => strings.tabBooks,
    music => strings.tabMusic,
    profile => strings.tabProfile,
  };

  String detail(AppLocalizations strings) => switch (this) {
    home => strings.tabHomeEmpty,
    groups => strings.tabGroupsEmpty,
    chat => strings.tabChatEmpty,
    books => strings.tabBooksEmpty,
    music => strings.tabMusicEmpty,
    profile => strings.tabProfileEmpty,
  };
}

GoRouter createShellRouter(ShellController controller, {String initial = '/'}) {
  return GoRouter(
    initialLocation: initial,
    refreshListenable: controller,
    redirect: (_, state) {
      final path = state.uri.path;
      final intended = state.uri.queryParameters['to'];
      final home = ShellTab.home.path;
      final target = ShellTab.values.any((tab) => tab.path == intended)
          ? intended!
          : ShellTab.values.any((tab) => tab.path == path)
          ? path
          : home;
      final query = target == home ? '' : '?to=$target';
      if (!controller.ready) return path == '/' ? null : '/$query';
      if (!controller.onboarded) {
        return path == '/language' || path == '/intro'
            ? null
            : '/language$query';
      }
      final access = controller.access;
      if (access == MemberAccess.signedOut) {
        return path == '/sign-in' ? null : '/sign-in?to=$target';
      }
      if (path == '/account' && controller.account != null) return null;
      if (access == MemberAccess.profileRequired) {
        return path == '/create-profile' ? null : '/create-profile?to=$target';
      }
      if (access == MemberAccess.restricted) return '/account';
      if (path == '/support' && controller.memberApi != null) return null;
      if (controller.account?.policyConsentRequired == true) {
        return path == '/policies-required' ? null : '/policies-required$query';
      }
      if (const [
            '/addas',
            '/announcements',
            '/notifications',
            '/payment-history',
          ].contains(path) &&
          controller.memberApi != null) {
        return null;
      }
      if (path == '/membership' && controller.account != null) return null;
      if (access == MemberAccess.membershipRequired) {
        return path == '/membership' ? null : '/membership?to=$target';
      }
      if (path == '/full-store' || path == '/full-refunds') {
        if (!controller.fullFlag('shop_emoji') &&
            !controller.fullFlag('paid_books_store')) {
          return home;
        }
      }
      if (path == '/full-rewards' && !controller.fullFlag('gamification')) {
        return home;
      }
      if (path == '/' ||
          path == '/language' ||
          path == '/intro' ||
          path == '/sign-in' ||
          path == '/create-profile' ||
          path == '/account' ||
          path == '/membership' ||
          path == '/policies-required') {
        return target;
      }
      return null;
    },
    errorBuilder: (_, _) => const RouteIssue(),
    routes: [
      GoRoute(path: '/', builder: (_, _) => const ShellSplash()),
      GoRoute(
        path: '/full-store',
        builder: (_, _) => StoreFront(controller: controller),
      ),
      GoRoute(
        path: '/full-rewards',
        builder: (_, _) => RewardsAndRefunds(api: controller.memberApi!.client),
      ),
      GoRoute(
        path: '/full-refunds',
        builder: (_, _) =>
            RewardsAndRefunds(api: controller.memberApi!.client, refunds: true),
      ),
      GoRoute(path: '/language', builder: (_, _) => LanguageSetup(controller)),
      GoRoute(path: '/intro', builder: (_, _) => IntroPages(controller)),
      GoRoute(
        path: '/sign-in',
        builder: (_, _) => controller.memberApi == null
            ? AccessScreen(controller: controller)
            : controller.emailOtp
            ? EmailOtpScreen(controller: controller, api: controller.memberApi!)
            : OtpScreen(controller: controller, api: controller.memberApi!),
      ),
      GoRoute(
        path: '/create-profile',
        builder: (_, _) =>
            ProfileSetup(controller: controller, api: controller.memberApi!),
      ),
      GoRoute(
        path: '/account',
        builder: (_, _) => controller.memberApi == null
            ? AccessScreen(controller: controller)
            : AccountSettings(
                controller: controller,
                api: controller.memberApi!,
              ),
      ),
      GoRoute(
        path: '/membership',
        builder: (_, _) => controller.memberApi == null
            ? AccessScreen(controller: controller, membership: true)
            : PackageCatalog(
                controller: controller,
                api: controller.memberApi!.client,
              ),
      ),
      for (final kind in [
        CommunityFeedKind.addas,
        CommunityFeedKind.announcements,
      ])
        GoRoute(
          path: '/${kind.name}',
          builder: (_, state) => CommunityFeed(
            key: ValueKey(state.uri),
            api: controller.memberApi!.client,
            kind: kind,
            focus: int.tryParse(state.uri.queryParameters['id'] ?? ''),
            startWithBookings: state.uri.queryParameters['mine'] == '1',
          ),
        ),
      GoRoute(
        path: '/notifications',
        builder: (_, state) => NoticeInbox(
          key: ValueKey(state.uri),
          api: controller.memberApi!.client,
          focus: int.tryParse(state.uri.queryParameters['id'] ?? ''),
        ),
      ),
      GoRoute(
        path: '/support',
        builder: (_, state) => SupportCenter(
          api: controller.memberApi!.client,
          ticket: int.tryParse(state.uri.queryParameters['id'] ?? ''),
        ),
      ),
      GoRoute(
        path: '/policies-required',
        builder: (_, _) => HelpDocuments(
          api: controller.memberApi!.client,
          onAccepted: controller.refreshAccount,
        ),
      ),
      GoRoute(
        path: '/payment-history',
        builder: (_, _) => PaymentHistory(
          controller: controller,
          api: controller.memberApi!.client,
        ),
      ),
      StatefulShellRoute.indexedStack(
        builder: (_, _, navigation) =>
            ShellTabs(controller: controller, navigation: navigation),
        branches: [
          for (final tab in ShellTab.values)
            StatefulShellBranch(
              routes: [
                GoRoute(
                  path: tab.path,
                  builder: (_, _) {
                    final api = controller.memberApi?.client;
                    final member = controller.account?.id;
                    if (tab == ShellTab.home && api != null) {
                      return CommunityFeed(
                        api: api,
                        kind: CommunityFeedKind.home,
                      );
                    }
                    if (tab == ShellTab.groups &&
                        api != null &&
                        member != null) {
                      return DiscussionList(
                        key: ValueKey(member),
                        api: api,
                        memberId: member,
                        emoji: controller.fullFlag('shop_emoji'),
                        reactions: controller.fullFlag('gamification'),
                      );
                    }
                    if (tab == ShellTab.chat && api != null && member != null) {
                      return PrivateInbox(
                        key: ValueKey(member),
                        api: api,
                        member: member,
                        emoji: controller.fullFlag('shop_emoji'),
                        reactions: controller.fullFlag('gamification'),
                      );
                    }
                    if (tab == ShellTab.books &&
                        api != null &&
                        member != null) {
                      return LibraryShelf(
                        key: ValueKey(member),
                        api: api,
                        member: member,
                      );
                    }
                    if (tab == ShellTab.music &&
                        api != null &&
                        member != null) {
                      return MusicLibrary(key: ValueKey(member), api: api);
                    }
                    return TabLanding(controller: controller, tab: tab);
                  },
                ),
              ],
            ),
        ],
      ),
    ],
  );
}
