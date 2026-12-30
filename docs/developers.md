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
| `openbuilder/donate_url` | Address of the "Support the project" links on the Plugins screen and in the footer of OpenBuilder's screens (default `OPENBUILDER_DONATE_URL`, https://buymeacoffee.com/mehmetaksoy). Only `https://` addresses are used; return an empty string to hide the links. |
| `openbuilder/author_url` | Address the author's name links to on the Plugins screen and the dashboard card (default `OPENBUILDER_AUTHOR_URL`, https://mehmetaksoy.dev/open-source/#openbuilder). Only `https://` addresses are used; return an empty string for plain text. |
| `openbuilder_feature_cards` | Cards on the OpenBuilder dashboard's Features grid; argument: array of cards. A card has `title` (required) and optionally `id`, `description`, `icon` (an admin icon alias), `tone`, `active`, `url` (a screen to open) or `download` (an external page, opens in a new tab), `planned`. Other keys and non-array values are dropped. Companion plugins such as OpenImage add their card here. |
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
| `openbuilder/off_canvas/id` | Id of an off-canvas panel and of the links that open it |
| `openbuilder/forms/fields`, `openbuilder/forms/render/item` | Form field types and the markup of one field |
| `openbuilder/forms/submit_actions`, `openbuilder/forms/record/actions_before` | Actions of a submission |
| `openbuilder/forms/wp_mail_fields`, `.../wp_mail_headers`, `.../wp_mail_message` | Parts of the email action |
| `openbuilder/forms/webhooks/request_args`, `.../slack/webhook_args`, `.../discord/webhook_args` | Outgoing requests |
| `openbuilder/forms/upload_path`, `.../upload_url`, `.../upload/blocked_extensions` | File uploads |
| `openbuilder/forms/upload_download_allowed` | Whether this visitor may download a form upload (`$allowed`, `$name`) |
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
(`pro-hooks`). It is off on new installations and stays on where OpenBuilder ran
before 1.2.0. While it is off, no premium
PHP hook fires and no premium class name is answered.

## Module switches

Modules: `theme-builder`, `dynamic-tags`, `widgets`, `custom-css`,
`custom-attributes`, `template-library`, `forms`, `popups`, `custom-assets`,
`custom-code`, `effects`, `pro-hooks`.

Switch them under **OpenBuilder > Modules** or with WP-CLI. Content saved with a
switched-off module stays in the database and comes back when the module is
switched on again.

## The OpenBuilder Code add-on

The WordPress.org package has no Custom Code module. `sh tools/build-code-addon.sh <folder>` builds
`openbuilder-code-<version>.zip`, a small plugin that adds the module back through the module, family and
kit component filters. It does nothing with the GitHub package, which contains the module.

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

## Form uploads

Files sent with a form are stored in `uploads/elementor/forms/protected` under a random name
(128 bits). The folder has a deny rule for Apache and LiteSpeed. Emails, submissions and webhooks
carry an `admin-ajax.php?action=openbuilder_form_file&file=…` address that sends the file as a
download. The address works without a login, because it is opened from emails; whoever has it can
open the file. Return `false` from `openbuilder/forms/upload_download_allowed` to ask for more,
for example a login. nginx does not read `.htaccess`: deny the folder in the server configuration
if you want the same rule there. Files stored before 1.2.4 stay where they were.

A folder set with `openbuilder/forms/upload_path` gets no deny rule, so a site can serve it itself
together with `openbuilder/forms/upload_url`.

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
  switch this off.
- Scripts that depend on `wp-i18n` get their translations automatically.
