# Changelog - api-endpoints

All notable changes to this plugin will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added
- Nothing yet

### Changed
- Nothing yet

### Deprecated
- Nothing yet

### Removed
- Nothing yet

### Fixed
- Nothing yet

### Security
- Nothing yet

## [3.3.0] - 2026-12-30

Base: upstream v3.0.1 (db13ef4)

### Changed
- Task endpoints accept the old number of a renumbered task if a plugin resolves it

## [3.2.0] - 2026-12-26

Base: upstream v3.0.1 (db13ef4)

Brings this fork level with [markus-michalski/osticket-api-endpoints v3.0.1](https://github.com/markus-michalski/osticket-api-endpoints/releases/tag/v3.0.1). Everything listed under "Upstream 3.0.1" below applies here too. The endpoints of this fork do not change.

## [Upstream 3.0.1] - 2026-12-25

Changes of the original project.

### Fixed
- With Subticket Manager releases after 2.1.1, which refuse these requests: linking a merged ticket is answered with `422` and "Merged tickets cannot be linked", unlinking a ticket that was merged into another one with `422` and "Merged tickets cannot be unlinked". Before, both were a `500` without a reason. (#41)
- Linking a ticket that was merged into another one is answered with "Merged tickets cannot be linked" with every Subticket Manager release, instead of "Child ticket already has a different parent" or "Subticket relationship already exists". The status is still `422`. (#41)
- A subticket link that would create a loop is answered with `422` and "Link would create a loop" instead of `500`. (#41)
- Linking a ticket to itself with its number in two spellings (`ABC1` and `abc1`) is answered with `400` instead of `500`. (#41)
- Creating or updating a ticket with a `parentTicketNumber` that would link a merged ticket is answered with `422` and "Merged tickets cannot be linked", and nothing is created or changed. This applies with and without the Subticket Manager plugin. Before, such a request moved the merged ticket or placed a ticket below it; only a parent that was itself merged into another ticket was refused, with `400`. The refusal also applies to a merged ticket that was moved or unlinked earlier: put it back below the ticket it was merged into before you update the plugin. (#42)
- Updating a ticket with the `parentTicketNumber` it already has is accepted even if that parent is a subticket itself; before, the answer was `400`. (#42)
- `README.md` and `docs/SUBTICKET_API.md` link to the Subticket Manager plugin's repository; the old link was dead. (#41)

## [3.1.1] - 2026-12-24

### Fixed
- Markdown and text notes on tickets, and Markdown descriptions, notes and updates of tasks, keep their line breaks with Markdown Support 2.3.0. They were stored as one line, so lists, headings and code blocks were lost. Entries stored that way are not repaired.
- Markdown messages of new tickets are stored as sent. Since 3.1.0, `<`, `>`, `&` and quotes were stored escaped.

## [3.1.0] - 2026-12-24

Base: upstream v3.0.0 (1357feb)

Brings this fork level with [markus-michalski/osticket-api-endpoints v3.0.0](https://github.com/markus-michalski/osticket-api-endpoints/releases/tag/v3.0.0). Everything listed under "Upstream 3.0.0" and "Upstream 2.5.0" below applies here too, except where this section says otherwise. The features of this fork (customer reply, tasks, knowledge base, `subject` and `feedback` on ticket update) now use the same architecture.

### Added
- Current URLs for the endpoints of this fork (`.json` or `.xml`; optional for the two searches):

  | Old | Current |
  |---|---|
  | `POST /api/tickets-reply.php/{number}.json` | `POST /api/tickets/{number}/reply.json` |
  | `GET /api/tickets-tasks-search.php` | `GET /api/tickets/tasks/search.json` |
  | `POST /api/tickets-tasks-create.php` | `POST /api/tickets/tasks.json` |
  | `GET /api/tickets-tasks-get.php/{number}.json` | `GET /api/tickets/tasks/{number}.json` |
  | `PATCH`/`PUT /api/tickets-tasks-update.php/{number}.json` | `PATCH`/`PUT /api/tickets/tasks/{number}.json` |
  | `DELETE /api/tickets-tasks-delete.php/{number}.json` | `DELETE /api/tickets/tasks/{number}.json` |
  | `GET /api/kb-categories-list.php` | `GET /api/kb/categories.json` |
  | `POST /api/kb-categories-create.php` | `POST /api/kb/categories.json` |
  | `PATCH`/`PUT /api/kb-categories-update.php/{id}.json` | `PATCH`/`PUT /api/kb/categories/{id}.json` |
  | `GET /api/kb-faq-search.php` | `GET /api/kb/articles/search.json` |
  | `POST /api/kb-faq-create.php` | `POST /api/kb/articles.json` |
  | `GET /api/kb-faq-get.php/{id}.json` | `GET /api/kb/articles/{id}.json` |
  | `PATCH`/`PUT /api/kb-faq-update.php/{id}.json` | `PATCH`/`PUT /api/kb/articles/{id}.json` |

- The URLs of all 24 endpoint scripts of 2.x keep working. Unlike in upstream 3.0.0, each of them is also a route of osTicket's API dispatcher and leads to the same handler as the current URL, with the same permission check, parameters and response. No file in `/api/` is involved.
- The smoke test against osTicket 1.18.5 also covers reply, tasks, knowledge base, renaming a ticket and the old URLs, including the key and permission check of each endpoint.

### Changed
- **BREAKING:** Reply, task and knowledge base endpoints answer `403` instead of `401` when a valid key lacks the permission, like all other endpoints since upstream 3.0.0.
- **BREAKING:** Errors of these endpoints on `.xml` URLs are answered in XML.
- Attachment download serves files attached to a ticket thread. Files attached to a task thread are served only to keys that also have `can_read_tasks`.
- A task assignee that osTicket would not accept for the task's department is refused with `400` before the task is created or changed. Before, the task was created or partly changed first.
- Array values in search parameters and in task and knowledge base fields are refused with `400`. `comments` on task delete must be a string.
- `subject` and `feedback` are part of upstream's update: everything is checked before the first change, and the subject is written before the status, so osTicket's emails about a closed ticket carry the new subject.
- The upgrade also removes the reply, task and knowledge base scripts, and single rewrite rules that updates from 2.6.0 and 2.7.0 left behind.

### Removed
- `api/*.php` and `htaccess.template` of this fork's endpoints.

### Security
- The checks of upstream 2.5.0 ([GHSA-7fx5-3c4m-93v7](https://github.com/markus-michalski/osticket-api-endpoints/security/advisories/GHSA-7fx5-3c4m-93v7)) were reviewed for the endpoints of this fork: key and permission are checked before a request body is read, permissions do not imply each other, unexpected errors are answered without details, and attachments are limited to ticket threads (and task threads, see above).
- `alert` of a customer reply has to be a JSON boolean. The body of this fork's endpoints is parsed without osTicket's own conversions, which would turn the text `"false"` into `true` and send an email.

### Upgrade notes
- **PHP 8.3 or later** is required.
- **Markdown Support:** use version 2.3.0 or later of that plugin. With 2.2.x, `POST /api/tickets.json` answers `500` when Markdown Support is active, because it expects the message as a string.
- **Remove old script files.** The old URLs work only after the script files of 2.x are gone from osTicket's `/api/` directory: the web server serves an existing file itself, and it answers `404`. The plugin removes its files and its block in `/api/.htaccess` on the first request after the upgrade when the web server's user may write there. If it may not (read-only installation, files owned by root, containers), remove `api/tickets-*.php` and `api/kb-*.php` of this plugin and its rewrite rules with your deployment, together with the plugin update. In a container that copied them at start, recreate the container; a restart keeps the files.
- **Nginx:** the rule for osTicket's API must send `/api/tickets…` and `/api/kb…` to `api/http.php`. For the old URLs it must also cover `/api/tickets-….php…` and `/api/kb-….php…` before a general rule for `.php` files takes them.
- **`401` and `403`:** clients that treat only `401` as "not allowed" have to handle `403` too.
- **Permissions:** `parentTicketNumber` needs `can_manage_subtickets`, and the subticket parent and list endpoints need `can_read_tickets` as well. Check the keys before the upgrade.
- **Ticket numbers only:** internal ticket IDs are no longer accepted.
- **Update:** archived and deleted statuses, and agents without access to the ticket's department, are refused with `400`.
- **Disabled plugin:** all URLs, old ones included, answer osTicket's `400 URL not supported`.
- **Going back** to 2.10.0: the permission columns stay compatible. Install 2.10.0 and clear the "Installed Version" setting, so that it deploys its scripts again.

## [Upstream 3.0.0] - 2026-12-14

Changes of the original project. The old script URLs it drops keep working in this fork, see 3.1.0.

### Added
- A smoke test against a real osTicket 1.18.5 (`tests/Smoke/run.sh [php-version]`, or `composer test:smoke`): it installs osTicket and the plugin from the working tree in Docker and calls ticket create, get, update, search, delete, statistics and statuses over HTTP in JSON and XML, including the API key checks, the error format, a wrong method, leftover scripts of older versions and their removal on upgrade, and disabling and uninstalling the plugin. CI runs it on PHP 8.3, 8.4 and 8.5. Attachment download is not part of it, and the subticket endpoints only with their answer when the Subticket Manager plugin is missing. (#36, #26)

### Changed
- **BREAKING:** All endpoints are now routes of osTicket's API dispatcher (`api/http.php`) instead of scripts copied into osTicket's `/api/` directory, so their URLs changed. The old script URLs are no longer supported; a script copy that could not be removed answers `404` with a pointer to the new URLs. New URLs (`.json` or `.xml`; for search, stats and statuses the extension is optional): (#17)

  | Old | New |
  |---|---|
  | `GET /api/tickets-get.php/{number}.json` | `GET /api/tickets/{number}.json` |
  | `PATCH`/`PUT /api/tickets-update.php/{number}.json` | `PATCH`/`PUT /api/tickets/{number}.json` |
  | `DELETE /api/tickets-delete.php/{number}.json` | `DELETE /api/tickets/{number}.json` |
  | `GET /api/tickets-search.php?query=…` | `GET /api/tickets/search.json?query=…` |
  | `GET /api/tickets-stats.php` | `GET /api/tickets/stats.json` |
  | `GET /api/tickets-statuses.php` | `GET /api/tickets/statuses.json` |
  | `GET /api/tickets-attachment-download.php/{fileId}.json` | `GET /api/tickets/attachments/{fileId}.json` |
  | `GET /api/tickets-subtickets-list.php/{number}.json` | `GET /api/tickets/{number}/subtickets.json` |
  | `POST /api/tickets-subtickets-create.php/{number}.json` | `POST /api/tickets/{number}/subtickets.json` |
  | `GET /api/tickets-subtickets-parent.php/{number}.json` | `GET /api/tickets/{number}/parent.json` |
  | `DELETE /api/tickets-subtickets-unlink.php/{number}.json` | `DELETE /api/tickets/{number}/parent.json` |

  Request bodies, permissions and successful responses are unchanged. Errors of the update endpoint are now JSON like those of every other endpoint (`{"error":true,"message":…}`, with the original `4xx` status; XML on `.xml` routes since #20) and no longer `text/plain`. Clients that cannot send `PATCH`, `PUT` or `DELETE` can send `POST` with the form field `_method`. While the plugin or its "Enable API Endpoints" setting is off, these URLs answer osTicket's own `400 URL not supported` instead of `404 Not found`.
- The plugin needs no rewrite rules of its own and writes nothing outside its own directory any more; on upgrade it only removes the scripts and rewrite rules earlier versions put into `/api/`. The web server must send every `/api/tickets…` request to osTicket's `api/http.php`: on Apache, osTicket's own `api/.htaccess` does that. On Nginx, a rule that only matches `/api/tickets.json` must be widened to `/api/tickets…`; the old script URLs were real files and did not need it. The plugin also works from a folder with another name than `api-endpoints`, for example a git clone. (#17)
- A response that cannot be encoded as JSON (for example invalid UTF-8 in a ticket field) returns `500 Internal server error` instead of `400 Request could not be processed`. (#17)
- **BREAKING:** A valid API key without the permission for an endpoint is answered with `403` instead of `401`, on ticket creation, update, get, search, delete, statistics, statuses and attachment download (the subticket endpoints already answered `403`). `401` now only means a missing or invalid API key (`Valid API key required`). (#20)
- **BREAKING:** Errors are answered in the format of the URL: `.xml` routes return `<response><error>true</error><message>…</message></response>` with `application/xml` instead of a JSON body, `.json` routes and routes without extension the JSON body `{"error":true,"message":…}`. This now also applies to ticket creation (`POST /tickets.json` and `/tickets.xml`), which answered errors as `text/plain` before; `POST /tickets.email` keeps plain text. Errors of osTicket's own checks (invalid API key, unreadable request body) follow the same format; osTicket's system log gets an entry for them as before, as a warning, without the API key. Errors of the API Key Wildcard plugin's own key check keep osTicket's format. (#20)
- **BREAKING:** The request body of update and subticket link is read in the format of the URL extension (`.xml` reads XML, `.json` JSON) through osTicket's own parser, as on ticket creation; before, update read JSON by content type only. An XML body may use any root element (`<ticket>`, `<update>`, …); ticket creation keeps osTicket's `<ticket>` root. Form-encoded and multipart bodies are read as before. (#20)
- Unexpected errors return `500 Internal server error` without details; the details go to the server log. Messages that osTicket's own checks report (for example why it could not create a ticket) and a missing PHP XML extension are the exception: they reach the client. Before, an error without HTTP status was answered with `400 Request could not be processed`, and the status code of an exception was sent as it was. A missing or inactive Subticket Manager plugin returns `500` with its message instead of `501` (osTicket sent `501` as `500` anyway). (#20)
- The plugin's classes moved into the `ApiEndpoints` namespace (`ApiEndpoints\Controllers`, `ApiEndpoints\Services`, `ApiEndpoints\Enums`, `ApiEndpoints\Http`, …), and the controllers from `controllers/` to `lib/Controllers/`, so their names no longer clash with osTicket or other plugins, which share one PHP process. Only the plugin and config class that `plugin.php` names stay global. This only affects code that used the plugin's classes directly. (#22)
- **BREAKING:** The plugin needs PHP 8.3 or later (before: 8.1). PHP 8.1 is no longer supported by PHP itself, and 8.2 only until the end of 2026; the plugin is tested on PHP 8.3, 8.4 and 8.5, also against a real osTicket 1.18.5. (#27)
- Documentation: `openapi.yaml` describes the ticket response as it is sent: `user.name`, `user.email` and `staff` are osTicket's name and email objects, a thread entry's `body` is an object with the text in `body.body`, its `type` is `M`, `R` or `N`, and `isOverdue` and `isAnswered` are `0` or `1`; `topicId` can be `null`, and the version is 2.5.0. `docs/SUBTICKET_API.md` is in English, names the permissions each endpoint needs and no longer describes a department check that does not exist. `tests/Integration/README.md` is in English and lists the current tests. The README no longer states a test count. (#28)
- Development only, not part of the release: CI runs PHPStan (level 6, against osTicket 1.18.5's own classes), PHPCS (PSR-12), `composer audit` and a check that the release ZIP holds exactly the plugin's runtime files; actions are pinned to commit SHAs and updated by Dependabot. The code is formatted to PSR-12. (#27)
- Development only, not part of the release: PHPUnit is updated to 11.5.50 or later (11.5.46 was affected by CVE-2026-24765), the unused `doctrine/instantiator` dev dependency is removed, the remaining doc-comment annotations in the tests are PHP attributes, and the test suite fails on deprecations and skipped tests. Tests that depended on the order in which they ran now pass in any order. (#25)
- **BREAKING:** Ticket get, delete and `parentTicketNumber` on ticket creation no longer accept an internal ticket ID. Pass the ticket number; an internal ID or unknown number now returns 404. Before, a number that was not found was retried as an internal ID (see Fixed). (#19)

### Removed
- The unused admin script `assets/admin-apikey-extension.js`; it was shipped but never loaded. The permission table in the plugin settings now takes its labels and endpoints from the same list as the database columns, so the stats permission is labelled "Read Statistics". (#21)
- The endpoint scripts in `api/` and `htaccess.template`. On upgrade the plugin removes the scripts it copied into osTicket's `/api/` in earlier versions (including those of v1.0.0) and its rewrite block from `/api/.htaccess`; other files and rules there stay untouched. To go back to an earlier version afterwards, delete and install the plugin again (or clear its "Installed Version" setting) so that version deploys its scripts again. (#17)

### Fixed
- With "Require Markdown Plugin" on, a ticket in `format=markdown` was answered with `500 Internal server error` while the Markdown Support plugin was not active, instead of `400` with "Markdown Support plugin is required but not active". The check called a method osTicket's plugin manager does not have. The plugin now counts as active when its Markdown body class is loaded, which it does only while it is active and enabled. (#27)
- The plugin's controllers skipped the setup of osTicket's API controller, so osTicket did not know whether a request came over HTTP or from the command line. Each request body osTicket read for the plugin and each error it reported wrote a PHP deprecation notice (`strcasecmp(): Passing null …`) to the server log. (#27)
- An endpoint script of version 1.0.0 left in osTicket's `/api/` after the upgrade still served requests; it now answers `404` with a pointer to the new URLs, as the scripts of 2.x versions do. (#22)
- A ticket update that osTicket refused part of could leave the ticket partly changed while the client got an error, or report success although the status stayed unchanged. The update now checks everything osTicket could refuse before it changes anything: closing a ticket that cannot be closed (open tasks, missing required fields, missing help topic) returns `400` with osTicket's reason, as does a priority on a ticket form without priority field. The ticket's own fields are saved together in one step instead of up to seven. (#24)
- A request without a valid API key is answered `401` before its body is read; before, an invalid or empty body of an update or subticket link was answered `400` first. A body value of the wrong kind (an array or a boolean where a number or a name is expected) is answered `400` instead of a server error. A note that osTicket refuses after the ticket has been changed is answered `500`, not `400`, because the request was not rejected as a whole; a note osTicket would refuse is found before anything is changed. (#20, #24)
- Changing the help topic with `topicId` was answered with success but not saved: the value was written past osTicket's data model, which only saves fields set through it. (#24)
- An error while the plugin registered its routes broke every API request, including osTicket's own endpoints. It is now written to the server log, and osTicket's endpoints keep working. (#24)
- The note format the update sets in `$_POST` for the Markdown Support plugin was left in place when posting the note failed; the request's own values are now restored in every case. (#24)
- A JSON request body that is not an object or array (for example `123`) is answered with `400` instead of a server error. (#17)
- `PATCH`/`PUT /tickets/{number}.json` through osTicket's API dispatcher never matched: the route was registered with two methods at once, which osTicket's dispatcher does not support. Updates only worked through the old script URL. (#17)
- The upgrade check read `plugin.php` on every request and stored the new version even when the upgrade failed. It now uses the plugin info osTicket has already loaded and stores the version only once the API key columns are in place; a failed upgrade is retried at most every five minutes, not on every request. Old files in `/api/` that cannot be removed are written to the server log for removal by hand. (#17)
- The cleanup of old files deleted every `api/tickets-*.php`, including files the plugin did not write, and found the end of its `.htaccess` block only by a hard-coded last rule. It now removes only the scripts it shipped and its own rewrite block. (#17)
- Ticket update ignored the priority. `openapi.yaml` documented a `priority` field, but `update()` had no branch for it, so the request succeeded and the priority stayed unchanged. The update now accepts `priorityId` (name or ID, e.g. `High` or `4`) and `priority` as alias, writes it through the ticket form like osTicket core does, and refreshes the search view. Unknown names return 404, a ticket form without priority field returns 400.
- `POST /tickets.xml` ignored the XML request body. The plugin takes over this route from osTicket core but only parsed JSON bodies, so ticket creation via XML failed with validation errors. The body is now parsed with osTicket's own parser for the requested format (JSON or XML), so a JSON body is parsed even without a JSON content type, and osTicket core validates the request (including attachments) as on its own route, without logging the plugin's own parameters as unexpected data. Form-encoded and multipart posts are still read as before; `email` is unchanged. (#18)
- A JSON or XML body sent with the form-encoded content type, as `curl -d` without `-H` and osTicket's own sample client `scripts/api_ticket_create.php` send it, is read in the format of the URL on ticket creation, update and subticket link. Before, ticket creation took the plugin's own parameters (`departmentId`, `format`, `parentTicketNumber`) only from a body sent as `application/json` and ignored them otherwise, and update and subticket link did not read such a body at all. A body that starts with `{` or `[` (JSON) or `<` (XML) counts as such; other form-encoded and all multipart posts are read as form fields. Form fields sent with PATCH or PUT, which PHP does not parse and which `openapi.yaml` lists for ticket update, are now read from the body too; before, such an update answered 400 "No data provided". (#36)
- An unknown ticket number fell back to the internal ticket ID. Get, delete and the parent lookup (`parentTicketNumber`) retried a number that was not found as an internal ID, so a mistyped or deleted number such as `123` could read, delete or become the parent of an unrelated ticket. Lookups now go by ticket number only; an unknown number returns 404. This is a breaking change for clients that pass internal IDs (see Changed). (#19)
- XML responses could be invalid or empty. Array keys that are not valid XML element names (e.g. department names with spaces like `IT Support` in the stats output, numeric keys) became element names and produced malformed XML, and a failed conversion was still sent with status 200. Such keys are now written as `<item name="IT Support">`, and a failed conversion returns a 500 error. List items keep the `<item>` element and now carry their index as `name` attribute (`<item name="0">`); keys that are valid names, including non-ASCII ones such as `Büro`, stay plain elements (characters XML names do not allow, such as `µ` or `²`, use the `item` form). Control characters and invalid UTF-8 in keys and values are replaced with U+FFFD instead of breaking the XML or emptying the value. (#23)

## [Upstream 2.5.0] - 2026-12-12

Changes of the original project; not the 2.5.0 of this fork.

### Changed
- Setting `parentTicketNumber` when creating or updating a ticket requires the Subtickets permission (`can_manage_subtickets`)
- The subticket parent and list endpoints require the Read permission (`can_read_tickets`) in addition to the Subtickets permission
- The endpoint scripts (`api/*.php`) answer `404 Not found` while the plugin or its "enabled" setting is disabled
- `statusId` only accepts statuses in the open or closed state
- `staffId` requires an active agent with access to the ticket's department
- Ticket updates validate all fields, including `note` and `noteFormat`, before changing anything; a request rejected by validation leaves the ticket unchanged
- Wildcard API key validation is used only while the API Key Wildcard plugin is active with an enabled instance
- Attachment download serves only files attached to ticket thread entries
- Server errors (5xx except 501), PHP errors and errors without an HTTP status code return a generic message; details go to the server log
- Ticket statistics are computed with a single aggregated query

### Fixed
- Clearing all permission checkboxes of an API key and saving now stores the cleared permissions
- Saving the permission table only changes the keys shown in it; keys created meanwhile keep their permissions
- Array values for search parameters are rejected with 400

### Upgrade notes
- **Subtickets permission for `parentTicketNumber`:** API keys that set `parentTicketNumber` on create or update now need `can_manage_subtickets`. Without it the request fails with 403. Grant the permission in Admin Panel → Plugins → API Endpoints for each affected key.
- **Read permission for subticket lookups:** API keys that call the subticket parent or list endpoint now also need `can_read_tickets`, otherwise 403.
- **Disabled plugin:** while the plugin or its "enabled" setting is disabled, the endpoint scripts (`api/*.php`) answer 404. Ticket create and update requests then fall back to osTicket core. Check that the plugin instance is enabled after the upgrade.
- **API Key Wildcard plugin:** keys that only work through the API Key Wildcard plugin stop working while that plugin is inactive or has no enabled instance.
- **`statusId`:** archived and deleted statuses are rejected with 400. Use an open or closed status.
- **`staffId`:** the agent must be active and have access to the ticket's department (primary or extended access), otherwise 400. When moving and assigning in one request, the target department counts.
- **Attachment download:** only files attached to ticket thread entries are served. Other files, for example uploads in custom form fields, return 403.
- **Error messages:** 5xx responses (except 501) and errors without an HTTP status code now return a generic message (`Internal server error` or `Request could not be processed`). Look in the server log for details.
- **Search parameters:** array values for query parameters (for example `sort[]=…`) return 400.
- **Permission table:** reload the plugin settings page after upgrading before changing API key permissions. A page opened before the upgrade saves no permission changes.

### Security
- Tightened permission and scope checks of the extended endpoints, see [GHSA-7fx5-3c4m-93v7](https://github.com/markus-michalski/osticket-api-endpoints/security/advisories/GHSA-7fx5-3c4m-93v7)

## [2.10.0] - 2026-11-28

Basis: Original [markus-michalski/osticket-api-endpoints v2.4.0](https://github.com/markus-michalski/osticket-api-endpoints/releases/tag/v2.4.0) (abgeglichen 2026-11-28).

### Changed
- History linked with the original up to v2.4.0. All of its changes were already part of this fork (email filter in tickets-search, our fixes #8, #9, #10, #13, README credits, CONTRIBUTING.md); no code change from the sync.
- CI: all GitHub actions pinned to commit SHAs instead of tags (security workflow v1.2.0).

### Fixed
- Plugin settings: the endpoint overview showed broken HTML fragments after the Knowledge Base entry since 2.8.0 (`/kb/<slug>` was mangled). Text only, no behaviour change.


## [2.9.0] - 2026-11-08

### Added
- `PATCH tickets-update`: optional field `feedback` (boolean) next to `statusId`. While the status changes it is passed to the Feedback plugin (studio-prisma/osticket-plugin-feedback 0.2+) as `$_POST['feedback_ask']` (`1`/`0`), the same bridge as `$_POST['format']` for Markdown Support. `true` asks the customer's satisfaction question if the plugin's rules allow it, `false` switches it off for the ticket. Left out, nothing is set and the plugin's own setting decides. Invalid values are refused with 400 before any change; `$_POST` is restored after the call.

## [2.8.0] - 2026-11-08

### Added
- Knowledge base endpoints for FAQ categories and articles. There is no delete; hiding an article means setting it to `internal`.
  - `GET /api/kb-categories-list.php`: all categories with parent, visibility and article count.
  - `POST /api/kb-categories-create.php`, `PATCH /api/kb-categories-update.php/{id}.json`: name, description, notes, parent, visibility. A category cannot become its own parent or move below one of its subcategories.
  - `GET /api/kb-faq-search.php`: text, category, visibility, slug; paging.
  - `GET /api/kb-faq-get.php/{id}.json`: article with answer (HTML), notes and help topics.
  - `POST /api/kb-faq-create.php`, `PATCH /api/kb-faq-update.php/{id}.json`: title, answer, category, notes, visibility (`internal`, `public`, `featured`). Fields left out keep their value; help topics and attachments stay linked.
- Changes go through osTicket's `FAQ::update()` and `Category::update()`, so the answer is sanitized like in the staff UI and duplicate titles/names are refused. New articles and categories are internal unless `visibility` is set.
- Article responses report `visibleInPortal` (article and category public), and `slug`/`publicUrl` for friendly `/kb/<slug>` URLs. The slugs are read from the `RewriteRule ^kb/<slug>$ kb/faq.php?id=<ID>` lines of the root `.htaccess`; the file is never written.
- Two API key permissions, off by default: `can_read_kb`, `can_write_kb`. Write does not imply read.

### Fixed
- Updating the plugin left the task rewrite rules behind in `api/.htaccess`: removing the old rule block stopped at the subticket unlink rule. The template now ends with an explicit end marker, and leftover plugin rules from earlier updates are removed.

## [2.7.0] - 2026-11-07

### Added
- `PATCH /api/tickets-update.php/{number}.json` accepts `subject` to rename a ticket. The subject is written as the answer of the ticket form's subject field, so `ticket__cdata` and the subject search follow. The change is logged as an "edited" thread event with the old and the new subject, like an edit in the staff UI. An unchanged subject is skipped.
- Validation, before any other field of the request is changed: string, trimmed, not empty, valid UTF-8, a single line without control characters, no HTML (refused, not stripped), at most the length configured on the subject field of the ticket form (255 if none). Errors are answered with 400.


### Added
- Task endpoints for osTicket tasks, standalone or linked to a ticket:
  - `GET /api/tickets-tasks-get.php/{number}.json`: task with description, internal notes and updates.
  - `GET /api/tickets-tasks-search.php`: filter by ticket, status, department, agent, team, unassigned, overdue, standalone, title/number; paging and sorting.
  - `POST /api/tickets-tasks-create.php`: title, description, ticket, department, agent or team, due date. Returns 201 with the task.
  - `PATCH /api/tickets-tasks-update.php/{number}.json`: title, link/move/unlink ticket, due date, transfer, assign/unassign, close/reopen, internal note, update. All input and permissions are checked before the first change; the response lists what changed.
  - `DELETE /api/tickets-tasks-delete.php/{number}.json`: deletes the task with its thread.
- Five new permissions, one checkbox each: `can_create_tasks`, `can_update_tasks`, `can_read_tasks`, `can_search_tasks` (falls back to read), `can_delete_tasks`. Columns are added on update. Ticket permissions do not grant task access.
- New setting "Tasks as Agent", separate from "Reply as Agent". Changes run as this agent, so osTicket applies its role per department, logs the same events and sends the same agent alerts as the staff UI. "Off" disables all task changes; reading needs only the key permission.
- Linking, moving, unlinking, creating and deleting a task leaves an internal note on the affected tickets.
- `ApiBootstrap::execute()` takes an optional success status code.

### Fixed
- `isMarkdownPluginActive()` threw an `ArgumentCountError` on osTicket 1.18 when the Markdown Support plugin was missing (`PluginManager::getInstance()` needs an argument there). It now returns false.
- A JSON request with an empty body failed with "Syntax error" even where the body is optional. A JSON scalar as body now gets a 400 instead of a server error.

### Security
- PHP runtime errors (`TypeError`, `ArgumentCountError`, ...) are answered with a generic 500. Their messages contained server paths and were sent to the client as 400. The details go to the PHP error log.

## [2.5.1] - 2026-11-01

### Changed
- "Reply as Agent" is a dropdown of the active agents instead of a text field, with "Off" as the empty choice. It still stores the username, so a username typed into 2.5.0 keeps working. The agent list is loaded only when the settings form is shown or saved, not on every request.

## [2.5.0] - 2026-11-01

### Added
- `POST /api/tickets-reply.php/{number}.json` posts a public reply to the customer. osTicket emails it to the recipients like a reply from the staff UI: department template, signature, sender name. Options: `format` (`text` or `html`), `replyTo` (`all` or `user`), `signature` (`mine`, `dept` or `none`), `alert` (`false` posts without email). Returns JSON with ticket number, thread entry ID and the agent name.
- New permission `can_reply_tickets` (column added on update, checkbox in the plugin's permission table). `can_update_tickets` does not imply it.
- New setting "Reply as Agent": username, email or ID of the agent replies are posted as. Empty keeps the endpoint off. The agent must be active and allowed to reply in the ticket's department, otherwise 403.

### Security
- A reply email cannot be recalled, so the endpoint is off by default twice: no API key has the permission, and no agent is set. Replies never assign the ticket (`claim=false`) and are capped at 65535 bytes. Markdown is rejected because the Markdown Support plugin does not convert JSON requests for the email, and the customer would receive raw Markdown.

## [2.4.1] - 2026-10-31

### Fixed
- Ticket update ignored the priority. `openapi.yaml` documented a `priority` field, but `update()` had no branch for it, so the request succeeded and the priority stayed unchanged. The update now accepts `priorityId` (name or ID, e.g. `High` or `4`) and `priority` as alias, writes it through the ticket form like osTicket core does, and refreshes the search view. Unknown names return 404, a ticket form without priority field returns 400.

## [2.4.0] - 2026-10-27

Release of the studio-prisma fork on top of upstream [v2.4.0](https://github.com/markus-michalski/osticket-api-endpoints/releases/tag/v2.4.0). Upstream now contains all fixes from this fork, including the 2.3.5 security fix (upstream #11, #13). The plugin code matches upstream v2.4.0; the fork adds the repository URL, packaging and CI below.

### Added
- `email` filter on `/api/tickets-search.php` (upstream #7)
- `tools/build-zip.sh` builds the install package from `.releaseinclude`: reproducible, refuses missing paths, uncovered PHP files, development directories and literal secrets
- `Release` workflow: on a `v*` tag it checks that `plugin.php` matches the tag, builds the package, takes the notes from this file, attaches `api-endpoints-vX.Y.Z.zip` and a signed build-provenance attestation
- Dependency review on pull requests

### Changed
- `plugin.php` `url` and the README download link point to this fork and its releases
- CI workflow token is read-only; dev dependencies resolve against PHP 8.2, PHPUnit 11.5.57 (development only, not part of the package)
- README credits contributors (upstream #14)

### Fixed
- Subticket endpoints: resolve the Subticket Manager plugin via `PluginManager` and stop the infinite `getApiKey()` recursion when `api-key-wildcard` is absent (upstream #10, issue #12)
- Bootstrap catches `Throwable` instead of `Exception` (upstream #9)
- Statistics: cast the staff name to string before `strcmp` (upstream #8)

### Security
- Ticket creation authenticates before anything else (upstream #13, already in fork 2.3.5)

## [2.3.5] - 2026-10-26

### Security
- `POST /api/tickets.json` created tickets without an API key. The plugin's route replaces osTicket's own ticket-creation route, and `handleTicketCreation()` called `create()` with the key check skipped (`setSkipApiKeyValidation(true)`) although it had never checked the key itself. The key and its `can_create_tickets` permission are now checked first, before any parameter is validated, so an unauthenticated caller also no longer learns from the validation errors which departments or ticket numbers exist. Regression test: `tests/Unit/TicketCreationAuthTest.php`.

## [2.3.4] - 2026-03-05

### Fixed
- prevent ApiEndpointsConfig class redeclaration in file.php

## [2.3.3] - 2026-03-04

### Changed
- add attachment download endpoint to OpenAPI spec

### Fixed
- trim whitespace in department name comparison
- resolve sub-department name lookup failure
- resolve departmentId "Unexpected data" error on ticket creation

## [2.3.2] - 2026-03-03

### Fixed
- use ORM property access for attachment inline flag

## [2.3.1] - 2026-03-03

### Fixed
- use direct iteration instead of getSeparates() for thread attachments

## [2.3.0] - 2026-03-03

### Added
- add attachment download endpoint and metadata in thread entries

### Changed
- add OpenAPI 3.1 specification for all API endpoints

## [2.2.2] - 2026-02-22

### Fixed
- return structured JSON error responses instead of text/plain

## [2.2.1] - 2026-02-21

### Fixed
- convert data-URI attachments for postNote() compatibility

## [2.2.0] - 2026-02-21

### Added
- pass attachments to notes in update endpoint

### Changed
- update README for clarity and remove outdated API documentation

## [2.1.2] - 2025-12-25

### Fixed
- clear overdue flag when setting future due date

## [2.1.1] - 2025-12-25

### Fixed
- use ORM property setter instead of ht array

## [2.1.0] - 2025-12-25

### Added
- Add dueDate parameter to ticket update endpoint

### Changed
- Add .phpunit.cache/ to gitignore

### Fixed
- Initialize $ht property in mock Ticket class

## [2.0.2] - 2025-12-17

### Fixed
- Handle null return from Osticket::get_path_info()

## [2.0.1] - 2025-12-17

### Fixed
- Rename Format enum to MessageFormat to avoid osTicket conflict
- Load main.inc.php directly in API files for correct osTicket bootstrap
- Use SCRIPT_FILENAME for main.inc.php path calculation
- Correct dirname level to 4 for main.inc.php path
- Correct dirname level in ApiBootstrap for osTicket main.inc.php

## [2.0.0] - 2025-12-17

### Changed
- Update PHP requirement to 8.1+ and test count to 168
- update package validation for new services and enums
- extract TicketService for CRUD operations
- extract validation & permission logic into services
- Extract ApiBootstrap and modernize to PHP 8.1+
- added zip to .gitignore
- Auto-sync from Markus-PC

### Fixed
- Update CI matrix to PHP 8.2+ (PHPUnit 11 requirement)
- Restore original composer.json for PHP 7.4+ compatibility
- Restore original composer.lock for PHP 8.1 compatibility

## [1.0.0] - 2025-11-08

### Added
- Add XML support to tickets-stats.php and tickets-statuses.php
- Add test infrastructure for integration tests
- Register DELETE Unlink Subticket endpoint in deployment system
- Implement DELETE Unlink Subticket endpoint
- Register POST Create Subticket Link endpoint in deployment system
- Implement POST Create Subticket Link with department authorization
- Register GET List Children endpoint in deployment system
- Implement GET List Children endpoint with DRY refactoring
- Register GET Parent Endpoint in deployment system
- Add subticket permission system and controller foundation
- Add tickets-statuses API endpoint for dynamic status lookup

### Changed
- Reset CHANGELOG.md für Release 1.0.0
- Add GitHub Actions workflow for automated testing
- Remove all debug logging from production code
- Remove test script with API key from git tracking
- Add cleanup step before CREATE subticket tests
- Change subticket endpoints to use ticket numbers instead of IDs
- Bump version to 1.2.1 for deployment
- Simplify SubticketApiController by removing plugin checks
- Replace dynamic .htaccess generation with static template
- debug: write to file instead of error_log to bypass config issues
- debug: add logging to tickets-get.php to diagnose wildcard routing
- debug: add constructor logging to track class instantiation
- debug: test both pre_uninstall AND uninstall hooks
- debug: add test logs to identify which hook is actually called
- cleanup only on uninstall, not on disable
- Remove redundant permission note and highlight important message
- Replace endpoint enable checkboxes with info section
- Add debug logging for subticket checkbox visibility issue
- Make API file deployment and .htaccess management dynamic
- Add comprehensive subticket API documentation
- Apply code review fixes from agent reviews
- Add SubticketPluginUnavailableTest integration tests
- Add SubticketWorkflowTest integration tests
- Add RED phase tests for DELETE Unlink Subticket endpoint
- Add RED phase tests for POST Create Subticket Link endpoint
- Add RED phase tests for GET List Children endpoint
- Add RED phase tests for GET Parent Ticket endpoint
- Add CLAUDE.md to .gitignore
- Initial repository setup for API Endpoints Plugin

### Fixed
- Behebe verbleibende 11 Test-Failures (11 → 0)
- Implement plugin availability control for tests (27 → 16 failures)
- Resolve all test errors (22 → 0) by fixing ID/Number confusion
- Pin doctrine/instantiator to ^1.5 for PHP 7.4 compatibility
- Improve test infrastructure and controller error handling
- Use HTTP 422 instead of 409 for duplicate relationships
- Use array data from getChildren instead of Ticket lookup
- Load SubticketPlugin class in all subticket API endpoints
- Use direct SubticketPlugin instantiation instead of PluginManager
- Use correct Subticket Manager Plugin method signatures
- Use correct unlinkTicket method instead of non-existent removeLink
- Add shutdown handler workaround for removeLink exit issue
- Correct PATH_INFO format in test URLs (use /.json and /.xml instead of .json and .xml)
- Resolve HTTP 500 errors in topicId update and parent lookup
- Always replace .htaccess rules on plugin enable to apply template updates
- Allow PATH_INFO suffix in .htaccess rules for stats/statuses/search
- Change getApiKey() visibility from private to protected
- Remove trailing slash from tickets-search.php .htaccess rule
- Add missing files to .releaseinclude for deployment
- Correct TEST_CURL_COMMANDS.sh BASE_URL for direct API access
- correct .htaccess trailing slash logic for subticket endpoints
- move cleanup to enable() - osTicket doesn't call uninstall hooks
- use pre_uninstall hook instead of uninstall for cleanup
- remove debug logging and make installed_version field visible
- remove obsolete endpoint validation from pre_save
- add debug logging to cleanup methods for troubleshooting
- Cleanup works now even after plugin deletion
- Simplify subticket checkbox rendering - always show without plugin check
- Show can_manage_subtickets checkbox even without Subticket Manager Plugin
- Use setTopicId() method instead of direct property access
- Address critical security and performance issues from Phase 2 review

### Security
- Remove API key from error logs
- Fix critical vulnerabilities in legacy API endpoints

[2.2.0]: https://github.com/markus-michalski/osticket-api-endpoints/releases/tag/v2.2.0
[2.2.1]: https://github.com/markus-michalski/osticket-api-endpoints/releases/tag/v2.2.1
[2.2.2]: https://github.com/markus-michalski/osticket-api-endpoints/releases/tag/v2.2.2
[2.3.0]: https://github.com/markus-michalski/osticket-api-endpoints/releases/tag/v2.3.0
[2.3.1]: https://github.com/markus-michalski/osticket-api-endpoints/releases/tag/v2.3.1
[2.3.2]: https://github.com/markus-michalski/osticket-api-endpoints/releases/tag/v2.3.2
[2.3.3]: https://github.com/markus-michalski/osticket-api-endpoints/releases/tag/v2.3.3
[2.3.4]: https://github.com/markus-michalski/osticket-api-endpoints/releases/tag/v2.3.4
[Unreleased]: https://github.com/studio-prisma/osticket-api-endpoints/compare/v3.3.0...HEAD
[3.3.0]: https://github.com/studio-prisma/osticket-api-endpoints/compare/v3.2.0...v3.3.0
[3.2.0]: https://github.com/studio-prisma/osticket-api-endpoints/compare/v3.1.1...v3.2.0
[3.1.1]: https://github.com/studio-prisma/osticket-api-endpoints/compare/v3.1.0...v3.1.1
[Upstream 3.0.1]: https://github.com/markus-michalski/osticket-api-endpoints/releases/tag/v3.0.1
[3.1.0]: https://github.com/studio-prisma/osticket-api-endpoints/compare/v2.10.0...v3.1.0
[Upstream 3.0.0]: https://github.com/markus-michalski/osticket-api-endpoints/releases/tag/v3.0.0
[Upstream 2.5.0]: https://github.com/markus-michalski/osticket-api-endpoints/releases/tag/v2.5.0
[2.10.0]: https://github.com/studio-prisma/osticket-api-endpoints/compare/v2.9.0...v2.10.0
[2.9.0]: https://github.com/studio-prisma/osticket-api-endpoints/compare/v2.8.0...v2.9.0
[2.4.0]: https://github.com/markus-michalski/osticket-api-endpoints/releases/tag/v2.4.0
[2.4.1]: https://github.com/studio-prisma/osticket-api-endpoints/releases/tag/v2.4.1
[2.5.0]: https://github.com/studio-prisma/osticket-api-endpoints/releases/tag/v2.5.0
[2.5.1]: https://github.com/studio-prisma/osticket-api-endpoints/releases/tag/v2.5.1
[2.6.0]: https://github.com/studio-prisma/osticket-api-endpoints/releases/tag/v2.6.0
[2.7.0]: https://github.com/studio-prisma/osticket-api-endpoints/releases/tag/v2.7.0
