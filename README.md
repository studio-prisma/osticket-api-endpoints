# API Endpoints Plugin for osTicket

Extends osTicket's REST API with powerful endpoints for advanced ticket management. Enables ticket creation with Markdown formatting, department routing, subticket support, and comprehensive ticket management (update, retrieve, search, delete, statistics).

## Key Features

- Extended Ticket Creation with Markdown formatting, department routing, subticket support
- Full Ticket Management (update, retrieve, search, delete); a status change can carry `feedback: true|false` for the [Feedback plugin](https://github.com/studio-prisma/osticket-plugin-feedback) (0.2+)
- Subticket API for parent-child relationships (requires [Subticket Manager Plugin](https://github.com/studio-prisma/osticket-subticket-manager))
- Ticket Statistics (global, by department, by staff)
- Task API: read, search, create, update (edit, link to a ticket, assign, transfer, due date, close/reopen, notes) and delete osTicket tasks, run as a configurable agent
- Knowledge Base API: list, create and change FAQ categories; search, read, create and change FAQ articles (internal/public/featured), with friendly `/kb/<slug>` URLs read from the root `.htaccess`. No delete
- Granular API Key Permissions per endpoint
- Name-Based Filters (human-readable names instead of IDs)
- No Core Modifications (Signal-based architecture, update-safe)
- Unit and integration tests, plus a smoke test against a real osTicket 1.18.5

## Requirements

- osTicket **1.18.x**
- PHP **8.3, 8.4 or 8.5**
- **Optional**: [Markdown Support Plugin](https://github.com/markus-michalski/osticket-markdown-support) for Markdown rendering

## Installation

1. Download `api-endpoints-vX.Y.Z.zip` from the [latest release](https://github.com/studio-prisma/osticket-api-endpoints/releases/latest) and unzip it; it contains the `api-endpoints` folder
2. Upload the `api-endpoints` folder to `/include/plugins/` on your osTicket server
3. Enable in **Admin Panel > Manage > Plugins**

Every endpoint is a route of osTicket's own API dispatcher; the plugin copies nothing into osTicket's `/api/` directory and needs no rewrite rule. On Nginx, the rule for osTicket's API must cover `/api/tickets…` and `/api/kb…`.

### Upgrading from 2.x

The endpoint scripts in osTicket's `/api/` directory are gone. Their URLs (`/api/tickets-get.php/…` and so on) still work, now as routes to the current endpoints, but only once the old script files are removed: a leftover file answers `404`. The plugin removes the files and its old rewrite rules itself when the web server may write to `/api/`. If it may not (read-only installation, files owned by root), remove `api/tickets-*.php`, `api/kb-*.php` and the plugin's block in `api/.htaccess` by hand or with your deployment. See the [upgrade notes](./CHANGELOG.md) of 3.1.0.

## Documentation

- **Endpoints of this fork**: [openapi.yaml](./openapi.yaml), including the table of old and current URLs

- **English**: https://faq.markus-michalski.net/en/osticket/api-endpoints
- **Deutsch**: https://faq.markus-michalski.net/de/osticket/api-endpoints
- **API Reference**: https://faq.markus-michalski.net/en/osticket/api-endpoints/api-documentation

## Contributors

Thanks to everyone who has contributed fixes and features:

- [@studio-prisma](https://github.com/studio-prisma) — ticket-creation authentication fix, subticket plugin resolution fix, bootstrap exception handling fix, ticket stats cast fix, ticket update priority fix
- [@ianice-lng](https://github.com/ianice-lng) — email filter for the ticket search endpoint

See [CONTRIBUTING.md](./CONTRIBUTING.md) if you'd like to contribute too.

## License

Released under the GNU General Public License v2, compatible with osTicket core. See [LICENSE](./LICENSE).

## Changelog

See [CHANGELOG.md](./CHANGELOG.md) for version history.
