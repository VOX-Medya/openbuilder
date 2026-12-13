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
