# OpenBuilder

A free, GPL add-on for the free Elementor plugin. A site built with the premium
add-on keeps working after that add-on is switched off: OpenBuilder reads the
same widget names, setting keys, template types, conditions index, popup
settings, form fields and dynamic tag names, and nothing is converted.

OpenBuilder is an independent project and is not affiliated with Elementor Ltd.

## Status (0.1.0, in development, not released)

Checked on WordPress 7.2, PHP 8.3 and Elementor 4.4.3. The numbers below come
from the cross-review of 13 December 2026, which compared live dumps of a site
running the premium add-on with a site running OpenBuilder.

### Covered

- Environment modes: `coexist` (the premium add-on is active, so OpenBuilder
  steps aside and only shows its own screens), `migration` (saved premium data
  found) and `clean`.
- Widgets: the 113 classic premium widget names, WooCommerce widgets included,
  with the same control keys.
- Theme Builder: header, footer, single, archive, search results, 404, section,
  product, product archive and loop item templates, display conditions with the
  shared conditions index, and theme locations.
- Popups: document type, triggers and timing rules.
- Forms: form widget, field types and steps. Actions: email, email 2, redirect,
  webhook, Slack, Discord, activity log, CF7DB, popup and Collect Submissions.
  A submissions screen in the admin.
- Dynamic tags: the 59 premium tag names, ACF and SCF tags, 12 additional
  `ob-*` tags and advanced output options (fallback, truncate, find and
  replace, format).
- Loop: loop templates, Loop Grid, Loop Carousel, taxonomy filter and search.
- Element display conditions (with 13 additional conditions), motion effects,
  sticky, scroll snap and page transitions.
- Custom CSS, custom attributes, custom code, custom fonts and icons, role
  manager (content-only editing), WP-CLI commands, module switches and a
  migration scan.

### Known gaps

- The email marketing form actions (Mailchimp, ActiveCampaign, GetResponse,
  ConvertKit, MailerLite, Drip, MailPoet) keep their settings but do not
  contact the service yet. A form that only uses one of them reports success
  without delivering the entry.
- The premium add-on's hook names (`elementor_pro/forms/*` and others), its
  `elementorProFrontend` JavaScript object and its class names are not
  provided, so add-ons and custom snippets written against them do not run.
- No translation files yet.
- No publish-conditions dialog inside the editor, no kit import and export of
  templates, no Notes and no global widget editing flow.
- The bundled MX Icons set (53 MB) needs its licence confirmed before a public
  release. See `THIRD-PARTY.md`.

## Development

    # Integration tests against a test site with Elementor and OpenBuilder active
    OB_WP_LOAD=/path/to/wp-load.php phpunit

    # Coding standards (needs WordPress Coding Standards)
    composer install && composer lint

    # Rebuild the icon sprite from the mx-icons npm package
    node tools/build-icons.mjs <mx-icons components dir> tools/icons.txt assets/icons

The parity check renders the same pages with the premium add-on and with
OpenBuilder against one database and compares the HTML. See `tests/parity/`.

`.distignore` lists what stays out of a release zip (development dependencies,
tests and build tools).
