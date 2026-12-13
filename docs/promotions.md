# Elementor Pro promotion inventory

Audited the installed **free Elementor 4.4.3** source, read-only, at
`../_site/wp-content/plugins/elementor`. No Elementor or Elementor Pro files are
changed. This is an inventory of local code paths, not an audit of live remote
campaign content. No remote content was requested for the inventory.

Search terms: `go_pro`, `go-pro`, `promotion`, `get_pro`, `upgrade`, `Upgrade Now`,
`Elementor Pro`, `pro-widgets`, `promotion_widgets`, `e-promotion`,
`elementor-panel-get-pro`, `Connect & Activate`; also Notes, display conditions,
sticky/motion effects, Editor One, admin notices and dashboard surfaces. Inspected
PHP producers, editor templates, and the distributed unminified JS consumers.
Paths below are relative to that Elementor directory unless marked OpenBuilder.

## Loading and boundaries

`src/Widgets/Promotions/family.php` uses module `widgets`, empty widget/style/script
registries, and `Module::register()` as its boot entry. Assets are enqueued through
editor, admin and standalone Elementor app hooks, never on the public frontend.
The JS handle is shared so WordPress prints it once even when hooks overlap.

Every PHP callback returns unchanged, and no assets are enqueued, when
`defined( 'ELEMENTOR_PRO_VERSION' )`. Registration itself also exits in that case.
This includes Pro installed with an expired or disconnected license: no license
state is impersonated. Existing OpenBuilder features outside this family are not
modified.

Editor assets require permission to edit the current post (or `edit_posts` when
there is no current document). Admin assets require `manage_options` or
`edit_posts`; admin menu and notice-hook changes require `manage_options`.
Asset URLs pass through `esc_url()` and WordPress's asset printer. There is no new
HTML output, unescaped interpolation, AJAX/REST endpoint, option update, dismissal,
installation or activation action. No nonce is needed for these read-only display
changes; existing Elementor capability and nonce checks remain in charge of its
actions. The script makes no requests and writes no storage.

## Removed promotions

