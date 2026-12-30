# Changelog

## 1.2.4 (30 December 2026)

Security and privacy fixes, most of them from the WordPress.org plugin review.

- Passwords typed into a classic or atomic form are shown as `********` in emails, Slack and Discord messages, Contact Form DB, stored submissions and redirect addresses, and are not sent to mailing services. Webhooks and custom actions still get the real value (`Form_Record::get( 'fields' )`); `Form_Record::get_readable_fields()` is the masked list. Submissions stored before this version are not changed.
- Files sent with a form are stored under a random name in a folder the web server refuses to serve, and are opened through a download address (`openbuilder_form_file`). Links to files sent before keep working. New filter `openbuilder/forms/upload_download_allowed`. A form whose upload folder is not writable now shows an error instead of sending without the file.
- Form values, filter terms and other request data are sanitized where they are read. Form actions and their hooks get the clean values, `raw_value` and `sent_data` included.
- Text settings of the carousels, price table, gallery, headline, hotspot, video playlist, share buttons, author box and form labels go through `wp_kses_post()`.
- The Add to Cart widget no longer filters `esc_html` for the whole page while it prints its button.
- The "Powered by" credit is no longer part of the default email metadata. Forms that have it selected keep it.
- The menu cart no longer writes the `elementor_use_mini_cart_template` option when a page is shown. Without the option only the menu cart widget uses OpenBuilder's cart template; with `yes` or `no` a site works as before.
- Inline CSS and scripts go through the WordPress style and script functions. Loop templates leave Google Fonts to Elementor, so its Google Fonts switch and local copies apply.
- New Video Playlist items start with Elementor's placeholder image instead of a picture from `img.youtube.com`.
- Form textarea defaults and the labels of checkbox and radio choices are escaped.
- An address in a text, hidden or atomic URL field keeps its percent codes (`a%20b`).
- "[all-fields]" or "[field id=…]" typed by a visitor stays text in the form email.
- Files of a form submission that is refused are deleted, also when a later file is the reason. A submission with several files shows one link per file.
- Editor and AJAX requests have the `openbuilder_` prefix, the key checks of the mailing services included (`openbuilder_pro_mailchimp_api_key_validate`). The premium names `pro_forms_panel_action_data` and `pro_popup_save_display_settings` are registered only while the "Premium Add-on Hooks" module is on.
- The extra download without the icon sets is `openbuilder-1.2.4-without-iconpack.zip`.

## 1.2.3 (25 December 2026)

- Fixed: on servers with a case-sensitive file system (Linux) a site with WooCommerce stopped with "Class OpenBuilder\Widgets\Woo\Controls\Group_Control_Posts not found". The class file sat in `controls/` while its namespace said `Controls`; it is now `src/Widgets/Woo/Group_Control_Posts.php`. A new test compares every class file path with its name, letter case included.
- New extra download `openbuilder-1.2.3-without-iconpack.zip`: the GitHub package without the Lucide, Tabler and Phosphor sets, for hosts with a file count limit. The switches of missing sets are not shown under Modules.

## 1.2.2 (24 December 2026)

- The GitHub package has an `Update URI` header, so WordPress does not offer the WordPress.org package as an update for it and the Custom Code module cannot disappear that way. New GitHub versions are installed by uploading the ZIP, as before. The WordPress.org package is built without the header.

## 1.2.1 (24 December 2026)

- The WordPress.org zip has no Custom Code module, because the directory takes no new plugins that let users insert scripts. The GitHub zip keeps it. A site that moves from the GitHub zip to the WordPress.org one keeps its snippets in the database, but they no longer run; administrators see a notice about it.
- New add-on OpenBuilder Code 1.0.0 (`openbuilder-code-1.0.0.zip` on the release page): adds the Custom Code module to the WordPress.org package. It does nothing with the GitHub package.

## 1.2.0 (24 December 2026)

