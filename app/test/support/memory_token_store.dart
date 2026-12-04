import 'package:addar_ghor/network/session_token_store.dart';
import 'package:addar_ghor/network/session_tokens.dart';

class MemoryTokenStore implements SessionTokenStore {
  MemoryTokenStore([this.tokens]);

  SessionTokens? tokens;

  @override
  Future<SessionTokens?> read() async => tokens;

  @override
  Future<void> write(SessionTokens? tokens) async {
    this.tokens = tokens;
  }
}
