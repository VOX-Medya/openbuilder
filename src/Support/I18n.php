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
	 * Private text domain that holds the site's own Elementor Pro language file while Pro is not active.
	 */
	const PACK_DOMAIN = 'openbuilder-pro-pack';

	/**
	 * Locale the checks below were made for (null: not checked yet for the current language).
	 *
	 * @var string|null
	 */
	private static $locale = null;

	/**
	 * Whether the site's Elementor Pro language file is loaded for $locale.
	 *
	 * @var bool
	 */
	private static $pack = false;

	/**
	 * Hooks everything.
	 */
	public static function register() {
		add_filter( 'gettext_' . self::DOMAIN, array( __CLASS__, 'fallback' ), 10, 2 );
		add_filter( 'gettext_with_context_' . self::DOMAIN, array( __CLASS__, 'fallback_with_context' ), 10, 3 );
		// A language switch (WPML, Polylang, switch_to_locale) and a new current user both can change the locale.
		add_action( 'change_locale', array( __CLASS__, 'reset' ) );
		add_action( 'set_current_user', array( __CLASS__, 'reset' ) );

		foreach ( array( 'admin_enqueue_scripts', 'wp_enqueue_scripts', 'elementor/editor/after_enqueue_scripts', 'elementor/preview/enqueue_scripts' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'script_translations' ), 999 );
		}
	}

	/**
	 * Forgets the language checks after the language was switched.
	 */
	public static function reset() {
		self::$locale = null;
	}

	/**
	 * Works out, once per language, what the current locale needs: nothing (English), or the pack.
	 *
	 * The result is kept until the locale changes, so a translated string costs one static check here
	 * and no determine_locale() call.
	 */
	private static function prepare() {
		$locale = determine_locale();

		self::$locale = $locale;
		self::$pack   = false;
		unload_textdomain( self::PACK_DOMAIN );

		// Elementor Pro itself is active: its own domain is borrowed from below, and the file belongs to it.
		if ( 'en_US' === $locale || defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			return;
		}

		/**
		 * Filters the folder that holds the site's Elementor Pro language files (elementor-pro-<locale>.mo or .l10n.php).
		 *
		 * @param string $dir    Folder, without a trailing slash.
		 * @param string $locale Locale, for example de_DE.
		 */
		$dir  = (string) apply_filters( 'openbuilder/i18n/pack_directory', WP_LANG_DIR . '/plugins', $locale );
		$base = $dir . '/elementor-pro-' . $locale;

		// WordPress 6.5+ loads the .l10n.php file that sits next to the .mo path, and needs no .mo when only it exists.
		if ( ! is_readable( $base . '.mo' ) && ! is_readable( $base . '.l10n.php' ) ) {
			return;
		}

		self::$pack = load_textdomain( self::PACK_DOMAIN, $base . '.mo', $locale ) && is_textdomain_loaded( self::PACK_DOMAIN );
	}

	/**
	 * Text domains to borrow from.
	 *
	 * @return string[]
	 */
	private static function domains() {
		/**
		 * Filters the text domains OpenBuilder borrows missing translations from. Return an empty array to switch
		 * this off, including the use of the site's own Elementor Pro language file. That file stands in for the
		 * 'elementor-pro' domain while Elementor Pro is not active, and it is used only while that domain is listed.
		 *
		 * @param string[] $domains Text domains, first match wins.
		 */
		return (array) apply_filters( 'openbuilder/i18n/fallback_domains', self::FALLBACK_DOMAINS );
	}

	/**
	 * Whether a domain from the list is one OpenBuilder should translate from.
	 *
	 * @param string $domain Text domain.
	 * @return bool
	 */
	private static function usable_domain( $domain ) {
		if ( self::DOMAIN === $domain ) {
			return false;
		}
		// Without Elementor Pro the pack answers for its domain; asking the domain too would depend on whether something loaded it.
		return 'elementor-pro' !== $domain || defined( 'ELEMENTOR_PRO_VERSION' );
	}

	/**
	 * Uses Elementor's translation of the same text when OpenBuilder has none.
	 *
	 * With the site's own Elementor Pro language file around (Pro removed, file kept), its words win over
	 * OpenBuilder's for the same English text, so migrated sites keep the wording visitors saw.
	 *
	 * @param string $translation Translated text (equals $text when there is no translation).
	 * @param string $text        Original text.
	 * @return string
	 */
	public static function fallback( $translation, $text ) {
		if ( null === self::$locale ) {
			self::prepare();
		}
		if ( '' === $text || 'en_US' === self::$locale ) {
			return $translation;
		}

		$domains = null;
		if ( self::$pack ) {
			$domains = self::domains();
			if ( in_array( 'elementor-pro', $domains, true ) ) {
				$packed = translate( $text, self::PACK_DOMAIN ); // phpcs:ignore WordPress.WP.I18n -- the text is an OpenBuilder string that Elementor Pro also has.
				if ( $packed !== $text ) {
					return $packed;
				}
			}
		}

		if ( $translation !== $text ) {
			return $translation;
		}

		$domains = null === $domains ? self::domains() : $domains;
		foreach ( $domains as $domain ) {
			if ( ! self::usable_domain( $domain ) ) {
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
		if ( null === self::$locale ) {
			self::prepare();
		}
		if ( '' === $text || 'en_US' === self::$locale ) {
			return $translation;
		}

		$domains = null;
		if ( self::$pack ) {
			$domains = self::domains();
			if ( in_array( 'elementor-pro', $domains, true ) ) {
				$packed = translate_with_gettext_context( $text, $context, self::PACK_DOMAIN ); // phpcs:ignore WordPress.WP.I18n
				if ( $packed !== $text ) {
					return $packed;
				}
			}
		}

		if ( $translation !== $text ) {
			return $translation;
		}

		$domains = null === $domains ? self::domains() : $domains;
		foreach ( $domains as $domain ) {
			if ( ! self::usable_domain( $domain ) ) {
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
}