- The "Premium Add-on Hooks" module (`pro-hooks`) is off on new installations. Sites where OpenBuilder ran before keep it on, unless it was switched off there. Switch it under OpenBuilder > Modules or with `wp openbuilder modules enable pro-hooks`.
- Every `elementor_pro/*` and `elementor-pro/*` hook now goes through that module. Some of them, such as `elementor_pro/utils/get_public_post_types` and `elementor_pro/search_form/before_input`, fired without it before.
- Translations are borrowed from Elementor only. OpenBuilder no longer reads the `elementor-pro` text domain or a language file that Elementor Pro left on the site, and the `openbuilder/i18n/pack_directory` filter is gone. A migrated site that is not in English may show OpenBuilder's or Elementor's wording for some labels.
- New hooks `openbuilder/off_canvas/id` and `openbuilder/loop/document/query_settings`; OpenBuilder's own loop code uses them instead of the premium names.
- 24 front-end labels (countdown units, table of contents, share, payment, video and floating bar labels) are now part of the translation template, with Turkish, German, Spanish and French texts.
- Files sent with the Upload field are stored through WordPress's own `wp_handle_upload()`.
- REST `conditions/label` names a term only for the taxonomy of the condition, and a user only when that user has published posts or the current user may list users.
- WordPress loads the plugin's translations itself (6.8 and newer), so the `load_plugin_textdomain()` call is gone. The WordPress.org zip has no translation files; they come from translate.wordpress.org. The GitHub zip keeps them.

## 1.1.0 (22 December 2026)

- Dashboard: an OpenImage card with a Download button that opens the free companion image plugin's repository (https://github.com/VOX-Medya/openimage). It shows only to users who can install plugins and only until OpenImage is active; OpenImage then adds its own card.
- New `openbuilder_feature_cards` filter. Companion plugins add their own card to the dashboard (keys: id, title, description, icon, tone, active, url or download, planned); unknown keys and invalid values are dropped.
- Admin icons: `image` and `download` added to the Lucide sprite.
- The author's name ("Mehmet Aksoy") on the Plugins screen and the dashboard card, and the plugin header's Author URI, link to OpenBuilder's project page: https://mehmetaksoy.dev/open-source/#openbuilder.

## 1.0.0 (15 December 2026)

First stable release. It contains everything developed during the 0.9 beta:

