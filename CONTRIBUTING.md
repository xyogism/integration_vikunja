# Contributing

Thanks for helping improve the Vikunja integration for Nextcloud.

## Development setup

1. Clone this repository into a Nextcloud `custom_apps` or `apps` directory as `integration_vikunja`, or copy it there after building.
2. Install PHP dependencies with `composer install`.
3. Install frontend dependencies with `npm ci`.
4. Build the frontend with `npm run build`. During development you can use `npm run watch`.

## Checks

Run these before opening a pull request:

```bash
composer run lint
composer run psalm
composer run test:unit
npm run lint
npm run build
```

Commit the built files in `js/` together with the matching `src/` changes.

## Pull requests

- Keep v1 read-only against Vikunja unless a later roadmap item is being implemented on purpose.
- Do not commit API tokens, passwords, or real server URLs.
- Describe the user-facing change and how you tested it.

## Security

Report vulnerabilities privately as described in [SECURITY.md](SECURITY.md).
