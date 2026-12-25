# OpenBuilder: the free, open-source Elementor Pro alternative

**English** · [Türkçe](docs/README.tr.md) · [Deutsch](docs/README.de.md) · [Español](docs/README.es.md) · [Français](docs/README.fr.md)

**OpenBuilder is a free WordPress plugin, licensed under the GPL, that adds the
professional features of a paid page builder licence to the free Elementor
plugin.** Those features are a theme builder, forms, popups, loop templates, dynamic
tags, WooCommerce widgets, motion effects, custom code, custom fonts and icons.
It reads the same widget names, settings and templates as Elementor Pro, so an
existing Elementor Pro site keeps its design when you switch: nothing is
converted, and no licence key or yearly renewal is needed.

> OpenBuilder is an independent project. It is not affiliated with, endorsed by or
> sponsored by Elementor Ltd. "Elementor" and "Elementor Pro" are trademarks of
> their owner and are named here only to describe compatibility.

---

## Why switch

| | **OpenBuilder** | Elementor Pro |
|---|---|---|
| Price | **Free, for any number of sites** | Paid yearly licence, from $60 per year for one site¹ |
| Licence | GPL-3.0-or-later, all code public | GPL, sold as a subscription |
| Licence key or account | **None** | Required for updates and the template library |
| Number of sites | **Unlimited** | Set by the plan (1, 3 or 25 sites, and more on agency plans)¹ |
| When you stop paying | Nothing to stop | Updates and support end |
| Pro widgets on the free Elementor plugin | 113 widgets, including the WooCommerce widgets | Included |
| Your existing Pro pages, templates, popups and forms | **Kept as they are, nothing converted** | n/a |
| Upgrade prompts in the editor and admin | **Removed** | n/a |
| Automated tests | 744 integration tests | Not public |

¹ elementor.com/pricing, checked on 15 December 2026. Prices and plans can change.

**In short:** if you pay for Elementor Pro only for the theme builder, forms,
popups and pro widgets, OpenBuilder gives you the same features for free and keeps
the pages you already built.

## What OpenBuilder adds to the free Elementor plugin

- **Theme Builder.** Header, footer, single post, single page, archive, search
  results, 404, section, product, product archive and loop item templates, with
  display conditions and theme locations. You can edit the conditions on the
  Theme Builder screen or inside the editor.
- **Form builder.** A form widget with every field type, multi-step forms and a
  submissions screen with filters, bulk actions and CSV export.
  - Actions after submit: email, a second email, redirect, webhook, Slack,
    Discord, activity log, popup, Collect Submissions and CF7DB.
  - Email marketing: Mailchimp, ActiveCampaign, GetResponse, ConvertKit,
    MailerLite, Drip and MailPoet.
- **Popup builder.** Triggers, timing rules and display conditions.
- **Loop builder.** Loop templates, Loop Grid, Loop Carousel, taxonomy filter
  and search.
- **113 pro widgets** under their usual names and with the same control keys.
  These include Posts, Portfolio, Slides, Nav Menu, Price Table, Countdown,
  Flip Box, Animated Headline, Gallery, Media Carousel, Table of Contents and the
  WooCommerce widgets.
- **Dynamic tags.** The 59 familiar tag names, ACF and SCF tags, 12 extra `ob-*`
  tags, and output options: fallback, truncate, find and replace, and format.
- **Effects.** Motion effects, sticky elements, scroll snap, page transitions
  and element display conditions, with 13 extra conditions.
- **Site tools.** Custom CSS, custom attributes, custom code, custom fonts,
  custom icon sets and Adobe Fonts. Also a role manager with content-only
  editing, module switches, a migration scan and WP-CLI commands.
