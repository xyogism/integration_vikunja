# Security Policy

## Supported versions

Security fixes are provided for the latest release of `integration_vikunja`.

## Reporting a vulnerability

Please report suspected vulnerabilities privately. Do not open a public GitHub issue for security problems.

Use GitHub's private vulnerability reporting on this repository:

https://github.com/xyogism/integration_vikunja/security/advisories/new

Include:

- A description of the issue and its impact
- Steps to reproduce
- Affected versions
- Any suggested fix, if you have one

You should receive an acknowledgement within a few days. Please give us a reasonable window to investigate and ship a fix before any public disclosure.

## Scope notes

This app stores each user's Vikunja API token encrypted with Nextcloud `ICrypto`. Tokens must never be committed, logged, or returned to the browser after they are saved. All Vikunja requests are read-only and go through Nextcloud's HTTP client.
