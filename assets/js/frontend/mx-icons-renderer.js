(function () {
	'use strict';
	if (window.__MXIconsElementorRendererStarted) return;
	window.__MXIconsElementorRendererStarted = true;
	var config = window.OpenBuilderMxIcons || {};
	var baseUrl = String(config.iconsBaseUrl || '');
	var variants = new Set(Array.isArray(config.variants) ? config.variants : []);
	var fetchCache = new Map();
	var attachedDocuments = new WeakSet();
	var attachedFrames = new WeakSet();
	var observedNodes = new WeakSet();
	var selector = 'i[class*="mx-icons-"][class*="mx-icon-"]';
	function parseKey(node) {
		if (!node || !node.classList) return null;
		var variant = null; var slug = null;
		node.classList.forEach(function (className) {
			if (className.indexOf('mx-icons-') === 0 && className !== 'mx-icons-svg') { var candidate = className.slice('mx-icons-'.length); if (variants.has(candidate)) variant = candidate; }
			if (className.indexOf('mx-icon-') === 0) slug = className.slice('mx-icon-'.length);
		});
		if (!variant || !slug || !/^[a-z0-9-]+$/.test(slug)) return null;
		return { variant: variant, slug: slug, key: variant + '/' + slug };
	}
	function fetchSvg(key) {
		if (fetchCache.has(key.key)) return fetchCache.get(key.key);
		var url = baseUrl + encodeURIComponent(key.variant) + '/' + encodeURIComponent(key.slug) + '.svg';
		var request = fetch(url, { credentials: 'same-origin' }).then(function (response) { if (!response.ok) throw new Error('MX Icons SVG request failed: ' + response.status + ' ' + url); return response.text(); }).catch(function (error) { fetchCache.delete(key.key); throw error; });
		fetchCache.set(key.key, request); return request;
	}
	function parseSvg(text, doc) {
		var parser = new DOMParser(); var parsed = parser.parseFromString(text, 'image/svg+xml'); var svg = parsed.documentElement;
		if (!svg || svg.localName !== 'svg' || parsed.querySelector('parsererror')) throw new Error('MX Icons returned invalid SVG');
		return doc.importNode(svg, true);
	}
	function renderNode(node) {
		var key = parseKey(node); if (!key) return Promise.resolve(false);
		if (node.dataset.mxIconRendered === key.key && node.querySelector(':scope > svg.mx-icons-svg')) return Promise.resolve(true);
		node.dataset.mxIconRequest = key.key;
		return fetchSvg(key).then(function (text) {
			if (!node.isConnected || node.dataset.mxIconRequest !== key.key) return false;
			var current = parseKey(node); if (!current || current.key !== key.key) return false;
			var svg = parseSvg(text, node.ownerDocument); svg.classList.add('mx-icons-svg', 'mx-icons-' + key.variant, 'mx-icon-' + key.slug);
			node.replaceChildren(svg); node.dataset.mxIconRendered = key.key; return true;
		}).catch(function () { return false; });
	}
	function createIntersectionObserver(doc) {
		var view = doc.defaultView || window; if (!view.IntersectionObserver) return null;
		return new view.IntersectionObserver(function (entries, observer) { entries.forEach(function (entry) { if (entry.isIntersecting) { observer.unobserve(entry.target); renderNode(entry.target); } }); }, { rootMargin: '300px 0px' });
	}
	function attachDocument(doc) {
		if (!doc || !doc.documentElement || attachedDocuments.has(doc)) return;
		attachedDocuments.add(doc); var intersectionObserver = createIntersectionObserver(doc);
		function register(node) {
			if (!node || node.nodeType !== 1) return; var candidates = [];
			if (node.matches && node.matches(selector)) candidates.push(node);
			if (node.querySelectorAll) node.querySelectorAll(selector).forEach(function (candidate) { candidates.push(candidate); });
			candidates.forEach(function (candidate) {
				var isPickerItem = candidate.classList.contains('elementor-icons-manager__tab__item__icon') || !!candidate.closest('.elementor-icons-manager');
				if (isPickerItem && intersectionObserver) { if (!observedNodes.has(candidate)) { observedNodes.add(candidate); intersectionObserver.observe(candidate); } } else renderNode(candidate);
			});
		}
		register(doc.documentElement);
		var mutationObserver = new MutationObserver(function (mutations) { mutations.forEach(function (mutation) { if (mutation.type === 'attributes') { register(mutation.target); return; } mutation.addedNodes.forEach(function (node) { register(node); }); }); });
		mutationObserver.observe(doc.documentElement, { childList: true, subtree: true, attributes: true, attributeFilter: ['class'] });
	}
	function attachFrame(frame) {
		if (!frame || attachedFrames.has(frame)) return; attachedFrames.add(frame);
		function attach() { try { attachDocument(frame.contentDocument); } catch (error) { void error; } }
		frame.addEventListener('load', attach); attach();
	}
	function discoverFrames(doc) {
		doc.querySelectorAll('iframe').forEach(attachFrame);
		var observer = new MutationObserver(function (mutations) { mutations.forEach(function (mutation) { mutation.addedNodes.forEach(function (node) { if (node.nodeType !== 1) return; if (node.matches && node.matches('iframe')) attachFrame(node); if (node.querySelectorAll) node.querySelectorAll('iframe').forEach(attachFrame); }); }); });
		observer.observe(doc.documentElement, { childList: true, subtree: true });
	}
	function start() { attachDocument(document); discoverFrames(document); }
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, { once: true }); else start();
	if (window.__MX_ICONS_TEST__) window.OpenBuilderMxIconsRendererTest = { parseKey: parseKey, fetchSvg: fetchSvg, renderNode: renderNode, attachDocument: attachDocument, cache: fetchCache };
}());
