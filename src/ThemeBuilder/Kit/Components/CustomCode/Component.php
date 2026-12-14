<?php
/**
 * Kit component: custom code snippets.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Kit\Components\CustomCode;

use OpenBuilder\ThemeBuilder\Kit\Components\Abstract_Component;
use OpenBuilder\ThemeBuilder\Kit\Components\Safe_Input;
use OpenBuilder\ThemeBuilder\Kit\Components\Session;
use OpenBuilder\ThemeBuilder\Kit\Condition_Refs;
use OpenBuilder\Widgets\Effects\Custom_Code;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Moves the `elementor_snippet` posts (code, location, priority, options, display conditions) in a kit.
 *
 * Mirrors Pro's `custom-code` runners (file `custom-code.json`, manifest key `custom-code`, a duplicate
 * title is left alone) and adds what Pro's runners lack:
 *
 * - Code runs on every page of the destination site, so the component is never switched on by default or
 *   by a stock screen's `customCode: true`; only an explicit choice does (see Selection).
 * - A snippet is imported as a draft. It is published only when the importer can post unfiltered HTML
 *   and asked for it (`customization.openbuilder.customCode.publish`), the snippet was published at the
 *   source, all of its display conditions could be restored, and it holds no restriction this site cannot
 *   enforce. A draft prints nowhere.
 * - Without `unfiltered_html` the code goes through the same filter as the snippet screen's own save.
 * - Conditions that point at a page or term are remapped (what the same import created, then slugs). A
 *   snippet with a condition that cannot be restored would run on more pages than intended: it stays a draft.
 */
class Component extends Abstract_Component {

	/**
	 * Kit file (Elementor adds `.json`).
	 */
	const FILE_NAME = 'custom-code';

	/**
	 * Most snippets in one kit.
	 */
	const MAX_SNIPPETS = 200;

	/**
	 * Longest code of one snippet, in bytes.
	 */
	const MAX_CODE_BYTES = 524288;

	/**
	 * Options a snippet may carry.
	 *
	 * @var string[]
	 */
	const OPTIONS = array( 'ensure_jquery' );

	/**
	 * Restrictions of Pro's snippets that OpenBuilder cannot enforce when printing.
	 *
	 * @var string[]
	 */
	const FOREIGN_RESTRICTIONS = array( 'device_mode', 'user_roles', 'site_languages', 'url_conditions', 'date_conditions', 'time_conditions' );

