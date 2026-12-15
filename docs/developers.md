# Developer guide

[Türkçe](developers.tr.md)

## Hooks

OpenBuilder's own hooks start with `openbuilder/`.

Actions:

| Hook | Arguments |
| --- | --- |
| `openbuilder/loaded` | plugin object |
| `openbuilder/forms/pre_render` | widget settings, widget |
| `openbuilder/forms/validation` | record, submit handler |
| `openbuilder/forms/process` | record, submit handler |
| `openbuilder/forms/new_record` | record, submit handler |
| `openbuilder/forms/mail_sent` | action settings, record |
| `openbuilder/forms/webhooks/response` | HTTP response, record |
| `openbuilder/forms/actions/register` | actions registrar |
| `openbuilder/forms/actions/after_run` | action, exception or null |
| `openbuilder/theme/register_conditions` | conditions manager |
| `openbuilder/site/breadcrumbs/render` | before, after, widget |

Filters:

| Hook | Purpose |
| --- | --- |
| `openbuilder/kit/include_templates` | Whether to add theme templates when a kit request omits them; arguments: boolean (default true), context (`export` or `import`), kit process. Explicit customization exclusions still apply. |
| `openbuilder/forms/atomic/validation_error` | Extra atomic form validation after built-in checks; arguments: error (default null), sanitized values by posted ID, saved field elements by element ID. Return a non-empty string to stop submission. |
| `openbuilder/admin/is_screen` | Whether the current admin screen belongs to OpenBuilder; boolean input, default false at the call site |
| `openbuilder/admin/page_header` | Header title, description and actions; arguments: header array, navigation screen ID. Add/edit screens replace the actions with a link back to the list afterwards. |
| `openbuilder/compat/enabled` | Switch the compatibility layer on or off |
| `openbuilder/modules`, `openbuilder/modules/statuses` | The module list and its switches |
| `openbuilder/widgets/families` | Widget families that are loaded |
| `openbuilder/theme_builder/document_types` | Template types of the Theme Builder |
| `openbuilder/display_conditions/check` | Result of an element's display conditions |
| `openbuilder/search/max_results` | Most results the Search widget fetches (default 100, 0 for no limit) |
| `openbuilder/tags/site_option_allowlist` | Option names the Site Option (Plus) tag may output |
| `openbuilder/migration/supported_widgets` | Widgets the migration scan counts as rendered |
| `openbuilder/i18n/fallback_domains` | Text domains missing translations are borrowed from |
| `openbuilder/forms/fields`, `openbuilder/forms/render/item` | Form field types and the markup of one field |
| `openbuilder/forms/submit_actions`, `openbuilder/forms/record/actions_before` | Actions of a submission |
| `openbuilder/forms/wp_mail_fields`, `.../wp_mail_headers`, `.../wp_mail_message` | Parts of the email action |
| `openbuilder/forms/webhooks/request_args`, `.../slack/webhook_args`, `.../discord/webhook_args` | Outgoing requests |
| `openbuilder/forms/upload_path`, `.../upload_url`, `.../upload/blocked_extensions` | File uploads |
| `openbuilder/forms/atomic/*` | The same for atomic (v4) forms |

Widget families supplied through `openbuilder/widgets/families` may declare a `requires`
map. Each key is a widget class name prefix; each value is an Elementor class name
or a list of requirements. A `control:` prefix checks a registered control instead,
for example `control:nested-elements-repeater`. All matching requirements must exist.
The registry checks them before loading the widget class and skips it if any are missing.
See `src/Widgets/Registry.php` and `src/Widgets/Loop/family.php`.

## Premium hook compatibility

Sites built with the premium add-on often carry custom code that hooks into it.
While the premium add-on is not active, OpenBuilder fires the premium hook next
to each of its own hooks that mirrors it, with the same arguments:

- Actions: `elementor_pro/forms/new_record`, `validation`, `process`,
  `mail_sent`, `webhooks/response`, `actions/register`, `actions/after_run`,
  `fields/register` and `elementor/theme/register_conditions`.
