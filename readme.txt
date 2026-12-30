=== OpenBuilder – Theme Builder, Forms & Popups for Elementor ===
Contributors: mehmetaksoyq
Donate link: https://buymeacoffee.com/mehmetaksoy
Tags: page builder, theme builder, elementor, form builder, popup
Requires at least: 6.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.4
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Free theme builder, forms, popups, loop templates, dynamic tags and 100+ widgets for the free Elementor plugin. No licence key, no limits.

== Description ==

OpenBuilder adds professional site-building features to the free Elementor plugin. Everything is free, with no licence key, no account and no limit on the number of sites.

= Theme Builder =

Design your header, footer, single post, page, archive, search results, 404, product and product archive templates visually. Each template has display conditions: the whole site, chosen post types, categories, tags, authors, single pages or WooCommerce pages. You can edit conditions on the Theme Builder screen or inside the editor.

= Form builder =

* A form widget with every common field type, multi-step forms and spam protection with reCAPTCHA or a honeypot.
* Actions after submit: email, a second email, redirect, webhook, Slack, Discord, activity log, popup and saving the submission.
* Email marketing: Mailchimp, ActiveCampaign, GetResponse, ConvertKit, MailerLite, Drip and MailPoet.
* A submissions screen with filters, bulk actions and CSV export.

= Popup builder =

Build popups in the editor and show them on page load, scroll, click, exit intent or inactivity, with timing rules and display conditions.

= Loop builder =

Loop templates, Loop Grid, Loop Carousel, taxonomy filter and search for posts, products and custom post types.

= Widgets =

More than 100 widgets, including Posts, Portfolio, Slides, Nav Menu, Price Table, Countdown, Flip Box, Animated Headline, Gallery, Media Carousel, Table of Contents, share buttons, and WooCommerce widgets for products, cart, checkout and mini cart.

= Dynamic content =

Dynamic tags for post, archive, site, author, user and WooCommerce data, ACF and SCF fields, with fallback, truncate, find-and-replace and format options.

= Effects and site tools =

* Motion effects, sticky elements, scroll snap, page transitions and element display conditions.
* Custom CSS, custom attributes, custom fonts, Adobe Fonts and custom icon sets.
* Built-in Lucide, Tabler and Phosphor icon sets. A page loads only the inline SVG of the icons it uses.
* A role manager for content-only editing, module switches to turn off what you do not use, kit export and import of theme templates, and WP-CLI commands.

= Works with what you already built =

Templates, widgets and settings are stored in the format Elementor uses, so sites that already have such templates keep rendering them after OpenBuilder is activated. Nothing is converted. When another add-on that provides the same features is active, OpenBuilder keeps its own versions switched off and only shows its own screens. A migration check lists which features your pages use and which of them OpenBuilder renders, without changing anything.

= Languages =

OpenBuilder is translation ready. Translations come from translate.wordpress.org and WordPress installs them as language packs. Labels that OpenBuilder shares with Elementor come from Elementor's own language packs, so parts of the editor are translated even where OpenBuilder has no language pack yet.

OpenBuilder is an independent project. It is not affiliated with or endorsed by Elementor Ltd. Elementor is a trademark of its owner.

== Installation ==

1. Install and activate the free Elementor plugin (3.30 or newer).
2. In Plugins > Add New, search for OpenBuilder, install it and activate it. Or upload the `openbuilder` folder to `/wp-content/plugins/` and activate it.
3. Open OpenBuilder in the admin menu.

== Frequently Asked Questions ==

= Is OpenBuilder free? =

Yes. It is GPL software with no paid version, no licence key and no limit on the number of sites.

= Do I need any other add-on? =

No. OpenBuilder needs only the free Elementor plugin.

= Does it work with WooCommerce? =

Yes. It adds product and product archive templates and widgets for products, cart, checkout and the mini cart.

= Can I turn off features I do not use? =

Yes. Every feature group is a module with its own switch on the Modules screen.

= Which Elementor version is required? =

