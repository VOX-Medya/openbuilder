<?php
/**
 * Translations: the plugin's own files, the files of its scripts, and a fallback to Elementor's words.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads translations and fills gaps.
 *
 * OpenBuilder shares many labels with Elementor ("Typography", "Text Color", ...). Where OpenBuilder has
 * no translation of its own for the current language, the same English text is looked up in Elementor's
 * language pack, so a site in any of Elementor's languages is mostly translated from day one.
 */
class I18n {

	const DOMAIN = 'openbuilder';

	/**
	 * Text domains to borrow from, in order. A domain is used only when it has translations loaded or loadable.
	 */
	const FALLBACK_DOMAINS = array( 'elementor' );

	/**
	 * Registers the translation filters and script hooks.
	 */
	public static function register() {
		// Older WordPress versions read the Domain Path header of site-activated plugins only, not of network-activated ones.
		if ( is_multisite() && isset( $GLOBALS['wp_textdomain_registry'] ) && self::bundled_locales() ) {
			$GLOBALS['wp_textdomain_registry']->set_custom_path( self::DOMAIN, OPENBUILDER_PATH . 'languages' );
		}

		add_filter( 'gettext_' . self::DOMAIN, array( __CLASS__, 'fallback' ), 10, 2 );
		add_filter( 'gettext_with_context_' . self::DOMAIN, array( __CLASS__, 'fallback_with_context' ), 10, 3 );

		foreach ( array( 'admin_enqueue_scripts', 'wp_enqueue_scripts', 'elementor/editor/after_enqueue_scripts', 'elementor/preview/enqueue_scripts' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'script_translations' ), 999 );
		}
	}

	/**
	 * Retained for callers that reset translation state between locale changes.
	 */
	public static function reset() {}

	/**
	 * Looks up a missing translation in the configured fallback domains.
	 *
	 * @param string      $translation Translated text (equals $text when there is no translation).
	 * @param string      $text        Original text.
	 * @param string|null $context     Context, or null.
	 * @return string
	 */
	private static function resolve( $translation, $text, $context ) {
		if ( $translation !== $text || '' === $text || 'en_US' === determine_locale() ) {
			return $translation;
		}

		/**
		 * Filters the text domains OpenBuilder borrows missing translations from.
		 * Return an empty array to disable fallback.
		 *
		 * @param string[] $domains Text domains, first match wins.
		 */
		$domains = (array) apply_filters( 'openbuilder/i18n/fallback_domains', self::FALLBACK_DOMAINS );
		foreach ( $domains as $domain ) {
			if ( self::DOMAIN === $domain ) {
				continue;
			}
			$borrowed = null === $context ? translate( $text, $domain ) : translate_with_gettext_context( $text, $context, $domain ); // phpcs:ignore WordPress.WP.I18n -- Looks up a string in the configured fallback domain.
			if ( $borrowed !== $text ) {
				return $borrowed;
			}
		}

		return $translation;
	}

	/**
	 * Uses the configured fallback domains when OpenBuilder has no translation.
	 *
	 * @param string $translation Translated text (equals $text when there is no translation).
	 * @param string $text        Original text.
	 * @return string
	 */
	public static function fallback( $translation, $text ) {
		return self::resolve( $translation, $text, null );
	}

	/**
	 * Same as fallback(), for strings with a context.
	 *
	 * @param string $translation Translated text.
	 * @param string $text        Original text.
	 * @param string $context     Context.
	 * @return string
	 */
	public static function fallback_with_context( $translation, $text, $context ) {
		return self::resolve( $translation, $text, $context );
	}

	/**
	 * Translates front-end text using OpenBuilder and its gettext fallback.
	 *
	 * @param string $text English text.
	 * @return string
	 */
	public static function front_text( $text ) {
		if ( '' === $text || 'en_US' === determine_locale() ) {
			return $text;
		}

		return translate( $text, self::DOMAIN ); // phpcs:ignore WordPress.WP.I18n
	}

	/**
	 * Points every OpenBuilder script that uses wp.i18n to the plugin's own language files.
	 */
	public static function script_translations() {
		$scripts = wp_scripts();
		foreach ( $scripts->registered as $handle => $script ) {
			if ( ! is_string( $script->src ) || 0 !== strpos( $script->src, OPENBUILDER_URL ) || ! in_array( 'wp-i18n', (array) $script->deps, true ) ) {
				continue;
			}
			if ( empty( $script->translations_path ) ) {
				wp_set_script_translations( $handle, self::DOMAIN, OPENBUILDER_PATH . 'languages' );
			}
		}
	}

	/**
	 * Languages shipped with the plugin, read from the files in /languages.
	 *
	 * @return string[] Locale codes, for example tr_TR.
	 */
	public static function bundled_locales() {
		$locales = array();
		foreach ( (array) glob( OPENBUILDER_PATH . 'languages/' . self::DOMAIN . '-*.mo' ) as $file ) {
			$locales[] = substr( basename( $file, '.mo' ), strlen( self::DOMAIN ) + 1 );
		}
		sort( $locales );
		return $locales;
	}
}