| Surface and source | Handling |
| --- | --- |
| Widgets panel bottom banner, `includes/editor-templates/panel-elements.php` (`elementor-panel-get-pro-elements`, `pro-widgets`, “Upgrade Now”) | PHP `elementor/editor/panel/get_pro_details` sets `show_banner=false`; editor CSS backs it up. This filter actually supports visibility. |
| Panel sticky footer and editing-panel sticky ad, `panel-elements-sticky-promotion.php`, `panel.php`, `modules/promotions/sticky-panel-promotion.php` | Late `elementor/editor/localize_settings` clears `editingPanelStickyPromotion`. CSS hides the two specific sticky containers, including CDN-modified copy/URLs and the separately rendered PHP template. |
| Pro/Site/Single/WooCommerce/Atomic Form category headings, `includes/managers/elements.php`, `core/document-types/page-base.php`, `core/base/document.php` | `elementor/document/config` supplies `promotion=null` overrides for existing core category keys; the same cleanup runs on `initial_document`. Null is necessary because Elementor recursively merges additional config. Single headings and other document-specific headings have the scoped CSS/URL fallback. Categories and real widgets remain. |
| `pro_widgets`, `promotionWidgets`, `promotion_widgets`, `Pro_Widget_Promotion`, `pro-widgets`, canvas `e-promotion-go-pro`, `e-widget-pro-promotion`; `includes/api.php`, `modules/promotions/module.php`, `widgets/pro-widget-promotion.php`, `assets/js/editor.js` | Existing **OpenBuilder** `src/Widgets/Registry.php` already filters the cached `elementor_remote_info_api_data_<ELEMENTOR_VERSION>` feed for its widget names, prevents placeholders overwriting real widgets through `elementor/widgets/is_widget_enabled`, and records actual OpenBuilder widgets. The new late settings filter also removes family widget names from `promotionWidgets`. No blanket hiding of widgets or their wrappers. Elementor's `ensure_pro_widgets()` runs after the settings filter, so the existing feed filter is essential. Unsupported widget offers remain. The Element Manager's `promotion_widgets` reads that same feed. |
| Atomic Form, collection loop and atomic carousel cards, `modules/promotions/widgets/*-widget-promotion.php` | Remove those three `atomicWidgetPromotions` entries through editor settings. Specific React promotion wrappers are hidden by editor CSS. OpenBuilder's Forms/Atomic, Atomic/Loop and Atomic/Carousel families already provide the real elements. |
| Atomic Attributes and Display Conditions, `modules/promotions/module.php`, `controls/atomic-promotion-control.php` | Late `elementor/atomic-widgets/controls` recursively removes only `Atomic_Promotion_Control` objects of these two types from sections. Leaves genuine controls and all property schemas alone. Does not set `hasPro` or change experiments. |
| Custom CSS and Attributes teasers, `includes/managers/controls.php` (`section_custom_css_pro`, `custom_css_pro`, `section_custom_attributes_pro`, `custom_attributes_pro`) | Existing **OpenBuilder** `src/Features/CustomCss.php` and `CustomAttributes.php` replace these with working controls. New CSS targets only teaser control IDs, never `custom_css` or `_attributes`. Recognized sales boxes also have the URL fallback. |
| Page Transitions teaser, `includes/managers/controls.php`, kit settings | Existing **OpenBuilder** `Widgets/Effects/Page_Transitions.php` replaces the teaser. CSS hides only `page_transitions_teaser` if still rendered. |
| Display conditions promotion, `includes/managers/controls.php`, `modules/promotions/assets` distributed in `assets/js/editor.js` | Existing **OpenBuilder** `Widgets/Effects/Display_Conditions.php` removes `display_conditions_pro`. Editor CSS and the recognized `go-pro-display-conditions` URL fallback cover remaining promotion views without hiding the real condition controls. |
| Scrolling, mouse and sticky effect teasers, `includes/managers/controls.php` (`scrolling_effects_pro`, `mouse_effects_pro`, `sticky_pro`, divider) | Existing **OpenBuilder** `Widgets/Effects/Motion_Fx.php` removes these. CSS targets just those teaser IDs; JS recognizes the corresponding advanced-motion campaign URLs. Free entrance animations, transforms and actual effects stay available. |
| Free Heading, Button, Video, Basic Gallery, Image Carousel and Testimonial widget upsells; `includes/widgets/{heading,button,video,image-gallery,image-carousel,testimonial}.php`, `panel.php`, `modules/promotions/promotion-data.php` | URL allowlist hides the containing `.elementor-nerd-box` or React promotion card for those campaigns. Does not hide the widget, its controls, preview, AI controls or help link. |
| Dynamic-tags list sales teaser, `includes/editor-templates/panel.php`, `assets/js/editor.js` | CSS hides `.elementor-tags-list__teaser`; JS recognizes `go-pro-dynamic-tag`. The list and its dynamic-tag picker remain usable. |
| Custom-icon upload sales box, `assets/js/editor.js` (`icons-go-pro`, `elementor-icons-manager__promotion`) | CSS hides only that sales box. The icon library, free icon sets and actual OpenBuilder icon features remain. No paid Font Awesome assets are unlocked. |
| Global Widget promotion tab and context-menu upsell, `panel-elements.php`, `assets/js/editor.js` | Allowlisted `pro-global` and `go-pro-global-widget-context-menu` links hide their sales box or individual context-menu item. Does not hide the whole context menu or free template actions. |
| Structure/Navigator footer, `includes/editor-templates/navigator.php` | Hide only `elementor-navigator__footer__promotion`. Keep the structure tree, expand-all control and resize bar. The footer advertises all Pro widgets, not an additional navigation feature. |
| Editor upgrade notice, `core/editor/notice-bar.php` | CSS `#e-notice-bar:has(a[href*="go-pro-editor-notice-bar"])` and JS identify this particular campaign. Other notice-bar content is preserved. No dismissal option is written. |
| “Connect & Activate”, install and activate Pro panel promotions, `core/editor/promotion.php`, `modules/pro-setup-promotion/{module,setup-state}.php`, `packages/pro-setup-promotion` | `elementor/pro_setup_promotion/setup_state` returns `hidden`, covering initial config and later REST refresh. The late settings filter also removes `proSetupPromotion`. Known feature sales dialogs have a URL fallback. The free library/account connection is untouched. With Pro active the entire family does nothing, including license banners. |
| Editor One sidebar Upgrade plan, `modules/editor-one/components/sidebar-navigation-handler.php`, `assets/js/editor-one-sidebar-navigation.js` | Supported `elementor/editor-one/sidebar/config` sets `isMinimal=true`. In both expanded and collapsed layouts this suppresses the upgrade CTA and its divider while keeping navigation. It does not falsify `hasPro`. |
| WordPress Upgrade submenu, `modules/promotions/admin-menu-items/go-pro-promotion-item.php`, `modules/promotions/module.php`; bundled `vendor/elementor/wp-one-package/src/Admin/Components/Page.php` | `elementor_one/upgrade_available=false` prevents the bundled menu; late `admin_menu` removes only `go_elementor_pro` and `elementor-one-upgrade`. CSS covers these destinations if another menu registration adds them later. Functional feature submenus remain. |
| Admin/Editor One top-bar Upgrade, `modules/admin-top-bar/module.php`, `assets/js/{admin-top-bar,editor-one-top-bar}.js` | Admin CSS targets the upgrade crown link inside `e-admin-top-bar-root` and `[data-test="header-upgrade-button"]`; allowlisted URL fallback also covers editor header upgrades. Keeps free Connect, account menus and the rest of the bar. |
| Plugins list “Get Elementor Pro”, `core/admin/admin.php` | Late `plugin_action_links_elementor/elementor.php` removes only `go_pro`; Settings and other actions remain. |
| Dashboard overview Go Pro footer, `core/admin/admin.php` | `elementor/admin/dashboard_overview_widget/footer_actions` removes only `go-pro`. Keeps the overview widget, Recently Edited, create actions, help and news. Recognized Pro campaign links in news entries have a narrow JS row fallback. |
| Dashboard birthday and sale pointers, `modules/promotions/pointers/{birthday,promotional-pointer}.php` | At late `init`/`current_screen`, remove registered callbacks only for the exact known marketing classes from their presentation hooks. No pointer dismissal/user metadata is written. |
| Conversion/sales admin banner, `modules/promotions/conversion-banner.php` | Remove that exact class's screen/render callbacks. Admin CSS also hides `e-conversion-banner` if already registered. No other admin notices or Elementor's AJAX handlers are removed. |
| API admin sales notices, `core/admin/admin-notices.php` | JS hides a `.notice`/`.elementor-message` only when it contains an explicitly allowlisted builder campaign URL. It does not disable `admin_notices` or delete the remote notice feed. |
| Elementor Home sidebar, `modules/home/api.php`, `transformations/filter-sidebar-promotion-by-license.php`, `assets/js/e-home-screen.js` | `elementor/core/admin/homescreen` filters only variants whose `data.cta.url`/`data.link` identifies a Pro builder/home/dashboard campaign on `go.elementor.com`. Unknown offers and other services remain; Elementor's own transformations/layout still run. |
| Theme Builder, Popups, Submissions, Custom Code/Fonts/Icons feature promotion pages, `modules/promotions/admin-menu-items`, `theme-builder-promotion.php` | Existing **OpenBuilder** Theme Builder, Popups, Submissions and Custom Code integrations supply functional routes/menu replacements. Elementor's own **Submissions** menu item (`admin.php?page=e-form-submissions`) redirects to OpenBuilder > Form Submissions (`Submissions\Admin_Page::redirect_promotion_page`). New JS hides recognized feature-specific sales boxes on residual pages, without removing functional feature navigation. Standalone Elementor app gets the same script/style through `elementor/app/init`. |
| Header checklist promotion, `modules/checklist/steps/setup-header.php` | Recognized `go-pro-website-checklist-header` CTA is hidden by JS. Keeps the checklist and all free setup steps. OpenBuilder supplies the actual Theme Builder/header workflow. |
| Onboarding Pro upgrade link, `app/modules/onboarding/module.php` | JS recognizes `go-pro-onboarding-wizard-upgrade` in the standalone app. Keeps Continue with Free, the free account connection, theme setup and library access. |

