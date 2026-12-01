# Security Policy

## Supported Versions

Security updates are provided for the latest minor release of Omnia. Older releases are not actively maintained.

| Version | Supported          |
|---------|--------------------|
| 1.9.x   | :white_check_mark: |
| < 1.9   | :x:                |

> **Note:** Omnia requires **PHP 8.3+** and **Drupal 10.3+ or 11**. Make sure your Drupal core, PHP runtime, and
> Composer dependencies are also kept up to date.

## Reporting a Vulnerability

**Please do not report security vulnerabilities through public GitHub issues, discussions, or pull requests.**

If you discover a security vulnerability in Omnia, please report it privately using one of the following methods:

1. **GitHub Security Advisories (Preferred):** Submit a private report
   at [github.com/esn-cy/omnia/security/advisories/new](https://github.com/esn-cy/omnia/security/advisories/new).
2. **Email:** Send details to [wpa@esncy.org](mailto:wpa@esncy.org) with the subject line
   `[SECURITY] Omnia: <brief description>`.

### What to Include

To help us investigate and resolve the issue quickly, please include as much of the following as possible:

- A clear description of the vulnerability and its potential impact.
- The affected Omnia version, Drupal version, and PHP version.
- Step-by-step instructions or a proof of concept to reproduce the issue.
- Any relevant configuration details (e.g., which integrations or services are enabled).
- A suggested fix or mitigation, if you have one.

## Response & Disclosure Process

Omnia is maintained by ESN Cyprus volunteers. While response times may vary, we aim to follow this process:

1. **Acknowledgement:** We will acknowledge receipt of your report within **5 business days**.
2. **Investigation:** We will validate the vulnerability, assess its severity, and keep you updated on our progress.
3. **Remediation:** Once confirmed, we will develop and test a fix and prepare a new release.
4. **Disclosure:** We practice coordinated disclosure. Please allow us reasonable time to release a patch before
   publicly disclosing the vulnerability. Credit will be given to the reporter unless you prefer to remain anonymous.

## Scope

### In Scope

Vulnerabilities in Omnia's codebase, including:

- Handling and storage of sensitive credentials (Stripe secret keys, Google Wallet service account keys, Apple Wallet
  signing certificates/keys).
- Access control and permissions (e.g., `manage omnia settings`).
- File system operations (`omnia.file_service`) and private file handling.
- Webhook signature validation (`omnia.stripe_service`) and token/JWT handling.
- Email rendering and dispatching (`omnia.email_service`).

### Out of Scope

- Vulnerabilities in **Drupal core** — please report these to
  the [Drupal Security Team](https://www.drupal.org/drupal-security-team).
- Vulnerabilities in third-party libraries or services (e.g., Stripe PHP SDK, Google API Client, `pkpass/pkpass`,
  `drupal/simple_oauth`) — please report these upstream to the respective maintainers, though feel free to notify us if
  Omnia's usage is directly impacted.
- Issues resulting from misconfigured server environments or exposed credentials outside the module's control.
