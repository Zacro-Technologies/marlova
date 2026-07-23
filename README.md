# Marlova

Marlova is a mobile-first PWA that turns a meal photo and a small amount of context into a reviewable nutrition estimate. This repository implements the July 2026 MVP specification with a React 19/Vite PWA and a Laravel 13 REST API boundary.

## What is ready

- Responsive PWA shell, install manifest, service worker, update prompt, and branded assets.
- Registration/login preview, 18+ confirmation, resumable onboarding, metric/imperial profile entry, deterministic goal recommendation, optional macros, hand measurement, and tutorial.
- Daily calorie/macro accounting with the specified order-independent water-filling allocation algorithm.
- Camera/library input, JPEG/PNG/WebP decoding, orientation correction, resize to 1,600 px, JPEG re-encoding, SHA-256, EXIF removal through re-encoding, and temporary IndexedDB persistence.
- Prepared and commercial meal flows, structured estimate review, correction/refinement, immutable versions, confirmation, history, activity, settings, export, image deletion, and account deletion UI.
- Versioned OpenAPI and JSON Schema contracts, provider prompts, unit tests, and CI.
- Local demo analysis provider behind the same conceptual boundary as the production Gemini adapter.

The browser demo is deliberately labeled through implementation metadata (`demo-provider-v1`); it does not call Gemini or claim that a local heuristic is a production analysis.

## Local setup

Requirements: Node 20.19+ and PHP 8.4+ with Composer.

```bash
npm install
npm run dev
```

The Vite app runs at `http://127.0.0.1:4173`. Choose **Explore the demo** for a local-only populated experience that does not require the API.

Useful checks:

```bash
npm run typecheck
npm run lint
npm test
npm run build
```

Create a single-origin Laravel + PWA release artifact with:

```bash
./scripts/package-release.sh
```

The artifact is written to `build/release/marlova`. It contains Laravel, production Composer dependencies, and the PWA build copied into Laravel's public directory. Production `.env` and writable storage are deliberately excluded.

For normal accounts and full REST integration, start the API in a second terminal:

```bash
cd apps/api
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate --seed
php artisan test
php artisan serve
```

Vite proxies `/api` and `/sanctum` to `http://127.0.0.1:8000`. With the default log mailer, verification and password-reset emails are written to `apps/api/storage/logs/laravel.log`.

SQLite is suitable for local tests. Production is specified for MySQL 8.4 and must use private ConoHa Object Storage plus a paid Gemini project.

## Repository map

```text
apps/web/       React + TypeScript PWA
apps/api/       Laravel 13 REST API
contracts/      OpenAPI and AI JSON Schemas
prompts/        Versioned AI prompt contracts
docs/           ADRs, privacy flow, analytics dictionary, and operations notes
.github/        CI and deployment workflow skeletons
```

## Production credentials

Never put production credentials in Vite variables or commit them. The production integration requires:

- ConoHa WING SSH/SFTP and portal access for PHP, document-root, rewrite, upload/time limit, outbound HTTPS, and cron verification.
- MySQL database credentials.
- ConoHa Object Storage endpoint, region, bucket, access key, and secret.
- A paid Gemini API project/key and approved model configuration.
- SMTP, monitoring, analytics, domain/DNS, and TLS access.

See [hosting-feasibility.md](docs/architecture-decisions/0001-conoha-wing-hosting-feasibility.md) for the exact access-dependent checks.

## Safety and product position

Marlova reports estimates for personal nutrition tracking. It is not medical advice, a diagnostic service, or a clinical product. Production registration must enforce 18+, and provider/legal terms must be reviewed again immediately before launch.