| Role Manager notice “Managing a multi-user site?”, `core/admin/admin-notices.php` (`role_manager_promote`) | OpenBuilder supplies “Access to edit content only” on the same screen (`Widgets\Roles\Module`), so the campaign `plugin-promotion-role-manager` is on the JS allowlist and the notice is hidden. The role manager's inline “Upgrade” row is removed by `Roles\Module::remove_promotion`. |
| `common-base` control stack teasers (`display_conditions_pro`, `sticky_pro`, `scrolling_effects_pro`, `mouse_effects_pro`, `motion_effects_promotion_divider`) | Removed in `Promotions\Module::clean_common_base`, the same controls the feature modules already remove from `common` and `common-optimized`. |

`Filtered_Promotions_Manager::get_filtered_promotion_data()` preserves original
keys and reinstates missing/invalid URLs. Returning an empty array from its
copy/URL filters does **not** switch a promotion off. That is why the corresponding
rows use actual visibility hooks or small scoped CSS/JS instead.

## Intentionally preserved

| Surface | Reason |
| --- | --- |
| Notes menu/context-menu promotion, `modules/notes/module.php`, `assets/js/notes.js`, `core/editor/loader/editor-scripts-settings.php` (`promotions.notes`) | OpenBuilder has no collaborative Notes implementation. Its `go-pro-notes` and `go-pro-notes-context-menu` URLs are excluded from suppression. This follows the requirement to keep offers for features OpenBuilder does not replace. |
| Element Manager permissions promotion, `modules/element-manager/ajax.php` | Per-role element permissions are not supplied. No generic `.go-pro`, crown or “Elementor Pro” text selector is used. |
| AI, Angie, Ally accessibility, Image Optimizer, hosting, Site Planner, MCP connector/abilities, general integrations and free feature/V4 opt-in chips | Separate products/services or features OpenBuilder does not replace. Their controls, notices, campaigns and settings remain. In particular `v4Promotions` and general `e-promotion` wrappers are not blanket-cleared. |
| Template library Connect/authorize actions; `core/common/modules/connect`, editor top bar, onboarding | Required for free template library features; no generic “Connect”/“Connect & Activate” text matching or connect-module removal. |
| Paid template/kit subscriptions, Envato promotion, cloud-template quotas and storage upgrade messages; `includes/editor-templates/templates.php`, `app/modules/kit-library`, `assets/js/{editor,app}.js` | OpenBuilder supplies local builder features, not paid catalog assets or Elementor's hosted storage. Subscription-plan promotion URLs and `go-pro-cloud-templates-*` remain. |
| Unsupported locked widget offers | Only names OpenBuilder supplies are removed from promotion lists; no global `.elementor-element--promotion`/`.e-widget-pro-promotion` rule. |
| Elementor plugin update/security notices, compatibility warnings, migrations, rollback and update/install tools | `upgrade` often means a software update. `Api::get_upgrade_notice()` / `notice_api_upgrade_plugin()` is an update notification, not a Pro sale; it remains. No update-related API fields or hooks are removed. |
| Unknown remote campaigns | Preserve by default unless a stable, known Pro-sales container identifies the surface. No network requests, broad output buffering or translated text matching. A new unrelated remote product should not disappear merely because Elementor calls it a promotion. |

