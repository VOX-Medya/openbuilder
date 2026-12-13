# Changelog

## 0.1.0 (in development)

- Plugin skeleton, environment detection (coexist, migration and clean modes).
- Theme Builder: header, footer, single, single post, single page, archive, search results, error 404 and section templates.
- Display conditions with the established priority rules and the shared conditions index.
- Theme widgets: post title, page title, archive title, site title, site logo, featured image, post excerpt, post content.
- 17 dynamic tags for post, archive, site, author and media data.
- Admin: dashboard, Theme Builder overview with a conditions editor, migration check, module switches.
- Pastel design system with 48 mx-icons icons.

Added after the first wave:

- Widget families that cover the premium add-on's classic widgets: site and theme, forms, popups, loop, WooCommerce, creative, extras, floating elements, effects and atomic (v4) elements.
- Forms with their fields, steps and the email, redirect, webhook, Slack, Discord, activity log, CF7DB, popup and Collect Submissions actions, plus a submissions screen.
- Popups with triggers and timing rules, loop templates with Loop Grid and Loop Carousel, element display conditions, motion effects, sticky, scroll snap and page transitions.
- Custom code, custom fonts and icons, custom CSS, custom attributes, role manager (content-only editing) and WP-CLI commands.
- ACF and SCF dynamic tags, 12 additional `ob-*` tags, advanced output options, extra loop sources and 13 additional display conditions.
- OpenBuilder tab in the template library, removal of upgrade promotions.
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