- Filters: `elementor_pro/forms/wp_mail_fields`, `wp_mail_headers`,
  `wp_mail_message`, `webhooks/request_args`, `slack/webhook_args`,
  `discord/webhook_args`, `submit_actions`, `record/actions_before`,
  `render/item`, `upload_path`, `upload_url` and `filetypes/blacklist`.
- The premium base classes that such code extends (theme condition, form field
  and the fields registrar) are answered with OpenBuilder's own classes.
- Front-end scripts find a small `elementorProFrontend` object for popup code.

`elementor_pro/init` is deliberately not fired, because code hooked there
expects the whole premium plugin object. The layer has its own module switch
(`pro-hooks`).

## Module switches

Modules: `theme-builder`, `dynamic-tags`, `widgets`, `custom-css`,
`custom-attributes`, `template-library`, `forms`, `popups`, `custom-assets`,
`custom-code`, `effects`, `pro-hooks`.

Switch them under **OpenBuilder > Modules** or with WP-CLI. Content saved with a
switched-off module stays in the database and comes back when the module is
switched on again.

## WP-CLI

The commands are available while the premium add-on is not active.

    wp openbuilder modules list
    wp openbuilder modules enable <id>
    wp openbuilder modules disable <id>
    wp openbuilder theme-builder list
    wp openbuilder theme-builder clear-conditions
    wp openbuilder cache clear
    wp openbuilder migrate status

## Form submissions over REST

For users who may open the submissions screen (`manage_options`):

    GET    /wp-json/openbuilder/v1/submissions          status, search, form, after, before, page, per_page
    GET    /wp-json/openbuilder/v1/submissions/forms    the forms that have submissions
    GET    /wp-json/openbuilder/v1/submissions/<id>     one submission with its values and action log
    POST   /wp-json/openbuilder/v1/submissions/<id>     status (new, trash) or is_read
    DELETE /wp-json/openbuilder/v1/submissions/<id>     to the trash; force=true deletes for good

`form` is "post ID:element ID" as returned by `/forms`; `after` and `before` are dates written as
`2026-12-31`. The list leaves the visitor's address and browser out; one submission includes them.

## Template conditions

The rule picker (`assets/js/conditions-picker.js`) is shared by the Theme Builder screen, the custom
code screen and the editor. Conditions are read and saved through
`/wp-json/openbuilder/v1/templates/<id>/conditions`; in the editor the dialog opens from the
template's settings (event `openbuilder:conditions:open` on `elementor.channels.editor`).

