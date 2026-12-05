enum OperationKind { read, mutation, payment }
enum FailureKind { timeout, offline, server, unknown, forbidden, invalid }
enum RecoveryAction { retryRead, reconcile, stop }
RecoveryAction recoveryAction(OperationKind operation, FailureKind failure, int attempt) {
  if (attempt < 0) throw ArgumentError.value(attempt);
  if (!{FailureKind.timeout, FailureKind.offline, FailureKind.server, FailureKind.unknown}.contains(failure)) return RecoveryAction.stop;
  if (operation != OperationKind.read) return RecoveryAction.reconcile;
  return attempt < 3 ? RecoveryAction.retryRead : RecoveryAction.stop;
}
