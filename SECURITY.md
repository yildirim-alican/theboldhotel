# Security

## Reporting a vulnerability

Please do not open a public issue for a security problem. Report it privately to the repository owner through GitHub (**Security → Report a vulnerability**) or by contacting the owner directly. Include steps to reproduce and the affected URL or file. You will get an acknowledgement and a fix or mitigation plan.

## What is protected

- The control panel requires two-factor authentication (TOTP), uses strict session cookies, and keeps application code outside the web root.
- Secrets and integration keys are encrypted at rest (AES-256-GCM); secrets, keys, passwords and personal data are never committed.
- Webhooks are verified with HMAC-SHA256; request data is rate limited, and leads older than two years are anonymised.

See [docs/mimari.md](docs/mimari.md) and [docs/dagitim.md](docs/dagitim.md) for details.