The picker resolves a saved item's name with
`GET /wp-json/openbuilder/v1/conditions/label`. Required arguments are `condition`
(string, the condition name) and `id` (integer, the target object's ID). It requires
`publish_posts` and returns `{ id, label }` for a post, term or author. Post titles
also require `read_post` for that post. Missing or unreadable objects return an empty
label; conditions that do not target an object return a 400 error.

## Email marketing services

The form actions for Mailchimp, ActiveCampaign, GetResponse, ConvertKit,
MailerLite (Classic and the new platform), Drip and MailPoet send each
submission to the service. API keys are entered under **Elementor > Settings >
Integrations** and are stored in the options the premium add-on uses
(`elementor_pro_mailchimp_api_key` and so on), so keys saved earlier keep
working. A key can also be set per form in the widget. MailPoet needs the
MailPoet plugin and no key.

Lists, groups and fields are loaded in the editor when the action's section is
opened. The error message of a failed request never includes the subscriber's
address.

## Building assets

Scripts and styles that WordPress loads by URL ship with a minified copy next to
the source: `assets/js/admin.js` has `assets/js/admin.min.js`, and the same for
CSS. `OpenBuilder\Support\Assets::src()` serves the `.min` file unless
`SCRIPT_DEBUG` is on or the file is missing, so the readable source is what you
see while debugging. Handles and version strings do not change. Translation
files keep working: WordPress maps `admin.min.js` back to `admin.js` when it
looks for the script's `.json` file.

- Edit the source file, never the `.min` file.
- Run `npm install` once (it installs esbuild), then `npm run build`.
- Commit the changed `.min` files with the source.
- The build leaves existing `*.min.*` files, `assets/lib`, `assets/icon-sets` and
  `assets/css/widgets/templates` alone. The templates are read from disk by
  Elementor and never loaded by URL. When you register a new script or
  stylesheet, pass its path through `Assets::src()`.
- `package.json` and `package-lock.json` stay out of release zips (`.distignore`).

## Updates

OpenBuilder is not on WordPress.org. It updates from its own server:

- The plugin header's `Update URI` is `https://mehmetaksoy.dev/updates/openbuilder/`.
  - WordPress therefore asks `OpenBuilder\Support\Updater` for updates through the `update_plugins_mehmetaksoy.dev` filter.
  - It never offers a WordPress.org plugin with the same slug.
- The updater reads `https://mehmetaksoy.dev/updates/openbuilder/info.json`, keeps the answer for an hour and a failed request for 15 minutes.
  - "Check again" on the Updates screen asks the server again.
  - When the server cannot be reached during WordPress's twice-daily check, the update shows at the next check.
- New versions show on the Plugins and Updates screens, in WP-CLI and in automatic updates. "View details" shows the `sections` of the JSON file.
- Before WordPress installs a package, the updater downloads it itself and checks its SHA-256 against `sha256`.
  - It refuses a package from the update folder, or an OpenBuilder upgrade, that `info.json` does not list. It asks the server once more first, in case the cached answer is old.
  - `download_url` must use HTTPS and the host that served `info.json`.
- `OPENBUILDER_UPDATE_INFO_URL` in `wp-config.php`, or the `openbuilder/update/info_url` filter, changes the address.
  - An empty string switches updates off.
  - Only `https://` addresses are used.

`info.json`:

```json
{
  "name": "OpenBuilder",
  "slug": "openbuilder",
  "version": "0.9.1",
  "download_url": "https://mehmetaksoy.dev/updates/openbuilder/openbuilder-0.9.1.zip",
  "sha256": "<64 hex characters>",
  "homepage": "https://mehmetaksoy.dev/",
  "author": "OpenBuilder contributors",
  "requires": "6.8",
  "tested": "7.2",
  "requires_php": "7.4",
  "last_updated": "2026-12-15",
  "sections": { "description": "<p>…</p>", "changelog": "<h4>0.9.1</h4><ul><li>…</li></ul>" }
}
```

- `version`, `download_url` and `sha256` are required. Without them, or with a different `slug`, no update is offered.
- `sections` may contain the HTML that `wp_kses_post()` allows.

To publish a version:

1. Raise the version in `openbuilder.php` (header and `OPENBUILDER_VERSION`) and `readme.txt`, and add a `CHANGELOG.md` section.
2. Build the zip with `git archive` as `openbuilder-<version>.zip`. Its top folder is `openbuilder/`.
3. Run `node tools/update-info.mjs openbuilder-<version>.zip > info.json`.
4. Upload the zip first, then `info.json`, to the update folder. Keep the older zips there; their names never change.

## Translations

- Text domain: `openbuilder`. Files live in `languages/`.
- `openbuilder.pot` is the template. A language needs
  `openbuilder-<locale>.po`, the `.mo` and `.l10n.php` files made from it, and
  one `.json` file per script.
- Build them with `wp i18n make-mo languages`, `wp i18n make-php languages` and
  `wp i18n make-json languages`.
- Where OpenBuilder has no translation of its own, the same English text is
  looked up in Elementor's language pack. Change the list of text domains with
  the `openbuilder/i18n/fallback_domains` filter, or return an empty array to
  switch this off. That also stops the site's own Elementor Pro language file
  (`elementor-pro-<locale>.mo` or `.l10n.php`, used while Pro is not active) from
  being borrowed from; `openbuilder/i18n/pack_directory` moves the folder it is
  read from.
- Scripts that depend on `wp-i18n` get their translations automatically.