- Code Highlight loads Prism 1.30.0 from the plugin itself instead of a CDN, so no request leaves the site.
- The OpenBuilder dashboard shows a "Support the developer" card that each user can hide with "Don't show again". The plugin header names Mehmet Aksoy as the author and links mehmetaksoy.dev.
- Theme Builder: "Add new template" opens a two-step dialog. First pick what to create from every type Elementor offers (site parts, loop items, popups, floating elements, pages and blocks), then name it; the editor opens next. Loop items and the WooCommerce product templates now have their own tabs, every tab has an icon, and the selected tab stays readable under the mouse and keyboard focus.
- Theme Builder: every template has a trash button. A notice offers Undo, a Trash tab lists trashed templates with Restore and Delete permanently (which asks first), and a restored template keeps its old status instead of coming back as a draft.
- Form submissions: on one entry, Back (with a left arrow) and the trash button sit side by side, the action log shows each action with a status icon and colour, and field labels keep their own spelling instead of being uppercased (which turned Turkish i into İ).
- Popups list: an empty tab shows the OpenBuilder empty state with an Add popup button again (Elementor's per-tab labels had replaced it with a bare line), the status pills and WPML's language links count only popups instead of every template, and WPML's language links look like the other pills.
- Theme Builder on multilingual sites (WPML, Polylang): the list follows the admin language chosen in the admin bar, a language bar switches it (or shows all languages) and keeps the selected type tab, and each template shows its language plus links to its other language versions; missing versions are greyed out.
- Theme Builder language badges show each language's flag; an existing version has a pencil and opens it, a missing one has a plus that copies the template into that language as a linked draft and opens it in Elementor (display conditions stay on the original, as WPML and Polylang expect).
- Plugins screen: the author link under OpenBuilder opens in a new tab, like the support link. Dashboard: the support card sits at the top.
- "Support the project" and "Support the developer" links open Buy Me a Coffee (buymeacoffee.com/mehmetaksoy). The author's name links to mehmetaksoy.dev, now also on the dashboard card; `OPENBUILDER_AUTHOR_URL` or the `openbuilder/author_url` filter changes that address in one place.

- Plugin skeleton, environment detection (coexist, migration and clean modes).
- Theme Builder: header, footer, single, single post, single page, archive, search results, error 404 and section templates.
- Display conditions with the established priority rules and the shared conditions index.
- Theme widgets: post title, page title, archive title, site title, site logo, featured image, post excerpt, post content.
- 17 dynamic tags for post, archive, site, author and media data.
- Admin: dashboard, Theme Builder overview with a conditions editor, migration check, module switches.
- Pastel design system. Admin icons are a Lucide sprite (`tools/admin-icons.txt`).

Added after the first wave:

- Widget families that cover the premium add-on's classic widgets: site and theme, forms, popups, loop, WooCommerce, creative, extras, floating elements, effects and atomic (v4) elements.
- Forms with their fields, steps and the email, redirect, webhook, Slack, Discord, activity log, CF7DB, popup and Collect Submissions actions, plus a submissions screen.
- Popups with triggers and timing rules, loop templates with Loop Grid and Loop Carousel, element display conditions, motion effects, sticky, scroll snap and page transitions.
- Custom code, custom fonts and icons, custom CSS, custom attributes, role manager (content-only editing) and WP-CLI commands.
- ACF and SCF dynamic tags, 12 additional `ob-*` tags, advanced output options, extra loop sources and 13 additional display conditions.
- OpenBuilder tab in the template library, removal of upgrade promotions.
- "Support the project" link on the Plugins screen and in the footer of OpenBuilder's screens; `OPENBUILDER_DONATE_URL` or the `openbuilder/donate_url` filter changes or hides it.
- Minimum Elementor raised from 3.20.0 to 3.30.0 (tested up to 4.4.3): the lowest version on which the front end, admin and editor were checked clean with every widget. On 3.24–3.28 the logged-in front end lost Elementor's frontend modules; on 3.20–3.23, 13–19 widgets were not registered. Below the minimum OpenBuilder shows a notice and stays off.
- Forms show Elementor's translated default for the server-error and invalid-form outcomes, as the premium add-on does, even when the form has its own text for them: that text was never shown before, and on a translated page it can be in the wrong language.
- Editor: the header, footer and other templates on the page show an edit handle on hover, as with the premium add-on; a click opens that template.
- Display conditions: the Dynamic Tags rule lists the dynamic data and the site's custom fields (post meta keys and ACF or Secure Custom Fields field names) in groups, as with the premium add-on, instead of a free text key.
- Display conditions: the conditions dialog follows the editor's look and light or dark theme, with labelled controls, rule and group cards, AND/OR separators and icon buttons.
- Editor: links in the preview no longer leave the page when page transitions, a Lottie click link or a floating bar ticker is on the page.
- Page transitions: the overlay is white by default, as with the premium add-on, so a kit whose background type was saved empty no longer shows a transparent overlay.
- Notes: in the editor the Notes switch is an entry in the top-left main menu, as with the premium add-on, instead of a floating button over the preview.
- Editor: the display conditions button, form, loop, query and global widget helpers and content-only editing also start when Elementor announced the editor before their script ran (a template opened from the page, a fast server); before, the Edit button of Display Conditions did nothing there.
- Icon picker: the library list scrolls on its own, so with many icon libraries the icon grid is no longer cut off halfway.
- Editor fixes found on real-site copies: no fatal on Elementor 4.1-4.3 with atomic elements on (Mailchimp and date/time pickers need classes those versions lack), no stuck loading screen when the preview shows a form from another template (a theme footer), and the Atomic Form panel category is added on Elementor 4.0.0 without Pro.
- Built-in icon sets in the icon picker: Lucide 1.91.0 (ISC, on by default), Tabler 3.58.0 (MIT) and Phosphor 2.1.1 (MIT) (off by default), each with a Modules switch. Pages get only the inline SVG of the icons they use; a switched-off set leaves the picker and icons already placed keep rendering.
- Elementor Kit export, import and revert of theme templates (header, footer, single, archive, popup, loop item and the rest) with their display conditions, without the premium add-on. Conditions that point at one page, term or author follow it by slug; occupied locations are kept unless the import is told to override.

Fixed after the cross-review of 13 December 2026:

- Editor autocomplete: a template picker can no longer ask for trashed posts, posts the user may not read are left out, and users without the right to list users only get authors of published posts.
- Custom code snippets are no longer readable through the REST API by visitors.
- Stripe button: 19.99 is sent as 1999 cents, not 1998.
- User Field (Plus) tag: a signed-in visitor sees their own email address.
- Site Option (Plus) tag: the Custom option explains the allowlist.
- Counter (Plus) tag: the user count is kept for ten minutes.
- The Form Submissions link is hidden when its screen is not available, for example while the premium add-on is active.
- Uninstall cleans every site of a multisite network and also removes the pending cache flag; a network-wide activation marks every site's cache for clearing.
- `.distignore` for release zips.

Added and fixed after the cross-review, second pass:

- Forms: the email marketing actions (Mailchimp, ActiveCampaign, GetResponse, ConvertKit, MailerLite, Drip, MailPoet) now send the submission to the service. API keys are read from Elementor > Settings > Integrations; lists and fields load in the editor. The atomic form has a Mailchimp action.
- Form submissions: filters by form and date, bulk actions (trash, restore, delete, mark read and unread), CSV export of the current filter with cells that start with a formula character made harmless, and REST routes under `openbuilder/v1/submissions`.
- Theme templates: display conditions are edited inside the editor (template settings > Display Conditions), and the preview item is searched by name instead of typed as an ID.
- Custom code: conditions are picked with the same rule picker instead of typed as text.
- Custom code written for the premium add-on keeps running: its form, theme condition and popup hooks are fired under their original names, and its base classes are answered (module "pro-hooks").
- Module switches now really switch: a switched-off module no longer registers its widgets. Effects and display conditions, and custom code, have their own modules.
- The editor experiments that saved content relies on (mega menu, loop collections, theme builder, atomic forms) are reported as active.
- Search widget: the number of results is capped (filter `openbuilder/search/max_results`).
- Custom fonts and icon sets: the catalogue is cached per request, and an icon set's files are removed with the set.
- The old submissions address of the premium add-on redirects to OpenBuilder's screen; leftover upgrade teasers in the editor are removed.
- Admin screens: lists use the full width as cards, and the add and edit screens of custom fonts, icons and code sit in the same frame as the other OpenBuilder screens. The empty "Display Conditions" page is gone.
- Translations: the plugin is translatable, scripts included. Turkish is complete (3,926 strings). In other languages, labels shared with Elementor come from Elementor's language pack.
- Documentation: README in English, Turkish, German, Spanish and French; a developer guide in English and Turkish.
- Tests: 176 integration tests (106 before).

Changed and fixed in the finishing pass:

- Admin screens: one slim page header, full-width layouts and neutral footer text. Fonts, icons, custom code, popups, submissions and migration share empty states.
- Custom code list: readable condition chips and "Entire Site" for snippets without conditions. The submissions toolbar has labelled filters and a CSV export button in the header.
- Popups list: readable conditions in the Instances column and a copy button beside the shortcode.
- Template settings: Escape closes the conditions dialog and returns focus to its opener. Apply & Preview saves the template and reloads the chosen preview.
- Kit export and import: theme templates are included from Elementor's free screens and WP-CLI by default, controlled by `openbuilder/kit/include_templates`. Explicit customization choices are respected, and legacy import screens are supported.
- Kit imports list location conflicts and honour the selected overrides. Revert deletes only templates created by that import that still carry its session marker, and restores only the conditions the import removed.
- Forms: optional number fields stay blank, decimal ranges and a minimum of zero are checked correctly.
- Atomic forms: required fields, types and every selected choice are validated on the server. Single-value fields reject lists, radio groups accept only one choice, and choices containing commas are checked correctly. reCAPTCHA tokens reach the submit handler, and Popup actions open or close the popup.
- Form emails: formatting shortcodes can wrap field tags, while visitor input is never run as a shortcode. Attachments remain available until all submission actions finish.
- Submissions: failed storage is reported instead of showing success, incomplete writes are rolled back, and missing table indexes are repaired.
- Mailing services: mapped zero values are sent. Mailchimp double opt-in still sends the signup when the member lookup fails. Drip errors include the rejection reason, and mailing request errors are shown in the editor.
- Permissions: Purchase Summary order previews require order management rights. Forms accept submissions only for posts and referenced templates the visitor may access.
- Theme Builder and dashboard lists hide draft and private templates from users who cannot edit them. Template and sidebar widgets render published, unlocked templates only. Dashboard actions require the destination screen's capability.
- Elementor compatibility: widgets whose required classes or controls are missing are skipped instead of failing. Tested down to Elementor 3.20, where 52 of 71 widgets load; all 71 load from 3.25.
- WooCommerce: product exclusions use the terms saved by the picker, and loop add-to-cart buttons use the selected quantity.
- Network deactivation clears the cache on every site. Head snippets that need jQuery receive it before they run.
- Navigation menu anchor items become active as their sections scroll into view.
- Translations: hard-coded English in the call to action, gallery and checkout controls and in carousel and payment messages is translatable. The Turkish translation covers all 3,991 strings, with a context for the date filter's From and To. German, Spanish and French translations of OpenBuilder's own texts (3,623 strings) are machine-assisted and not yet reviewed by native speakers.
- Kit import: template IDs in a kit manifest must be plain IDs, a malformed manifest is ignored, and command-line imports work on Elementor versions without the newer kit module. Condition labels in the admin lists show a post's title only to users who may read it.
- Tests: 292 integration tests (176 before).
- Coding standards: PHP formatting, docblocks and documented security decisions across source files, views and templates; the ruleset allows Elementor-style hook names.
- Scripts and styles ship minified (`*.min.js`, `*.min.css`, built with esbuild by `npm run build`). `SCRIPT_DEBUG` loads the readable sources.