Elementor 3.30.0 or newer, tested up to 4.4.3. With an older Elementor, OpenBuilder shows a notice and stays switched off; templates and settings are kept.

= What does uninstall remove? =

Uninstall removes OpenBuilder's module switches, migration report, pending cache flag and cached user count on each site, including every site of a multisite network. Templates, display conditions and builder data are kept. The form submissions tables (`e_submissions*`, with the site's table prefix) and uploaded custom icon sets are also kept on purpose, because other add-ons can use the same data.

== External services ==

OpenBuilder itself does not phone home, collect statistics or show ads. Some widgets and form actions connect to a third-party service, but only after a site administrator adds that widget or sets up that action. Each service is listed below with what is sent and when.

= Google reCAPTCHA and reCAPTCHA Enterprise =

Used by the reCAPTCHA form field to block spam. When a page with that field loads, the visitor's browser loads `https://www.google.com/recaptcha/api.js`. When the form is sent, the site sends the reCAPTCHA token, and for Enterprise the site key and project ID, to Google to check it. Terms: https://policies.google.com/terms. Privacy: https://policies.google.com/privacy.

= Email marketing services =

Used by the form actions an administrator turns on. When a visitor submits such a form, the site sends the mapped form fields, usually email address and name, to the chosen service with the administrator's API key. When the administrator configures the action in the editor, the site loads the account's lists, tags and fields.

