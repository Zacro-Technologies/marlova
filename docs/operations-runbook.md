# Operations runbook

## AI outage or elevated failures

1. Confirm provider status without logging raw requests.
2. Inspect failure category, model, attempt count, and latency aggregates.
3. Disable automatic retries for authentication/configuration and safety failures.
4. Preserve meal drafts and return the standard retryable error envelope for 429/5xx/timeouts.
5. If sustained, show a service notice and pause analysis while leaving dashboard/history available.

## Object storage failure

Reject new analysis if its required image is not durably uploaded. Meal or account deletion hides data from active totals immediately, records cleanup pending, and retries object deletion through the scheduler. Alert when the cleanup backlog exceeds the approved threshold.

## Database failure

Fail readiness, stop mutations, preserve browser drafts, and do not attempt external provider calls. Restore only from a verified backup and document the recovery point.

## Credential rotation

Create the replacement credential with least privilege, deploy it to staging, verify, deploy production, revoke the prior credential, then check logs for authentication failures. Never print or commit the values.

## Deployment and rollback

Build immutable artifacts in CI. Upload a new release, attach shared `.env` and writable storage, run forward-compatible migrations, optimize Laravel, activate the release, and smoke-test health, login, `/me`, upload, and daily summary. Roll back application code by reactivating the previous release. Avoid destructive database rollback.

## Scheduled work

- Hourly: expired draft image deletion and failed object-deletion retries.
- Daily: idempotency expiry, cleanup backlog, storage growth, and operational aggregation.
- On prompt/model/preprocessing change: run the AI evaluation gate, never as production cron work.
