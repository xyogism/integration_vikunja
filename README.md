# Vikunja integration for Nextcloud

Bring your self-hosted [Vikunja](https://vikunja.io) tasks into Nextcloud. This first release is **read-only**: Nextcloud never creates, updates, or deletes anything in Vikunja.

## Features

- **Dashboard widget** showing your open Vikunja tasks, grouped as overdue, due soon, and other open tasks. Each task opens in Vikunja.
- **Unified search** for Vikunja tasks and projects from the Nextcloud search bar.
- **Calendar**: tasks with a due date, start date, or end date appear in a read-only Nextcloud calendar named “Vikunja tasks”.
- **Link previews** when you paste a Vikunja task URL.
- **Settings**: an administrator sets the Vikunja URL. Each user saves their own API token.

## Screenshots

Screenshots from a throwaway Nextcloud 35 and Vikunja test instance:

![Dashboard widget showing overdue, due soon, and other open Vikunja tasks](img/screenshot-dashboard.png)

![Unified search results for Vikunja tasks and projects](img/screenshot-search.png)

![Read-only Vikunja tasks calendar in the Nextcloud Calendar app](img/screenshot-calendar.png)

![Personal settings for the Vikunja API token](img/screenshot-settings.png)

## Requirements

- Nextcloud 32 to 36. This release is tested on Nextcloud 35.
- PHP 8.2 or newer. Nextcloud 35 itself requires PHP 8.3.
- Vikunja 2.4 or newer, which provides the `/api/v2` HTTP API used by this app.
- An `https` Vikunja URL.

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

### 1. Admin: Vikunja URL

Open **Administration settings → Connected accounts → Vikunja integration** and set the Vikunja server URL, for example `https://vikunja.example.com`.

The URL must use `https`. Users cannot override it.

### 2. Private networks and tailnets

Nextcloud blocks HTTP requests to local and private addresses by default. This app leaves that protection in place for every host except the configured Vikunja endpoint.

When Nextcloud requests the admin Vikunja URL, and that request is `https` with the same host and port, the app allows that one local address. A missing port means 443. Requests to any other host stay blocked. You do not need to change Nextcloud’s server-wide HTTP client settings for this.

Redirects are not followed, so a response from the Vikunja host cannot send the API token to another address.

### 3. Personal: API token

Open **Personal settings → Connected accounts → Vikunja integration**:

1. Check the Vikunja server URL set by the administrator.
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
- The Vikunja URL is set by an administrator, must be `https`, and is stored with a normalized host. Credentials, query strings, fragments, `http`, and path tricks are rejected.
- A user’s token is sent only to that stored URL. Link previews match a pasted URL only when its host and port equal the configured endpoint, then load the task by ID from the stored URL.
- Redirects are rejected. Remote error bodies are not returned to the browser.
- Task titles and descriptions are rendered as text in the dashboard widget.
- Controller routes that change settings require CSRF protection.
- Search is opt-in. When enabled, search terms leave Nextcloud and go to the configured Vikunja server.
- Uninstalling the app deletes stored tokens, user preferences, and the admin Vikunja URL.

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
