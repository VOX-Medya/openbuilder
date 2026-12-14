# OpenBuilder

**English** · [Türkçe](docs/README.tr.md) · [Deutsch](docs/README.de.md) · [Español](docs/README.es.md) · [Français](docs/README.fr.md)

A free, GPL add-on for the free Elementor plugin: theme builder, forms, popups,
loop templates, dynamic tags, WooCommerce widgets, custom code, custom fonts and
icons.

A site built with the premium add-on keeps working after that add-on is
switched off: OpenBuilder reads the same widget names, setting keys, template
types, conditions index, popup settings, form fields and dynamic tag names, and
nothing is converted.

OpenBuilder is an independent project and is not affiliated with Elementor Ltd.

## Status

Version 0.1.0, in development, not released. Checked on WordPress 7.2, PHP 8.3
and Elementor 4.4.3, with 292 integration tests.

## What you get

- **Theme Builder:** header, footer, single, archive, search results, 404,
  section, product, product archive and loop item templates, with display
  conditions and theme locations. Conditions are edited on the Theme Builder screen or
  inside the editor.
- **Kit transfer:** export, import and revert theme templates with their display
  conditions through Elementor kits, without the premium add-on.
- **Admin screens:** full-width layouts with one shared slim header.
- **Widgets:** the 113 classic premium widget names, WooCommerce widgets
  included, with the same control keys.
- **Forms:** form widget, field types and multi-step forms. Actions after
  submit: email, email 2, redirect, webhook, Slack, Discord, activity log,
  CF7DB, popup, Collect Submissions and the email marketing services Mailchimp,
  ActiveCampaign, GetResponse, ConvertKit, MailerLite, Drip and MailPoet. A
  submissions screen with filters, bulk actions and CSV export.
- **Popups:** triggers, timing rules and display conditions.
- **Loop:** loop templates, Loop Grid, Loop Carousel, taxonomy filter and
  search.
- **Dynamic tags:** the 59 premium tag names, ACF and SCF tags, 12 additional
  `ob-*` tags and output options (fallback, truncate, find and replace,
  format).
- **Effects:** element display conditions (with 13 additional conditions),
  motion effects, sticky, scroll snap and page transitions.
- **Site tools:** custom CSS, custom attributes, custom code, custom fonts and
  icon sets, role manager (content-only editing), module switches, a migration
  scan and WP-CLI commands.
- **Existing custom code keeps running:** the premium add-on's form, theme
  condition and popup hooks are fired under their original names. See the
  [developer guide](docs/developers.md).

## Requirements

- WordPress 6.8 or newer and PHP 7.4 or newer
- The free Elementor plugin, 3.30 or newer (tested up to 4.4.3)

## Installation

1. Install and activate the free Elementor plugin.
2. Copy the `openbuilder` folder to `wp-content/plugins/` and activate
   OpenBuilder.
3. Open **OpenBuilder** in the admin menu.

## Moving from the premium add-on

1. Activate OpenBuilder next to the premium add-on. In this mode OpenBuilder
   steps aside and only shows its own screens.
2. Open **OpenBuilder > Migration check** and run the scan. It lists the premium
   widgets and features your pages use and which of them OpenBuilder renders.
   Nothing is changed.
3. Deactivate the premium add-on. Your templates, popups, forms and conditions
   are used as they are.
4. Email marketing form actions read their API keys from **Elementor >
   Settings > Integrations**. Keys saved there earlier keep working.

You can switch back at any time, because nothing is converted.

## Languages

- English (source) and Turkish (complete, 3,991 strings).
- German, Spanish and French: OpenBuilder's own texts (3,623 strings) are
  machine-assisted translations that no native speaker has reviewed yet. Labels
  shared with Elementor come from Elementor's language pack.
- In every other language, labels that OpenBuilder shares with Elementor are
  taken from Elementor's own language pack. OpenBuilder's own texts stay in
  English there for now.
- To add a language, translate `languages/openbuilder.pot`. See
  [Translations](docs/developers.md#translations).

## Documentation

- [Developer guide](docs/developers.md) ([Türkçe](docs/developers.tr.md)):
  hooks, premium hook compatibility, module switches, WP-CLI, email marketing
  services and translations
- [Template library](docs/template-library.md)
- [Upgrade promotions that are removed](docs/promotions.md)
- [Changelog](CHANGELOG.md)
- [Third-party material](THIRD-PARTY.md)

## Known gaps

- The conditions dialog of a template opens from the template's settings in
  the editor. It is not in the Publish menu and is not offered after the first
  publish.
- No Notes and no global widget editing flow.
- The premium add-on's own REST paths for form submissions are not mirrored.
  OpenBuilder's routes are under `openbuilder/v1/submissions`.
- The email marketing actions are covered by tests with simulated service
  answers. They have not been run against live accounts yet.
- Scripts and styles ship minified (`*.min.js`, `*.min.css`). With `SCRIPT_DEBUG`
  on, the readable sources load instead. `npm run build` rebuilds the minified
  files.
- WordPress 6.8 was tested with Elementor 4.1 to 4.4.3. PHP 7.4 was only checked
  with a static scan, not run.
  The minimum Elementor 3.30 is the lowest version on which the front end, the
  admin and the editor were checked clean with every widget (2026-12-14). Below
  it OpenBuilder shows a notice and stays switched off.
- The MX Icons library is switched off and left out of the release ZIP until its
  licence is settled. Admin screens use Lucide icons. See `THIRD-PARTY.md`.
- Icon sets: Lucide (on by default), Tabler and Phosphor (off by default) are
  built into the icon picker, each with its own switch on the Modules screen. A
  page gets only the inline SVG of the icons it uses. Licences: `THIRD-PARTY.md`.

## Development

    # Integration tests against a test site with Elementor and OpenBuilder active
    OB_WP_LOAD=/path/to/wp-load.php phpunit

    # Coding standards (needs WordPress Coding Standards)
    composer install && composer lint

    # Translation template and language files
    wp i18n make-pot . languages/openbuilder.pot --exclude=vendor,tests,node_modules,assets/mx-icons,tools
    wp i18n make-mo languages && wp i18n make-php languages && wp i18n make-json languages

    # Rebuild the minified scripts and styles (esbuild; run npm install once)
    npm run build

    # Rebuild the admin icon sprite (tools/admin-icons.txt) and the icon sets
    # from the pinned lucide-static, @tabler/icons and @phosphor-icons/core packages
    node tools/build-admin-icons.mjs
    npm run build:icon-sets

The parity check renders the same pages with the premium add-on and with
OpenBuilder against one database and compares the HTML. See `tests/parity/`.

`.distignore` lists what stays out of a release zip (development dependencies,
tests and build tools).

## Licence

GPL-3.0-or-later. See `LICENSE`.
