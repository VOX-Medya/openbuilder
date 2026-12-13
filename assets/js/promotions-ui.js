/* Presentation only: no requests, license spoofing, persistence, or HTML injection. */
(function () {
	'use strict';

	// Only campaigns for the feature set OpenBuilder supplies. In particular,
	// do not match all go-pro URLs: cloud quotas, paid assets and Notes stay usable.
	const campaigns = /^(?:pro-widgets|pro-global|go-pro-(?:wp-plugins|wp-overview-widget|wp-admin-upgrade-notice|wordpress-notice-birthday|upgrade-one-wp-menu|upgrade-wp-editor-inner-menu|editor-notice-bar|sticky-widget-panel|section-(?:pro|site|single|woocommerce)-widget-panel|atomic-form(?:-modal|-section)?|loop-(?:modal|section)|carousel-modal|custom-(?:css|attributes|code|fonts|icons)|dynamic-tag|icon-library|display-conditions|scrolling-effects-advanced|motion-effects-advanced|sticky-element-advanced|global-widget-context-menu|theme-builder|popup-builder|submissions|connect-account-screen|heading-widget(?:-control)?|video-widget(?:-control)?|button-widget(?:-control)?|image-carousel-widget(?:-control)?|testimonial-widget(?:-control)?|basic-gallery-widget|structure-panel|website-checklist-header|onboarding-wizard-upgrade)|wp-dash-admin-top-bar-upgrade|pricing-editor-header-upgrade|plugin-promotion-role-manager)\/?$/;
	const containers = [
		'.elementor-nerd-box', '.elementor-panel-heading-promotion',
		'.elementor-panel-editor-sticky-promotion', '#e-notice-bar',
		'.elementor-tags-list__teaser', '#elementor-navigator__footer__promotion',
		'.e-widget-promotion-wrapper', '[data-testid="e-promotion-card"]',
		'#elementor-element--promotion__dialog',
		'.e-feature-promotion', '.elementor-pro-connect-promotion',
		'.elementor-context-menu-list__item', '.e-overview__go-pro',
		'.e-overview__post', '.elementor-message', '.notice', '.wp-pointer'
	].join(',');
	const marked = new Set();

	function isPromotion(link) {
		try {
			const url = new URL(link.getAttribute('href'), document.baseURI);
			return url.hostname === 'go.elementor.com' && campaigns.test(url.pathname.replace(/^\//, ''));
		} catch (error) {
			return false;
		}
	}

	function hidePromotions() {
		// Restore a reused React/Marionette container if it now holds free content.
		marked.forEach(function (node) {
			if (!node.isConnected || !(node.matches('a[href]') && isPromotion(node)) && !Array.from(node.querySelectorAll('a[href]')).some(isPromotion)) {
				node.removeAttribute('data-ob-promotion-hidden');
				marked.delete(node);
			}
		});
		document.querySelectorAll('a[href]').forEach(function (link) {
			if (!isPromotion(link)) {
				return;
			}
			const node = link.closest(containers) || link;
			if (!node.hasAttribute('data-ob-promotion-hidden')) {
				node.setAttribute('data-ob-promotion-hidden', '');
			}
			marked.add(node);
		});
	}

	function start() {
		hidePromotions();
		let pending = false;
		const observer = new MutationObserver(function () {
			if (pending) {
				return;
			}
			pending = true;
			window.requestAnimationFrame(function () {
				pending = false;
				hidePromotions();
			});
		});
		observer.observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['href'] });
		window.addEventListener('pagehide', function () { observer.disconnect(); }, { once: true });
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start, { once: true });
	} else {
		start();
	}
}());
