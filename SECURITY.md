# Security Policy

VetFlow handles operational, financial, customer, patient, and clinic data. Security reports should be handled privately and with enough detail to reproduce the issue safely.

## Supported Versions

VetFlow is in active development. Security fixes are prepared in a dedicated
hotfix branch and reviewed against the active `0-hostinger-production` branch.
They must not bypass the normal tenant, regression, dependency-audit, and
release-readiness checks.

## Reporting A Vulnerability

Use GitHub private vulnerability reporting when it is enabled for this repository. If private reporting is unavailable, contact the repository owner directly and avoid posting exploitable details in a public issue.

Include:

- Affected area or module.
- Steps to reproduce.
- Expected and actual behavior.
- Potential data exposure or privilege impact.
- Any relevant environment details.

Do not include real patient, tutor, clinic, payment, NF-e, or credential data in reports.

## Security Expectations

- Authentication and active-user checks must remain enforced on protected routes.
- Permission checks must be explicit for restricted modules.
- Tenant-scoped records must not leak across clinics.
- Secrets belong in environment variables, not in source control.
- Runtime files under `storage/`, generated frontend assets, logs, and cached NF-e XML payloads must not be committed.

## Dependency Monitoring

The `Dependency security audit` GitHub Actions workflow runs every day and can
also be started manually. Its independent jobs check:

- Every package in `composer.lock` against the current Composer advisory
  database.
- Production dependencies in `package-lock.json` for high-or-greater npm
  advisories, without installing or executing the packages.

When either job fails:

1. Confirm the advisory in the package maintainer's or ecosystem's primary
   security source.
2. Update the smallest compatible dependency set that contains the fix.
3. Repeat the locked Composer audit, the production npm audit, the complete
   Laravel suite, and the production frontend build.
4. Record the advisory identifiers, fixed versions, and validation in the
   changelog and current status.

Do not suppress or ignore an advisory merely to make the workflow green. An
exception requires a documented applicability analysis, named owner, expiry,
and compensating control.

