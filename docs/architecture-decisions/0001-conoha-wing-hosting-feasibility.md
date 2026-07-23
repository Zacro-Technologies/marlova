# ADR-0001: ConoHa WING hosting feasibility

Status: **blocked on production-like access**  
Date: 2026-07-22

## Decision context

The MVP targets ConoHa WING shared hosting. The application therefore uses a statically built React PWA, a request/response Laravel API, MySQL, private object storage, and cron-safe cleanup commands. It does not depend on Node SSR, permanent queue workers, Redis, WebSockets, or Laravel Horizon.

## Verified locally

- The frontend builds to static hashed assets and a service worker.
- Laravel targets PHP 8.4-compatible code.
- AI analysis is represented as an idempotent synchronous application action with bounded provider timeouts.
- External provider/storage calls are isolated behind interfaces.
- The database remains transaction-free during external network calls.

## Checks requiring ConoHa access

| Check | Evidence to capture | Status |
|---|---|---|
| PHP runtime | CLI and web `PHP_VERSION`; required extensions | Pending |
| Public root | Domain exposes Laravel `public/` only | Pending |
| Rewrites | `/api`, Sanctum, assets, and SPA history fallback all resolve | Pending |
| Limits | `upload_max_filesize`, `post_max_size`, `max_execution_time`, proxy timeout | Pending |
| Outbound HTTPS | Successful calls to Gemini and Object Storage endpoints | Pending |
| Private objects | Put/get/delete and short-lived signed access | Pending |
| Deployment | SSH/SFTP, CLI PHP path, Composer feasibility, writable storage | Pending |
| Scheduler | Cron can run `php artisan schedule:run` every minute or documented alternative | Pending |
| Release layout | Symlink activation supported, or atomic upload fallback chosen | Pending |

## Access needed

Provide one of these:

1. A staging SSH account plus the ConoHa portal/object-storage credentials through a secure channel; or
2. Permission to use the signed-in ConoHa portal through computer-use, plus a temporary staging SSH key/account.

Do not send secrets in chat. Use the organization’s approved credential manager or an ephemeral scoped credential.

## Consequences

Full production integration and deployment must not be represented as complete until each pending check has captured evidence. If analysis P95 approaches the verified request limit, or cron/private-storage behavior is inadequate, move Laravel or the analysis worker to the documented container/VPS migration boundary without changing `/api/v1`.