- **Icons included.** Lucide, Tabler and Phosphor icon sets in the icon picker. A
  page loads only the inline SVG of the icons it uses.
  Hosting with a tight file (inode) limit? The `without-iconpack` download on the
  [releases page](https://github.com/VOX-Medya/openbuilder/releases) leaves the sets out: about 1,650 files instead of 14,000.
  Do not use it on a site whose pages already use these icons; they would stop showing.
- **Kits.** Export, import and revert theme templates together with their display
  conditions.
- **Custom Code is only in the GitHub release.** The WordPress.org package leaves
  it out, because the directory takes no new plugins that let users insert scripts.
  The free [OpenBuilder Code](https://github.com/VOX-Medya/openbuilder/releases) add-on brings it back there.
- **Custom code built for the premium add-on can keep running.** Switch on the
  "Premium Add-on Hooks" module (off on new installations) and its form, theme
  condition and popup hooks fire under their original names. See the
  [developer guide](docs/developers.md).

## Switch from Elementor Pro in four steps

1. **Install OpenBuilder on the site as it is, with Elementor Pro still
   active.** You do not need to switch anything off first. While both are
   active, OpenBuilder keeps its compatibility layer off: Elementor Pro renders
   your pages exactly as before, and OpenBuilder shows only its own screens.
2. **Run the migration check** in **OpenBuilder › Migration check**. It lists the
   pro widgets and features your pages use and which of them OpenBuilder renders.
   It changes nothing.
3. **Deactivate Elementor Pro.** OpenBuilder takes over from the same data:
   your templates, popups, forms, conditions and dynamic tags work as they are.
   Once you have checked the site, you can delete Elementor Pro.
4. **Keep your form integrations.** Email marketing actions read their API keys
   from **Elementor › Settings › Integrations**, so keys you saved there earlier
   keep working.

You can switch back at any time, because nothing was converted.

## Requirements

- WordPress 6.8 or newer and PHP 7.4 or newer.
- The free Elementor plugin, version 3.30 or newer (tested up to 4.4.3).

## Installation

1. Install and activate the free Elementor plugin.
2. Copy the `openbuilder` folder to `wp-content/plugins/` and activate
   OpenBuilder.
3. Open **OpenBuilder** in the admin menu.

## Status and testing

- **Version:** 1.2.3, stable (24 December 2026; first release 1.0.0 on 15 December 2026).
- **Checked on:** WordPress 7.2, PHP 8.3 and Elementor 4.4.3.
- **Automated tests:** 744 integration tests.
- **Parity check:** renders the same pages with Elementor Pro and with
  OpenBuilder from one database and compares the HTML.
- **Live sites:** in December 2026 the maintainer runs OpenBuilder on 100 live
  sites.

## Frequently asked questions

**Is OpenBuilder really free?**
Yes. It is GPL software with no paid tier, no licence key, no account and no
limit on the number of sites. If it saves you money, you can
[support the project](https://buymeacoffee.com/mehmetaksoy).

**Do I need Elementor Pro?**
No. OpenBuilder needs only the free Elementor plugin from WordPress.org.

**Will my Elementor Pro pages break when I switch?**
They are designed not to. OpenBuilder reads the same widget names, setting keys,
template types, display conditions, popup settings, form fields and dynamic tag
names, so it renders what is already saved. Run the migration check first: it
shows what your site uses, and which of it OpenBuilder covers, before you change
anything.

**Can I install OpenBuilder on a site where Elementor Pro is active?**
Yes, that is the intended way to switch. Install and activate OpenBuilder with
Elementor Pro still active; its dashboard then says it is running next to
Elementor Pro. While Elementor Pro is active, OpenBuilder changes nothing on
your pages. When you deactivate Elementor Pro, OpenBuilder renders the same
templates, popups, forms and conditions from the same database. We checked this
on a copy of a live five-language site: with both plugins active, 40 pages came
out the same as with Elementor Pro alone; after Elementor Pro was deactivated,
their visible text stayed the same (checked with version 1.0.0); and turning Elementor Pro back on restored
the original pages. After that you can delete Elementor Pro. It has no
uninstall routine (checked with version 4.4.3), so deleting it removes only its
files and your content stays in the database.

**Can I go back to Elementor Pro?**
Yes. Nothing is converted, so you can reactivate Elementor Pro at any time.

**Does it work with WooCommerce?**
Yes. Product and product archive templates, and product, cart, checkout and
mini-cart widgets, are included.

**Is OpenBuilder made by Elementor?**
No. It is an independent open-source project and is not affiliated with
Elementor Ltd.

**Which languages does it support?**
English and Turkish are complete. German, Spanish and French are included as
machine-assisted translations. Labels that OpenBuilder shares with Elementor
come from Elementor's own language packs, in every language.

## Languages

- **English** (source) and **Turkish**: complete, 4,174 strings.
- **German, Spanish and French:** OpenBuilder's own texts (3,806 strings) are
  machine-assisted translations that no native speaker has reviewed yet. Labels
  shared with Elementor come from Elementor's language packs.
- **Every other language:** labels that OpenBuilder shares with Elementor are
  taken from Elementor's language packs. OpenBuilder's own texts stay in English
  there for now.
- **Adding a language:** translate `languages/openbuilder.pot`. See
  [Translations](docs/developers.md#translations).

## Documentation

- [Developer guide](docs/developers.md) ([Türkçe](docs/developers.tr.md)):
  hooks, premium hook compatibility, module switches, WP-CLI, email marketing
  services and translations.
- [OpenBuilder vs Elementor Pro](docs/openbuilder-vs-elementor-pro.md): a detailed, sourced comparison
- [Template library](docs/template-library.md)
- [Upgrade prompts that OpenBuilder removes](docs/promotions.md)
- [Changelog](CHANGELOG.md)
- [Third-party material](THIRD-PARTY.md)

## Known gaps

- **REST routes:** the premium add-on's own REST paths for form submissions are
  not mirrored. OpenBuilder's routes are under `openbuilder/v1/submissions`.
- **Email marketing services:** the actions are covered by tests with simulated
  service answers. They have not been run against live accounts yet.
- **Older versions:** WordPress 6.8 was tested with Elementor 4.1 to 4.4.3.
  PHP 7.4 was checked only with a static scan, not run.
- **Minimum Elementor:** 3.30 is the lowest version on which the front end, the
  admin and the editor were checked clean with every widget. With an older
  Elementor, OpenBuilder shows a notice and stays switched off.

## Development

    # Integration tests against a test site with Elementor and OpenBuilder active
    OB_WP_LOAD=/path/to/wp-load.php phpunit

    # Coding standards (needs WordPress Coding Standards)
    composer install && composer lint

    # Translation template and language files
    wp i18n make-pot . languages/openbuilder.pot --exclude=vendor,tests,node_modules,tools
    wp i18n make-mo languages && wp i18n make-php languages && wp i18n make-json languages

    # Rebuild the minified scripts and styles (esbuild; run npm install once)
    npm run build

    # Rebuild the admin icon sprite (tools/admin-icons.txt) and the icon sets
    # from the pinned lucide-static, @tabler/icons and @phosphor-icons/core packages
    node tools/build-admin-icons.mjs
    npm run build:icon-sets

- **Minified files:** scripts and styles ship minified (`*.min.js`, `*.min.css`)
  next to their readable sources. With `SCRIPT_DEBUG` on, the sources load
  instead.
- **Parity check:** see `tests/parity/`.
- **Release zip:** `.distignore` lists what stays out of it (development
  dependencies, tests and build tools).

## Support the project

OpenBuilder is built and maintained by [Mehmet Aksoy](https://mehmetaksoy.dev/).
If it replaced a paid licence for you, a
[donation](https://buymeacoffee.com/mehmetaksoy) keeps it going. Starring the repository also
helps other people find it.

## Licence

GPL-3.0-or-later. See `LICENSE`.