## Verification

Required command:

```sh
OB_WP_LOAD=$HOME/Desktop/OpenBuilder/_site/wp-load.php OB_SITE_PORT=8082 /opt/homebrew/opt/php@8.3/bin/php -d memory_limit=512M vendor/bin/phpunit
```

The current checkout contains 81 tests, rather than the 79 in the task's baseline.
Final check output:

```text
No syntax errors detected in src/Widgets/Promotions/family.php
No syntax errors detected in src/Widgets/Promotions/Module.php
node --check assets/js/promotions-ui.js: exit 0 (no output)

PHPUnit 9.6.39 by Sebastian Bergmann and contributors.
................................................................. 65 / 81 ( 80%)
................                                                  81 / 81 (100%)
Time: 00:02.448, Memory: 153.00 MB
OK (81 tests, 355 assertions)
```

Additional in-memory checks passed for family discovery/boot, the banner/sidebar
flags, preservation of plugin/dashboard/free actions, atomic real controls,
document recursive merges, unsupported widget/AI/Notes/library connection data,
home builder-versus-cloud offers, and unchanged data callbacks after defining
`ELEMENTOR_PRO_VERSION`. These checks blocked external WordPress HTTP. A Node VM
DOM stub passed four checks for campaign targeting, preserved services/hosts,
coalesced mutation updates and reused-container restoration.

Source and targeted callback/DOM checks do not substitute for a visual browser
audit; no browser or network audit was performed.
