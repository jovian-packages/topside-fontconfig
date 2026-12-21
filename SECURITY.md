# Security Policy

## Supported versions

Venusian is pre-1.0. No 0.x release receives security fixes or advisories. Fixes land in the
next release line. Security support starts with 1.0.

| Version | Security fixes |
|---------|----------------|
| < 1.0   | No             |

## Reporting a vulnerability

Please don't open a public issue for a security problem.

Use **Report a vulnerability** on this repository's **Security** tab to report it privately. If that isn't available, email **info@projectsaturnstudios.com**.

Include what you found, the affected version, and steps to reproduce. Reports are read and
weighed for the release line in development. Before 1.0 there is no response-time commitment.

## Security model

- **Font names.** The finder passes the complete name to `FcNameParse`. A colon can introduce a property such as `:bold`. Keep patterns in application configuration. If users choose fonts, map their choices to approved application names.
- **Configuration and files.** Fontconfig reads its configuration, scans font directories and may write caches. Control `FONTCONFIG_FILE`, the configuration it includes and the permissions on those directories. A returned file path can belong to a system directory outside the application.
- **Logging.** A substitution warning can contain the requested name, the matched family and its path. Redact private paths before sharing logs.
- **Reports.** Include PHP, ext-fontconfig and native Fontconfig versions, the requested pattern and a minimal configuration. Share only fonts you have permission to distribute.
