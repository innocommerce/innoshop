# Security Policy

## Supported Versions

Security fixes are released for the latest version of InnoShop.

| Version | Supported |
| ------- | --------- |
| Latest release (`1.0.x`) | Yes |
| Older releases | No |

If you are running an older version, please upgrade to the latest release before
testing or reporting an issue. Fixes are published as patch releases on the
[releases page](https://github.com/innocommerce/innoshop/releases).

## Reporting a Vulnerability

Please report security vulnerabilities privately. Do not open a public issue or
post details on the forum or social media.

1. Open the **Security** tab of this repository and click **Report a vulnerability**
   to submit a private advisory on GitHub.
   If you cannot use GitHub, email **team@innoshop.com** with `[Security]` in the subject.
2. Include as much of the following as you can:
   - InnoShop version, relevant plugins/themes, and environment details
   - Affected component or endpoint and required privileges
   - Step-by-step reproduction or a minimal proof of concept
   - Impact and, if you have one, a suggested fix

## What to Expect

- Acknowledgement within **3 business days**.
- An initial assessment and a fix plan within **7 business days** of triage.
- Coordinated disclosure: we agree on a release date with you where practical,
  publish a patch release, and publish a GitHub security advisory that lists the
  affected and patched versions.
- Credit in the published advisory for reporters who want it (tell us the name or
  handle to use). Reporters who prefer to stay anonymous are credited as
  "anonymous" or omitted, as they prefer.

## Scope Notes

- Core code lives in this repository and under `innopacks/`. Bundled plugins
  (for example `PayPal`, `Stripe`, `BankTransfer`) are in scope.
- Third-party plugins or themes installed by a merchant are maintained by their
  own authors and should be reported to them.
- InnoShop is self-hosted software: issues that require an already-compromised
  server, insecure server configuration, or a merchant knowingly granting a
  permission to an untrusted role may be closed as not applicable, with an
  explanation.

## Bug Bounty

We do not currently run a paid bug bounty program. We are grateful for responsible
reports and make sure good-faith research is credited.

## Security Best Practices for Merchants

- Keep InnoShop, its packs and plugins up to date, especially after security releases.
- Use a strong, unique password for every admin account and limit admin roles to
  what each staff member needs.
- Serve the storefront over HTTPS only.
- Protect the panel path and restrict access to it where practical.
- Back up the database and uploaded media regularly and test restores.
