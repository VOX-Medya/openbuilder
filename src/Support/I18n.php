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
	const FALLBACK_DOMAINS = array( 'elementor-pro', 'elementor' );

	/**
	 * Private text domain that holds the site's own Elementor Pro language file while Pro is not loaded.
	 */
	const PACK_DOMAIN = 'openbuilder-pro-pack';

	/**
	 * Locale the pack domain was loaded for ('' when none exists; null: not checked yet).
	 *
	 * @var string|null
	 */
	private static $pack_locale = null;

	/**
	 * Whether the current language can have translations at all (null: not checked yet).
	 *
	 * @var bool|null
	 */
	private static $translatable = null;

	/**
	 * Hooks everything.
	 */
	public static function register() {
		add_filter( 'gettext_' . self::DOMAIN, array( __CLASS__, 'fallback' ), 10, 2 );
		add_filter( 'gettext_with_context_' . self::DOMAIN, array( __CLASS__, 'fallback_with_context' ), 10, 3 );
		add_action( 'change_locale', array( __CLASS__, 'reset' ) );

		foreach ( array( 'admin_enqueue_scripts', 'wp_enqueue_scripts', 'elementor/editor/after_enqueue_scripts', 'elementor/preview/enqueue_scripts' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'script_translations' ), 999 );
		}
	}

	/**
	 * Forgets the language check after the language was switched.
	 */
	public static function reset() {
		self::$translatable = null;
		self::$pack_locale  = null;
	}

	/**
	 * Loads the Elementor Pro language file a site already has for the current language.
	 *
	 * A site moved from Elementor Pro keeps its elementor-pro-<locale>.mo in the languages folder. Its words
	 * are what visitors saw before, so they win over OpenBuilder's own for the same English text. Loaded once
	 * per language, under a private domain so nothing else mistakes it for Pro.
	 *
	 * @return bool Whether a pack is available for the current language.
	 */
	private static function has_pack() {
		$locale = determine_locale();
		if ( self::$pack_locale !== $locale ) {
			self::$pack_locale = $locale;
			unload_textdomain( self::PACK_DOMAIN, true );
			$file = WP_LANG_DIR . '/plugins/elementor-pro-' . $locale . '.mo';
			// Pro itself loaded: its own domain is already borrowed from, and it is the only user of the file.
			if ( 'en_US' === $locale || is_textdomain_loaded( 'elementor-pro' ) || ! is_readable( $file ) ) {
				return false;
			}
			if ( ! load_textdomain( self::PACK_DOMAIN, $file, $locale ) ) {
				return false;
			}
		}
		return is_textdomain_loaded( self::PACK_DOMAIN );
	}

	/**
	 * Uses Elementor's translation of the same text when OpenBuilder has none.
	 *
	 * @param string $translation Translated text (equals $text when there is no translation).
	 * @param string $text        Original text.
	 * @return string
	 */
	public static function fallback( $translation, $text ) {
		if ( '' !== $text && self::has_pack() ) {
			$packed = translate( $text, self::PACK_DOMAIN ); // phpcs:ignore WordPress.WP.I18n -- the text is an OpenBuilder string that Elementor Pro also has.
			if ( $packed !== $text ) {
				return $packed;
			}
		}

		if ( $translation !== $text || '' === $text || ! self::is_translatable() ) {
			return $translation;
		}

		/**
		 * Filters the text domains OpenBuilder borrows missing translations from. Return an empty array to switch this off.
		 *
		 * @param string[] $domains Text domains, first match wins.
		 */
		$domains = apply_filters( 'openbuilder/i18n/fallback_domains', self::FALLBACK_DOMAINS );
		foreach ( (array) $domains as $domain ) {
			if ( self::DOMAIN === $domain || ( 'elementor-pro' === $domain && ! is_textdomain_loaded( $domain ) ) ) {
				continue;
			}
			$borrowed = translate( $text, $domain ); // phpcs:ignore WordPress.WP.I18n -- the text is an OpenBuilder string that Elementor also has.
			if ( $borrowed !== $text ) {
				return $borrowed;
			}
		}

		return $translation;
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
		if ( '' !== $text && self::has_pack() ) {
			$packed = translate_with_gettext_context( $text, $context, self::PACK_DOMAIN ); // phpcs:ignore WordPress.WP.I18n
			if ( $packed !== $text ) {
				return $packed;
			}
		}

		if ( $translation !== $text || '' === $text || ! self::is_translatable() ) {
			return $translation;
		}

		$domains = apply_filters( 'openbuilder/i18n/fallback_domains', self::FALLBACK_DOMAINS );
		foreach ( (array) $domains as $domain ) {
			if ( self::DOMAIN === $domain || ( 'elementor-pro' === $domain && ! is_textdomain_loaded( $domain ) ) ) {
				continue;
			}
			$borrowed = translate_with_gettext_context( $text, $context, $domain ); // phpcs:ignore WordPress.WP.I18n
			if ( $borrowed !== $text ) {
				return $borrowed;
			}
		}

		return $translation;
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

	/**
	 * Whether the current language is anything but the source language.
	 *
	 * @return bool
	 */
	private static function is_translatable() {
		if ( null === self::$translatable ) {
			self::$translatable = 'en_US' !== determine_locale();
		}
		return self::$translatable;
	}
}
