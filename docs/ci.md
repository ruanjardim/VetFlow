# Continuous Integration

VetFlow runs CI on every pull request and on pushes to `main` or
`0-hostinger-production`. A newer run for the same pull request or branch
cancels the obsolete run so the full Laravel suite is not executed twice.

## Workflow

The GitHub Actions workflow lives at:

```text
.github/workflows/ci.yml
```

It validates:

- The project documentation indexes resolve to existing local files and the
  current status/roadmap agree on Hostinger production and the implemented,
  bounded offline-PDV scope.
- PHP dependencies can be installed.
- Locked PHP dependencies have no known Composer advisory.
- Changed PHP files satisfy Pint formatting on pull requests and production
  pushes.
- Node dependencies can be installed.
- Production Node dependencies have no high-or-greater npm advisory.
- Laravel can boot with the example environment.
- Database migrations run on SQLite.
- Feature/unit tests pass.
- Vite production assets build.
- The complete migration history also applies cleanly to PostgreSQL 16 in a
  separate job.

The main test/build job has a 30-minute timeout and the PostgreSQL migration
job has a 15-minute timeout. These limits are safeguards against stuck runners,
not expected execution times.

## Scheduled Dependency Audit

The lightweight security workflow lives at:

```text
.github/workflows/security-audit.yml
```

It runs daily at `09:23 UTC` and can also be started with `workflow_dispatch`.
Composer and npm run as independent read-only jobs, each with a 10-minute
timeout, so a failure in one ecosystem does not hide the result from the other.
The workflow audits only the committed lock files and does not install or
execute third-party application packages.

- Composer evaluates every locked PHP dependency against the current advisory
  database.
- npm evaluates production dependencies and fails for high-or-greater
  advisories.

The regular CI keeps the same audits before tests and builds. The scheduled
workflow closes the gap between code changes by detecting newly published
advisories even when the repository has no new pull request.

## Local Equivalent

Run these commands before pushing:

```bash
php scripts/verify-project-state.php
composer validate --no-check-publish
composer audit --locked --no-interaction
composer install
npm ci
npm audit --package-lock-only --omit=dev --audit-level=high
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan test
npm run build
```

## Notes

- CI uses SQLite because the repository is already configured for SQLite local
  development, while the dedicated migration job preserves PostgreSQL
  compatibility.
- Hostinger production remains MySQL/MariaDB compatible; the PostgreSQL job is
  an additional portability guard, not a claim about the production database.
- External GTIN providers should remain optional in CI. Tests should not depend
  on live third-party APIs.
- `scripts/verify-project-state.php` intentionally uses only core PHP so it can
  fail fast before Composer and npm installation.
