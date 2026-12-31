# Vikunja integration for Nextcloud

Bring your self-hosted [Vikunja](https://vikunja.io) tasks into Nextcloud. This first release is **read-only**: Nextcloud never creates, updates, or deletes anything in Vikunja.

## Features

- **Dashboard widget** showing your open Vikunja tasks, grouped as overdue, due soon, and other open tasks. Each task opens in Vikunja.
- **Unified search** for Vikunja tasks and projects from the Nextcloud search bar.
- **Calendar**: tasks with a due date, start date, or end date appear in a read-only Nextcloud calendar named “Vikunja tasks”.
- **Link previews** when you paste a Vikunja task URL.
- **Settings**: an admin default Vikunja URL, plus a personal URL and API token for each user.

## Screenshots

Screenshots from a throwaway Nextcloud 35 and Vikunja test instance:

![Dashboard widget showing overdue, due soon, and other open Vikunja tasks](img/screenshot-dashboard.png)

![Unified search results for Vikunja tasks and projects](img/screenshot-search.png)

![Read-only Vikunja tasks calendar in the Nextcloud Calendar app](img/screenshot-calendar.png)

![Personal settings for the Vikunja server URL and API token](img/screenshot-settings.png)

## Requirements

- Nextcloud 32 to 36. This release is tested on Nextcloud 35.
- PHP 8.2 or newer. Nextcloud 35 itself requires PHP 8.3.
- Vikunja 2.4 or newer, which provides the `/api/v2` HTTP API used by this app.

## Installation

### Manual install from a release tarball

1. Download the release tarball and extract it so the folder is named `integration_vikunja`.
2. Copy that folder into your Nextcloud `custom_apps` directory.
3. Enable the app:

```bash
php occ app:enable integration_vikunja
```

### App Store

Publication on the Nextcloud App Store is planned after this first release. Until then, install from a release tarball.

## Configuration

### 1. Admin: default Vikunja URL

Open **Administration settings → Connected accounts → Vikunja integration** and set the default Vikunja server URL, for example `https://vikunja.example.com`.

Users inherit this URL unless they set their own.

### 2. Private networks and tailnets

Nextcloud blocks HTTP requests to local and private addresses unless an administrator opts in. This app does **not** pass flags that allow those requests by default.

If Vikunja is only reachable on a private LAN, Docker network, or tailnet, add this to Nextcloud `config.php`:

```php
'allow_local_remote_servers' => true,
```

Only enable that setting when you trust the Vikunja host. It applies to Nextcloud’s HTTP client generally, not only to this app.

### 3. Personal: URL and API token

Open **Personal settings → Connected accounts → Vikunja integration**:

1. Confirm or override the Vikunja server URL.
2. Paste a Vikunja API token.
3. Optionally enable unified search. Search is off by default because the words you type are sent to your Vikunja server.

The token is encrypted with Nextcloud `ICrypto` before it is stored. After saving, the browser only receives a placeholder, never the token itself.

## Create a read-only Vikunja API token

1. Sign in to Vikunja.
2. Open **Settings → API Tokens** (`/user/settings/api-tokens`).
3. Create a token with a recognizable title, such as `Nextcloud`.
4. Choose an expiry you can rotate.
5. Use the **Read only** preset, or grant at least:
   - Tasks: Read one, Read all
   - Projects: Read one, Read all
   - User / current user: Read
6. Copy the token (it starts with `tk_`) and paste it into the Nextcloud personal settings. Vikunja shows the token only once.

Do not grant create, update, or delete scopes. This app only sends `GET` requests.

See [Vikunja API tokens](https://vikunja.io/docs/api-tokens/) and the [API v2 overview](https://vikunja.io/docs/api-v2/).

## Privacy and security

- Each user’s Vikunja token is stored encrypted at rest and is never written to logs by this app.
- All Vikunja calls run on the Nextcloud server through Nextcloud’s HTTP client, with connect and request timeouts.
- Server URLs must be `http` or `https`. Credentials in the URL, fragments, and other schemes are rejected.
- Task titles and descriptions are rendered as text in the dashboard widget.
- Controller routes that change settings require CSRF protection.
- Search is opt-in. When enabled, search terms leave Nextcloud and go to the configured Vikunja server.
- Link previews fetch the matching task from Vikunja using the current user’s token.

## Roadmap

Later releases may add:

- Write-back to Vikunja, such as completing a task from Nextcloud
- Two-way task sync with Nextcloud Tasks

Those features are out of scope for v1.

## Development

See [CONTRIBUTING.md](CONTRIBUTING.md).

```bash
composer install
npm ci
npm run build
composer run lint
composer run psalm
composer run test:unit
npm run lint
```

## License

This project is licensed under the [GNU Affero General Public License v3.0 or later](LICENSE).
