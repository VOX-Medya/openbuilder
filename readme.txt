=== OpenBuilder ===
Contributors: openbuilder
Donate link: https://mehmetaksoy.dev/
Tags: page builder, theme builder, header footer, templates, dynamic content
Requires at least: 6.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.9.0
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Free theme builder, forms, popups, dynamic tags and pro-level widgets for the free Elementor plugin.

== Description ==

OpenBuilder adds a theme builder (headers, footers, single, archive, search and 404 templates with display conditions), forms with a submissions screen, popups, loop templates, WooCommerce widgets, dynamic tags, element display conditions, custom code, custom fonts and icons to the free Elementor plugin.

Templates, widgets and settings are stored in the same format Elementor uses, so sites that already have them keep rendering them after OpenBuilder is activated. Nothing is converted, and you can switch back at any time.

When another add-on that provides the same features is active, OpenBuilder keeps its compatibility layer off and only shows its own screens.

OpenBuilder is an independent project. It is not affiliated with or endorsed by Elementor Ltd. Elementor is a trademark of its owner.

== Installation ==

1. Install and activate the free Elementor plugin.
2. Upload the `openbuilder` folder to `/wp-content/plugins/` and activate it.
3. Open OpenBuilder in the admin menu.

== Frequently Asked Questions ==

= What does uninstall remove? =

Uninstall removes OpenBuilder's module switches, migration report, pending cache flag and cached user count on each site, including every site of a multisite network. Templates, display conditions and builder data are kept. The form submissions tables (`e_submissions*`, with the site's table prefix) and uploaded custom icon sets are also kept on purpose because the premium add-on uses the same data.

= Which Elementor version is required? =

Elementor 3.30.0 or newer (`OPENBUILDER_MIN_ELEMENTOR`), tested up to 4.4.3. 3.30.0 is the lowest version on which the front end, the admin and the editor were checked clean with every widget. With an older Elementor, OpenBuilder shows a notice and stays switched off; templates and settings are kept.

== Changelog ==

= 0.9.0 =
* Beta, not released yet: theme builder with display conditions, widgets, forms, popups, loop templates, dynamic tags, custom code, custom fonts and icons, admin screens and migration check.
* Email marketing form actions (Mailchimp, ActiveCampaign, GetResponse, ConvertKit, MailerLite, Drip, MailPoet), filters, bulk actions and CSV export of form submissions, display conditions inside the editor.
* Kit export, import and revert of theme templates with display conditions, including legacy import screens and location conflict choices.
* Full-width admin screens with one slim header, shared empty states and readable condition chips.
* Translation ready. Turkish included. German, Spanish and French are machine-assisted translations that no native speaker has reviewed yet. Labels shared with Elementor come from Elementor's language pack.
