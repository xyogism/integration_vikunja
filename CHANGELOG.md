# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Security

- The Vikunja URL is administrator-only and must be `https`.
- Local-address access is allowed only for `https` requests whose host and port match that URL.
- Vikunja redirects are not followed, and remote error bodies are not returned to the browser.
- Uninstall removes stored tokens, user preferences, and the admin Vikunja URL.

## [1.0.0] - 2026-12-31

### Added

- Dashboard widget listing the signed-in user's open Vikunja tasks, grouped as overdue, due soon, and other open tasks. Each task links back to Vikunja.
- Unified search provider for Vikunja tasks and projects, with a personal opt-in because search terms are sent to the Vikunja server.
- Read-only Nextcloud calendar of Vikunja tasks that have a due date, start date, or end date.
- Link previews for pasted Vikunja task URLs.
- Admin setting for the Vikunja server URL.
- Personal settings for an encrypted API token.
- Documentation for creating a read-only Vikunja API token.