* Mailchimp (`*.api.mailchimp.com`). Terms: https://mailchimp.com/legal/terms/. Privacy: https://mailchimp.com/legal/privacy/.
* ActiveCampaign (the account's own API address). Terms: https://www.activecampaign.com/legal/terms-of-service. Privacy: https://www.activecampaign.com/legal/privacy-policy.
* GetResponse (`api.getresponse.com`). Terms: https://www.getresponse.com/legal. Privacy: https://www.getresponse.com/legal/privacy.
* Kit, formerly ConvertKit (`api.convertkit.com`). Terms: https://kit.com/terms. Privacy: https://kit.com/privacy.
* MailerLite (`connect.mailerlite.com`, `api.mailerlite.com`). Terms: https://www.mailerlite.com/legal/terms-of-service. Privacy: https://www.mailerlite.com/legal/privacy-policy.
* Drip (`api.getdrip.com`). Terms: https://www.drip.com/terms. Privacy: https://www.drip.com/privacy.

MailPoet runs inside WordPress and sends nothing out.

= Slack, Discord and webhooks =

Used by the Slack, Discord and Webhook form actions. When a visitor submits the form, the site sends the submitted fields to the address the administrator entered. Slack: https://slack.com/terms-of-service and https://slack.com/trust/privacy/privacy-policy. Discord: https://discord.com/terms and https://discord.com/privacy. A webhook goes to the administrator's own address.

= Stripe =

Used by the Stripe Button widget. When a visitor clicks the button, the site sends the product name, price, currency, quantity and return addresses to `api.stripe.com` to create a checkout session, and the visitor goes to Stripe's checkout page. Terms: https://stripe.com/legal/ssa. Privacy: https://stripe.com/privacy.

= PayPal =

Used by the PayPal Button widget. When a visitor clicks the button, the browser goes to `www.paypal.com` with the item name, price and the merchant's PayPal account. Terms: https://www.paypal.com/legalhub/home. Privacy: https://www.paypal.com/myaccount/privacy/privacyhub.

= Facebook =

Used by the Facebook Button, Comments, Embed and Page widgets. On pages with such a widget, the visitor's browser loads the Facebook SDK from `connect.facebook.net`. Terms: https://www.facebook.com/terms.php. Privacy: https://www.facebook.com/privacy/policy/.

= Google Fonts =

OpenBuilder's own screens and widgets load no Google Fonts. When an administrator picks a Google font for an element, Elementor loads it: from `fonts.googleapis.com` and `fonts.gstatic.com`, or from the site itself when Elementor's setting for local Google Fonts is on. The visitor's browser then sends its IP address and user agent to Google. For loop templates in the editor OpenBuilder asks Elementor to load the fonts of the template, so Elementor's settings apply there too: turn Google Fonts off under Elementor > Settings and none is loaded. Terms: https://developers.google.com/fonts/terms. Privacy: https://policies.google.com/privacy.

= Adobe Fonts and Font Awesome Pro kits =

Used only when an administrator enters a kit. With an Adobe Fonts kit, pages load the kit's stylesheet from `use.typekit.net`, and the settings screen reads the kit's fonts from `typekit.com` with the administrator's token. With a Font Awesome Pro kit, pages load the kit script from `kit.fontawesome.com`. Adobe: https://www.adobe.com/legal/terms.html and https://www.adobe.com/privacy.html. Font Awesome: https://fontawesome.com/tos and https://fontawesome.com/privacy.

= Videos, maps and share links =

Video widgets play YouTube or Vimeo videos from those services when a visitor starts them. Share buttons and "add to calendar" links send nothing until a visitor clicks them; then the browser opens the chosen network or calendar service.

== Screenshots ==

1. Dashboard: status, theme templates, widget coverage and every feature with its switch.
2. Theme Builder: headers, footers, singles, archives and more, each with its display conditions.
3. Display conditions: choose where a template or popup appears.
4. Form submissions: every entry from your forms, with date filters and search.
5. Modules: switch off any feature group you do not use.
6. The editor with OpenBuilder's widgets in the panel.

== Changelog ==

= 1.2.4 =
* Files sent with a form are stored under a random name in a protected folder and opened through a download address. Links to earlier files keep working.
* Form values, filter terms and widget texts are cleaned in more places.
* Files of a form submission that is refused are deleted.
* Passwords typed into a form are shown as ******** in emails, chat messages and stored submissions. Webhooks still get the real value.
* The "Powered by" credit in form emails is off unless you select it.
* The menu cart no longer changes a site option when a page is shown, and the Add to Cart button no longer affects other text on the page.
* Loop templates follow Elementor's Google Fonts setting. The Video Playlist starts with a local placeholder image.

= 1.2.3 =
* Fixed: on Linux servers a site with WooCommerce stopped with "Class Group_Control_Posts not found", because the class file sat in a folder with other letter case.

= 1.2.2 =
* The package from GitHub is no longer replaced by updates from the WordPress.org directory, so its Custom Code module stays. The package from the directory is unchanged and gets its updates there.

= 1.2.1 =
* The package from the WordPress.org directory has no Custom Code module. Sites that used it with another package keep their snippets in the database and see a notice; use a code snippet plugin for code you still need.

= 1.2.0 =
* The "Premium Add-on Hooks" module, which runs custom code written for another add-on's hooks and class names, is now off on new installations. Sites that update keep it on. Switch it under OpenBuilder > Modules.
* Hook names of that add-on are used only while the module is on.
* Translations come from OpenBuilder and Elementor only; language files of other add-ons are no longer read.
* The condition label request names a term only for the taxonomy of the condition, and a user only when that user has published posts or you may list users.

= 1.1.0 =
* Dashboard: an OpenImage card with a Download link to the free companion image plugin (AVIF and WebP), shown until OpenImage is installed.
* New `openbuilder_feature_cards` filter: companion plugins can add their own card to the dashboard.
* The author's name on the Plugins screen and the dashboard card links to OpenBuilder's project page.

= 1.0.0 =
* First stable release: theme builder with display conditions, more than 100 widgets, forms, popups, loop templates, dynamic tags, custom fonts and icons, admin screens and migration check.
* Email marketing form actions (Mailchimp, ActiveCampaign, GetResponse, ConvertKit, MailerLite, Drip, MailPoet), filters, bulk actions and CSV export of form submissions, display conditions inside the editor.
* Kit export, import and revert of theme templates with display conditions.
* "Support the project" link on the Plugins screen and in the footer of OpenBuilder's screens.
* Translation ready. Turkish included. German, Spanish and French are machine-assisted translations.