	/**
	 * {@inheritdoc}
	 */
	public function get_name(): string {
		return 'custom-code';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label(): string {
		return __( 'Custom code', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_description(): string {
		return __( 'Code snippets with their location, priority and page conditions. Imported as drafts unless you may post unfiltered HTML and ask for them to be published.', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function is_available(): bool {
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			return false;
		}
		$plugin = \OpenBuilder\Plugin::instance();
		if ( $plugin->modules() && in_array( 'custom-code', $plugin->modules()->disabled(), true ) ) {
			return false;
		}
		return post_type_exists( Custom_Code::CPT );
	}

	/**
	 * {@inheritdoc}
	 *
	 * Code runs on the pages of the site: only an explicit choice, on either side, switches it on.
	 */
	public function requires_explicit_selection( string $context ): bool {
		unset( $context );
		return true;
	}

	/**
	 * {@inheritdoc}
	 *
	 * @throws \UnexpectedValueException When the code is more than a kit file can carry.
	 */
	public function export( array $data ): array {
		$posts = get_posts(
			array(
				'post_type'        => Custom_Code::CPT,
				'post_status'      => 'publish',
				'numberposts'      => self::MAX_SNIPPETS + 1,
				'orderby'          => 'ID',
				'order'            => 'ASC',
				'suppress_filters' => true,
			)
		);
		unset( $data );
		if ( ! $posts ) {
			return array(
				'files'    => array(),
				'manifest' => array(),
			);
		}
		if ( count( $posts ) > self::MAX_SNIPPETS ) {
			throw new \UnexpectedValueException( 'There are more custom code snippets than a kit can carry.' );
		}

		$refs     = $this->refs();
		$snippets = array();
		$manifest = array();
		foreach ( $posts as $post ) {
			$item                  = $this->describe( $post, $refs );
			$snippets[]            = $item;
			$manifest[ $post->ID ] = array(
				'post_title' => $item['post_title'],
				'location'   => $item['location'],
				'priority'   => $item['priority'],
			);
		}

		$json = wp_json_encode( $snippets );
		if ( ! is_string( $json ) || strlen( $json ) > Safe_Input::MAX_JSON_BYTES ) {
			throw new \UnexpectedValueException( 'The custom code is too large for one kit file.' );
		}

		return array(
			'files'    => array(
				array(
					'path' => self::FILE_NAME,
					'data' => $snippets,
				),
			),
			'manifest' => array(
				array( 'custom-code' => $manifest ),
			),
		);
	}

	/**
	 * Kit entry of one snippet.
	 *
	 * @param \WP_Post            $post Snippet.
	 * @param Condition_Refs|null $refs Condition helper; null without the theme builder.
	 * @return array
	 */
	private function describe( \WP_Post $post, $refs ) {
		$code     = get_post_meta( $post->ID, '_elementor_code', true );
		$location = (string) get_post_meta( $post->ID, '_elementor_location', true );
		$options  = get_post_meta( $post->ID, '_elementor_extra_options', true );
		$saved    = get_post_meta( $post->ID, '_elementor_conditions', true );
		$saved    = array_values( array_filter( is_array( $saved ) ? $saved : array(), 'is_string' ) );

		$item = array(
			'ID'            => (int) $post->ID,
			'post_title'    => $post->post_title,
			// Pro's importer reads `post_content`; its own printing reads the `_elementor_code` meta.
			'post_content'  => is_string( $code ) ? $code : '',
			'code'          => is_string( $code ) ? $code : '',
			'post_status'   => $post->post_status,
			'location'      => isset( Custom_Code::locations()[ $location ] ) ? $location : Custom_Code::LOCATION_HEAD,
			'priority'      => min( 10, max( 1, (int) get_post_meta( $post->ID, '_elementor_priority', true ) ) ),
			'extra_options' => array_values( array_intersect( self::OPTIONS, is_array( $options ) ? $options : array() ) ),
			'conditions'    => $saved,
		);
		if ( $refs && $saved ) {
			$item['ob_conditions'] = $refs->describe_all( $saved );
		}
		return $item;
	}

	/**
	 * {@inheritdoc}
	 */
	public function validate_import( array $data, Session $session ): array {
		unset( $session );
		try {
			$list = Safe_Input::read_json( $data, self::FILE_NAME . '.json' );
		} catch ( \InvalidArgumentException $error ) {
			return array( $error->getMessage() );
		}
		if ( array_values( $list ) !== $list ) {
			return array( 'The custom code file is not a list of snippets.' );
		}
		if ( count( $list ) > self::MAX_SNIPPETS ) {
			return array( 'The kit carries more custom code snippets than allowed.' );
		}

		$problems = array();
		foreach ( $list as $index => $item ) {
			$number = $index + 1;
			if ( ! is_array( $item ) ) {
				$problems[] = "Snippet $number is not an object.";
				continue;
			}
			if ( '' === $this->title( $item ) ) {
				$problems[] = "Snippet $number has no title.";
			}
			$code = $this->code_of( $item );
			if ( ! is_string( $code ) ) {
				$problems[] = "Snippet $number has no code.";
			} elseif ( strlen( $code ) > self::MAX_CODE_BYTES ) {
				$problems[] = "Snippet $number is too large.";
			}
			if ( isset( $item['location'] ) && ( ! is_string( $item['location'] ) || ( '' !== $item['location'] && ! isset( Custom_Code::locations()[ $item['location'] ] ) ) ) ) {
				$problems[] = "Snippet $number has an unknown location.";
			}
			if ( isset( $item['priority'] ) && ! is_scalar( $item['priority'] ) ) {
				$problems[] = "Snippet $number has an invalid priority.";
			}
			foreach ( array( 'conditions', 'ob_conditions', 'extra_options' ) as $key ) {
				if ( isset( $item[ $key ] ) && ! is_array( $item[ $key ] ) ) {
					$problems[] = "Snippet $number has an invalid $key list.";
				}
			}
		}
		return $problems;
	}

	/**
	 * {@inheritdoc}
	 *
	 * @throws \RuntimeException When a snippet cannot be created or saved.
	 */
	public function import( array $data, array $imported_data, Session $session ): array {
		$list = Safe_Input::read_json( $data, self::FILE_NAME . '.json' );

		$may_publish = $this->publish_requested( $data ) && current_user_can( 'unfiltered_html' );
		$utils       = class_exists( '\\Elementor\\App\\Modules\\ImportExportCustomization\\Utils' )
			? '\\Elementor\\App\\Modules\\ImportExportCustomization\\Utils'
			: '\\Elementor\\App\\Modules\\ImportExport\\Utils';
		$post_map    = $utils::map_old_new_post_ids( $imported_data );
		$term_map    = $utils::map_old_new_term_ids( $imported_data );
		$refs        = $this->refs();

		$succeed = array();
		$counts  = array(
			'Snippets imported'                    => 0,
			'Published'                            => 0,
			'Kept as drafts'                       => 0,
			'Already on this site, left unchanged' => 0,
			'Code changed by the HTML filter'      => 0,
		);
		$held    = array();
		$skipped = array();

		foreach ( $list as $item ) {
			$title = $this->title( $item );
			if ( $this->exists( $title ) ) {
				++$counts['Already on this site, left unchanged'];
				$skipped[] = $title;
				continue;
			}

			$reasons    = array();
			$conditions = $this->resolve_conditions( $item, $refs, $post_map, $term_map, $reasons );
			foreach ( self::FOREIGN_RESTRICTIONS as $key ) {
				if ( ! empty( $item[ $key ] ) ) {
					$reasons[] = 'a restriction (' . $key . ') this site cannot enforce';
				}
			}

			$post_id = wp_insert_post(
				wp_slash(
					array(
						'post_type'   => Custom_Code::CPT,
						'post_status' => 'draft',
						'post_title'  => $title,
					)
				),
				true
			);
			if ( is_wp_error( $post_id ) || ! $post_id ) {
				throw new \RuntimeException( 'A snippet could not be created.' );
			}
			// Listed before anything else is written, so a failure below takes it away again.
			$session->track_post( $post_id );

			$code = (string) $this->code_of( $item );
			$this->write_meta( $post_id, $item, $code, $conditions );
			if ( get_post_meta( $post_id, '_elementor_code', true ) !== $code ) {
				++$counts['Code changed by the HTML filter'];
			}

			$publish = $may_publish && 'publish' === ( isset( $item['post_status'] ) ? $item['post_status'] : '' ) && ! $reasons;
			if ( $publish ) {
				wp_update_post(
					array(
						'ID'          => $post_id,
						'post_status' => 'publish',
					)
				);
				++$counts['Published'];
			} else {
				++$counts['Kept as drafts'];
				if ( $reasons ) {
					$held[] = array(
						'id'     => (int) $post_id,
						'title'  => $title,
						'reason' => implode( '; ', array_unique( $reasons ) ),
					);
				}
			}
			++$counts['Snippets imported'];

			$old = isset( $item['ID'] ) ? Safe_Input::id( $item['ID'] ) : 0;
			if ( $old ) {
				$succeed[ $old ] = (int) $post_id;
			}
		}

		$this->refresh_conditions();
		$session->set_extra( 'held', array_slice( $held, 0, 50 ) );
		$session->set_extra( 'skipped', array_slice( $skipped, 0, 50 ) );

		return array(
			'succeed' => $succeed,
			'summary' => array_filter( $counts ),
		);
	}

	/**
	 * Writes the snippet's meta; the code goes through the snippet screen's own filter.
	 *
	 * @param int      $post_id    Snippet.
	 * @param array    $item       Kit entry.
	 * @param string   $code       Code.
	 * @param string[] $conditions Resolved condition strings.
	 * @throws \RuntimeException When a value cannot be saved.
	 */
	private function write_meta( $post_id, array $item, $code, array $conditions ) {
		$location = isset( $item['location'], Custom_Code::locations()[ $item['location'] ] ) ? $item['location'] : Custom_Code::LOCATION_HEAD;
		$priority = min( 10, max( 1, isset( $item['priority'] ) ? (int) $item['priority'] : 1 ) );
		$options  = array_values( array_intersect( self::OPTIONS, isset( $item['extra_options'] ) && is_array( $item['extra_options'] ) ? $item['extra_options'] : array() ) );

		$meta = array(
			'_elementor_location'      => $location,
			'_elementor_priority'      => (string) $priority,
			'_elementor_code'          => wp_slash( $code ),
			'_elementor_extra_options' => $options,
			'_elementor_template_type' => Custom_Code::DOCUMENT_TYPE,
		);
		if ( $conditions ) {
			$meta['_elementor_conditions'] = $conditions;
		}
		foreach ( $meta as $key => $value ) {
			if ( false === update_post_meta( $post_id, $key, $value ) ) {
				throw new \RuntimeException( 'A snippet could not be saved.' );
			}
		}
	}

	/**
	 * Condition strings valid on this site; says why when the snippet would run on more pages than intended.
	 *
	 * @param array               $item     Kit entry.
	 * @param Condition_Refs|null $refs     Condition helper.
	 * @param array               $post_map Old => new post IDs of earlier components.
	 * @param array               $term_map Old => new term IDs.
	 * @param string[]            $reasons  Receives the reasons to keep the snippet as a draft.
	 * @return string[]
	 */
	private function resolve_conditions( array $item, $refs, array $post_map, array $term_map, array &$reasons ) {
		$raw = array();
		if ( ! empty( $item['ob_conditions'] ) && is_array( $item['ob_conditions'] ) ) {
			$raw = $item['ob_conditions'];
		} elseif ( ! empty( $item['conditions'] ) && is_array( $item['conditions'] ) ) {
			$raw = $item['conditions'];
		}
		if ( ! $raw ) {
			return array();
		}

		if ( ! $refs ) {
			// Without the theme builder only rules that name no page can be kept.
			$kept = array();
			foreach ( $raw as $condition ) {
				if ( is_string( $condition ) && preg_match( '#^(include|exclude)/[a-z0-9_\-]+(/[a-z0-9_\-]+)?$#', $condition ) ) {
					$kept[] = $condition;
				} else {
					$reasons[] = 'a display condition that needs the theme builder';
				}
			}
			return array_values( array_unique( $kept ) );
		}

		$entries = $refs->entries_from_manifest( array( 'ob_conditions' => $raw ) );
		if ( count( $entries ) < count( $raw ) ) {
			$reasons[] = 'a display condition that is not valid';
		}
		$resolved = $refs->resolve_all( $entries, $post_map, $term_map );
		if ( $resolved['unresolved'] ) {
			$reasons[] = 'a display condition whose page or term is not on this site';
		}
		if ( count( $resolved['conditions'] ) + count( $resolved['unresolved'] ) < count( array_unique( array_map( 'wp_json_encode', $entries ) ) ) ) {
			$reasons[] = 'a display condition that is not valid here';
		}
		return $resolved['conditions'];
	}

	/**
	 * {@inheritdoc}
	 */
	public function revert( Session $session ): void {
		unset( $session );
		// The snippets are gone; the conditions index must forget them.
		$this->refresh_conditions();
	}

	/**
	 * Rebuilds the theme builder's conditions index.
	 */
	private function refresh_conditions() {
		$compat = \OpenBuilder\Plugin::instance()->compat();
		if ( $compat && $compat->has_theme_builder() ) {
			$manager = \OpenBuilder\ThemeBuilder\Module::instance()->get_conditions_manager();
			$manager->get_cache()->regenerate();
			$manager->clear_location_cache();
		}
	}

	/**
	 * Condition helper, or null when the theme builder does not run.
	 *
	 * @return Condition_Refs|null
	 */
	private function refs() {
		$compat = \OpenBuilder\Plugin::instance()->compat();
		if ( $compat && $compat->has_theme_builder() && class_exists( '\\OpenBuilder\\ThemeBuilder\\Module' ) ) {
			return new Condition_Refs( \OpenBuilder\ThemeBuilder\Module::instance()->get_conditions_manager() );
		}
		return null;
	}

	/**
	 * Whether the importer asked for the snippets to be published.
	 *
	 * @param array $data Runner data.
	 * @return bool
	 */
	private function publish_requested( array $data ) {
		$flag = isset( $data['customization']['openbuilder']['customCode']['publish'] ) ? $data['customization']['openbuilder']['customCode']['publish'] : null;
		return true === Safe_Input::bool( $flag );
	}

	/**
	 * Whether a snippet with the title is on this site (any status but trash), as Pro checks.
	 *
	 * @param string $title Title.
	 * @return bool
	 */
	private function exists( $title ) {
		return (bool) get_posts(
			array(
				'post_type'        => Custom_Code::CPT,
				'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'title'            => $title,
				'numberposts'      => 1,
				'fields'           => 'ids',
				'suppress_filters' => true,
			)
		);
	}

	/**
	 * Title of a kit entry.
	 *
	 * @param array $item Entry.
	 * @return string
	 */
	private function title( array $item ) {
		return isset( $item['post_title'] ) ? Safe_Input::text( $item['post_title'], 200 ) : '';
	}

	/**
	 * Code of a kit entry: the `code` key, or Pro's `post_content`.
	 *
	 * @param array $item Entry.
	 * @return mixed String, or null when the entry has none.
	 */
	private function code_of( array $item ) {
		if ( isset( $item['code'] ) && is_string( $item['code'] ) && '' !== $item['code'] ) {
			return $item['code'];
		}
		if ( isset( $item['post_content'] ) && is_string( $item['post_content'] ) ) {
			return $item['post_content'];
		}
		return isset( $item['code'] ) && is_string( $item['code'] ) ? $item['code'] : null;
	}
}
