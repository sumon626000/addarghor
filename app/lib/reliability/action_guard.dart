/// A single in-flight action per instance. Reuse the instance across rebuilds.
/// Financial retries still require server reconciliation and a stable operation ID.
class ActionGuard {
  bool _busy = false;
  bool get busy => _busy;
  Future<T?> run<T>(Future<T> Function() action) async {
    if (_busy) return null;
    _busy = true;
    try { return await action(); } finally { _busy = false; }
  }
}
