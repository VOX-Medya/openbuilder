<?php
/**
 * Form submissions screen under the OpenBuilder menu.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Submissions;

use OpenBuilder\Admin\Empty_State;
use OpenBuilder\Support\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lists, filters, shows, trashes, restores and deletes stored submissions, one by one or in bulk.
 */
class Admin_Page {

	const SLUG       = 'openbuilder-submissions';
	const PARENT     = 'openbuilder';
	const CAPABILITY = 'manage_options';
	const ACTION     = 'openbuilder_submission';
	const PER_PAGE   = 20;

	/**
	 * Screen hook.
	 *
	 * @var string
	 */
	private $hook = '';

	/**
	 * Hooks into WordPress.
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'add_menu' ), 40 );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle_action' ) );
		add_action( 'admin_post_' . self::ACTION . '_export', array( $this, 'handle_export' ) );
		add_action( 'admin_post_' . self::ACTION . '_bulk', array( $this, 'handle_bulk' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_filter( 'admin_body_class', array( $this, 'body_class' ) );
		add_action( 'admin_init', array( $this, 'redirect_promotion_page' ) );
		add_filter( 'openbuilder/admin/page_header', array( $this, 'page_header' ), 10, 2 );
	}

	/**
	 * Export CSV goes into the shared page header, as a secondary button.
	 *
	 * @param array  $header Header: title, description, actions.
	 * @param string $nav_id Navigation id of the screen.
	 * @return array
	 */
	public function page_header( $header, $nav_id ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen state.
		if ( 'openbuilder-submissions' !== $nav_id || isset( $_GET['submission'] ) || ! Query::tables_exist() ) {
			return $header;
		}
		$counts = Query::count_by_status();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filters.
		$filters = $this->filters( $_GET );
		if ( empty( $counts[ $filters['status'] ] ) ) {
			return $header;
		}
		$header['actions'][] = array(
			'label' => __( 'Export CSV', 'openbuilder' ),
			'url'   => wp_nonce_url(
				add_query_arg(
					array_merge( $this->filter_args( $filters ), array( 'action' => self::ACTION . '_export' ) ),
					admin_url( 'admin-post.php' )
				),
				self::ACTION . '_export'
			),
			'icon'  => 'copy',
		);
		return $header;
	}

	/**
	 * Elementor's own "Submissions" menu item opens this screen instead of the upgrade page.
	 */
	public function redirect_promotion_page() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only page check.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( 'e-form-submissions' !== $page || defined( 'ELEMENTOR_PRO_VERSION' ) || ! current_user_can( self::CAPABILITY ) ) {
			return;
		}
		wp_safe_redirect( $this->url() );
		exit;
	}

	/**
	 * Adds the submenu.
	 */
	public function add_menu() {
		$this->hook = (string) add_submenu_page(
			self::PARENT,
			__( 'Submissions', 'openbuilder' ),
			__( 'Submissions', 'openbuilder' ),
			self::CAPABILITY,
			self::SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * Shared admin stylesheet on this screen.
	 *
	 * @param string $hook Screen hook.
	 */
	public function enqueue( $hook ) {
		if ( $hook && $hook === $this->hook ) {
			wp_enqueue_style( 'openbuilder-admin', \OpenBuilder\Support\Assets::src( 'assets/css/admin.css' ), array(), OPENBUILDER_VERSION );
			wp_enqueue_script( 'openbuilder-submissions', \OpenBuilder\Support\Assets::src( 'assets/js/submissions-admin.js' ), array(), OPENBUILDER_VERSION, true );
		}
	}

	/**
	 * Scopes the stylesheet.
	 *
	 * @param string $classes Body classes.
	 * @return string
	 */
	public function body_class( $classes ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && $this->hook && $screen->id === $this->hook ) {
			$classes .= ' openbuilder-admin';
		}
		return $classes;
	}

	/**
	 * Screen URL.
	 *
	 * @param array $args Query args.
	 * @return string
	 */
	private function url( $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::SLUG ), $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * The filters of the list, read from the address or from a posted form.
	 *
	 * @param array $source Request values.
	 * @return array status, search, form, after, before.
	 */
	private function filters( $source ) {
		$text = function ( $key ) use ( $source ) {
			return isset( $source[ $key ] ) && is_scalar( $source[ $key ] ) ? sanitize_text_field( wp_unslash( (string) $source[ $key ] ) ) : '';
		};
		$form = $text( 'form' );
		return array(
			'status' => 'trash' === $text( 'status' ) ? 'trash' : 'all',
			'search' => $text( 's' ),
			'form'   => preg_match( '/^\d+:[A-Za-z0-9_-]+$/', $form ) ? $form : '',
			'after'  => Query::is_date( $text( 'after' ) ) ? $text( 'after' ) : '',
			'before' => Query::is_date( $text( 'before' ) ) ? $text( 'before' ) : '',
		);
	}

	/**
	 * Address arguments that carry these filters.
	 *
	 * @param array $filters Filters from filters().
	 * @return array
	 */
	private function filter_args( array $filters ) {
		return array_filter(
			array(
				'status' => $filters['status'],
				's'      => $filters['search'],
				'form'   => $filters['form'],
				'after'  => $filters['after'],
				'before' => $filters['before'],
			),
			'strlen'
		);
	}

	/**
	 * Runs a bulk action on the ticked submissions, then goes back to the same list.
	 */
	public function handle_bulk() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'openbuilder' ), 403 );
		}
		check_admin_referer( self::ACTION . '_bulk' );

		$do    = isset( $_POST['bulk'] ) ? sanitize_key( wp_unslash( $_POST['bulk'] ) ) : '';
		$ids   = isset( $_POST['ids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['ids'] ) ) : array();
		$count = Query::tables_exist() ? Query::bulk( $ids, $do ) : 0;
		$args  = $this->filter_args( $this->filters( $_POST ) );
		if ( $count ) {
			$args['done']  = 'bulk-' . $do;
			$args['count'] = $count;
		}
		wp_safe_redirect( $this->url( $args ) );
		exit;
	}

	/**
	 * Link that runs a row action.
	 *
	 * @param string $do Action (trash, restore, delete).
	 * @param int    $id Submission ID.
	 * @return string
	 */
	private function action_url( $do, $id ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => self::ACTION,
					'do'     => $do,
					'id'     => (int) $id,
				),
				admin_url( 'admin-post.php' )
			),
			self::ACTION . '_' . $do . '_' . (int) $id
		);
	}

	/**
	 * Downloads the submissions of the current filter as a CSV file.
	 */
	public function handle_export() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'openbuilder' ), 403 );
		}
		check_admin_referer( self::ACTION . '_export' );
		if ( ! Query::tables_exist() ) {
			wp_safe_redirect( $this->url() );
			exit;
		}
		Export::download( $this->filters( $_GET ) );
	}

	/**
	 * Runs trash, restore or delete, then goes back to the list.
	 */
	public function handle_action() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'openbuilder' ), 403 );
		}
		$do = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : '';
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		check_admin_referer( self::ACTION . '_' . $do . '_' . $id );

		if ( $id && Query::tables_exist() ) {
			if ( 'trash' === $do ) {
				Query::set_trash( $id, true );
			} elseif ( 'restore' === $do ) {
				Query::set_trash( $id, false );
			} elseif ( 'delete' === $do ) {
				Query::delete_submission( $id );
			}
		}
		wp_safe_redirect(
			$this->url(
				array(
					'status' => 'delete' === $do ? 'trash' : 'all',
					'done'   => $do,
				)
			)
		);
		exit;
	}

	/**
	 * Renders the screen.
	 */
	public function render() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'openbuilder' ) );
		}
		Icons::print_sprite();
		echo '<div class="ob-app"><main class="ob-page ob-submissions">';

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only screen state.
		$id = isset( $_GET['submission'] ) ? absint( $_GET['submission'] ) : 0;
		if ( isset( $_GET['done'] ) ) {
			$this->notice( sanitize_key( wp_unslash( $_GET['done'] ) ), isset( $_GET['count'] ) ? absint( $_GET['count'] ) : 0 );
		}
		// phpcs:enable

		if ( ! Query::tables_exist() ) {
			$this->head( __( 'Submissions', 'openbuilder' ), __( 'Form entries appear here once a form with "Collect submissions" receives one.', 'openbuilder' ) );
			$this->empty_state( false );
		} elseif ( $id ) {
			$this->render_single( $id );
		} else {
			$this->render_list();
		}
		echo '</main></div>';
	}

	/**
	 * The empty state of the list.
	 *
	 * @param bool $filtered Whether a filter or search is active.
	 */
	private function empty_state( $filtered ) {
		if ( $filtered ) {
			Empty_State::render(
				array(
					'icon'  => 'search',
					'title' => __( 'No submissions match your search', 'openbuilder' ),
					'text'  => __( 'Try other words or a wider range of dates.', 'openbuilder' ),
					'label' => __( 'Clear filters', 'openbuilder' ),
					'url'   => $this->url(),
				)
			);
			return;
		}
		Empty_State::render(
			array(
				'icon'  => 'form',
				'title' => __( 'No submissions yet', 'openbuilder' ),
				'text'  => __( 'Entries sent through your forms show up here once a Form widget has "Collect submissions" switched on.', 'openbuilder' ),
				'label' => __( 'Go to pages', 'openbuilder' ),
				'url'   => admin_url( 'edit.php?post_type=page' ),
			)
		);
	}

	/**
	 * Page heading.
	 *
	 * @param string $title    Title.
	 * @param string $subtitle Text under it.
	 * @param string $aside    Extra markup on the right (already escaped).
	 */
	private function head( $title, $subtitle = '', $aside = '' ) {
		echo '<div class="ob-page__head"><div><h2 class="ob-page__title">' . esc_html( $title ) . '</h2>';
		if ( '' !== $subtitle ) {
			echo '<p class="ob-muted">' . esc_html( $subtitle ) . '</p>';
		}
		echo '</div>' . $aside . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
	}

	/**
	 * Result notice after an action.
	 *
	 * @param string $done  Action that ran.
	 * @param int    $count Number of submissions of a bulk action.
	 */
	private function notice( $done, $count = 0 ) {
		$texts = array(
			'trash'   => __( 'Submission moved to the trash.', 'openbuilder' ),
			'restore' => __( 'Submission restored.', 'openbuilder' ),
			'delete'  => __( 'Submission deleted permanently.', 'openbuilder' ),
		);
		if ( $count ) {
			$bulk = array(
				/* translators: %s: number of submissions. */
				'bulk-trash'   => _n( '%s submission moved to the trash.', '%s submissions moved to the trash.', $count, 'openbuilder' ),
				/* translators: %s: number of submissions. */
				'bulk-restore' => _n( '%s submission restored.', '%s submissions restored.', $count, 'openbuilder' ),
				/* translators: %s: number of submissions. */
				'bulk-delete'  => _n( '%s submission deleted permanently.', '%s submissions deleted permanently.', $count, 'openbuilder' ),
				/* translators: %s: number of submissions. */
				'bulk-read'    => _n( '%s submission marked as read.', '%s submissions marked as read.', $count, 'openbuilder' ),
				/* translators: %s: number of submissions. */
				'bulk-unread'  => _n( '%s submission marked as unread.', '%s submissions marked as unread.', $count, 'openbuilder' ),
			);
			if ( isset( $bulk[ $done ] ) ) {
				$texts[ $done ] = sprintf( $bulk[ $done ], number_format_i18n( $count ) );
			}
		}
		if ( isset( $texts[ $done ] ) ) {
			echo '<div class="ob-notice ob-tone--mint">' . Icons::get( 'check', '', 18 ) . '<span>' . esc_html( $texts[ $done ] ) . '</span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon markup is escaped by Icons::get().
		}
	}

	/**
	 * The list with status, form and date filters, search, bulk actions and pages.
	 */
	private function render_list() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only filters.
		$filters = $this->filters( $_GET );
		$paged   = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		// phpcs:enable
		$status = $filters['status'];
		$search = $filters['search'];

		$counts = Query::count_by_status();
		$result = Query::get_submissions(
			array_merge(
				$filters,
				array(
					'page'     => $paged,
					'per_page' => self::PER_PAGE,
				)
			)
		);
		$values = Query::get_values( wp_list_pluck( $result['rows'], 'id' ) );
		$forms  = 'trash' === $status ? array() : Query::get_forms();

		$search_form  = '<form method="get" class="ob-submissions__search">';
		$search_form .= '<input type="hidden" name="page" value="' . esc_attr( self::SLUG ) . '">';
		$search_form .= '<input type="hidden" name="status" value="' . esc_attr( $status ) . '">';
		if ( $forms || '' !== $filters['form'] ) {
			$search_form .= '<label class="ob-field"><span>' . esc_html__( 'Form', 'openbuilder' ) . '</span>';
			$search_form .= '<select id="ob-submissions-form" name="form"><option value="">' . esc_html__( 'All forms', 'openbuilder' ) . '</option>';
			foreach ( $forms as $form ) {
				$search_form .= sprintf( '<option value="%1$s"%2$s>%3$s (%4$s)</option>', esc_attr( $form['key'] ), selected( $filters['form'], $form['key'], false ), esc_html( '' !== $form['name'] ? $form['name'] : $form['key'] ), esc_html( number_format_i18n( $form['count'] ) ) );
			}
			$search_form .= '</select></label>';
		}
		foreach ( array(
			'after'  => _x( 'From', 'date range start', 'openbuilder' ),
			'before' => _x( 'To', 'date range end', 'openbuilder' ),
		) as $key => $label ) {
			$search_form .= '<label class="ob-field"><span>' . esc_html( $label ) . '</span>';
			$search_form .= '<input type="date" id="ob-submissions-' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( $filters[ $key ] ) . '"></label>';
		}
		$search_form .= '<label class="ob-field ob-field--grow"><span>' . esc_html__( 'Search', 'openbuilder' ) . '</span>';
		$search_form .= '<input type="search" id="ob-submissions-search" name="s" value="' . esc_attr( $search ) . '" placeholder="' . esc_attr__( 'Search submissions', 'openbuilder' ) . '"></label>';
		$search_form .= '<button type="submit" class="ob-button ob-button--ghost">' . Icons::get( 'search', '', 16 ) . '<span>' . esc_html__( 'Search', 'openbuilder' ) . '</span></button>';
		$filtered     = '' !== $search || '' !== $filters['form'] || '' !== $filters['after'] || '' !== $filters['before'];
		if ( $filtered ) {
			$search_form .= '<a class="ob-button ob-button--ghost" href="' . esc_url( $this->url( array( 'status' => $status ) ) ) . '">' . esc_html__( 'Clear filters', 'openbuilder' ) . '</a>';
		}
		$search_form .= '</form>';

		echo '<div class="ob-submissions__toolbar">';
		echo '<ul class="ob-pills" aria-label="' . esc_attr__( 'Filter by status', 'openbuilder' ) . '">';
		foreach ( array(
			'all'   => __( 'All', 'openbuilder' ),
			'trash' => __( 'Trash', 'openbuilder' ),
		) as $key => $label ) {
			printf(
				'<li><a class="%1$s" href="%2$s"%3$s>%4$s <span class="count">(%5$s)</span></a></li>',
				$key === $status ? 'current' : '',
				esc_url( $this->url( array( 'status' => $key ) ) ),
				$key === $status ? ' aria-current="page"' : '',
				esc_html( $label ),
				esc_html( number_format_i18n( $counts[ $key ] ) )
			);
		}
		echo '</ul>' . $search_form . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.

		if ( empty( $result['rows'] ) ) {
			$this->empty_state( $filtered );
			return;
		}

		$bulk = 'trash' === $status
			? array(
				'restore' => __( 'Restore', 'openbuilder' ),
				'delete'  => __( 'Delete permanently', 'openbuilder' ),
			)
			: array(
				'trash'  => __( 'Move to trash', 'openbuilder' ),
				'read'   => __( 'Mark as read', 'openbuilder' ),
				'unread' => __( 'Mark as unread', 'openbuilder' ),
			);

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="ob-submissions__bulk" data-confirm="' . esc_attr__( 'Delete the selected submissions permanently? This cannot be undone.', 'openbuilder' ) . '">';
		echo '<input type="hidden" name="action" value="' . esc_attr( self::ACTION . '_bulk' ) . '">';
		wp_nonce_field( self::ACTION . '_bulk' );
		foreach ( $this->filter_args( $filters ) as $key => $value ) {
			echo '<input type="hidden" name="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '">';
		}
		echo '<div class="ob-submissions__bulk-bar"><label class="screen-reader-text" for="ob-submissions-bulk">' . esc_html__( 'Bulk actions', 'openbuilder' ) . '</label>';
		echo '<select id="ob-submissions-bulk" name="bulk"><option value="">' . esc_html__( 'Bulk actions', 'openbuilder' ) . '</option>';
		foreach ( $bulk as $key => $label ) {
			echo '<option value="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</option>';
		}
		echo '</select><button type="submit" class="ob-button ob-button--ghost">' . esc_html__( 'Apply', 'openbuilder' ) . '</button></div>';

		echo '<section class="ob-card ob-submissions__table"><table class="ob-table"><thead><tr>';
		echo '<th scope="col" class="ob-check"><input type="checkbox" id="ob-submissions-all" aria-label="' . esc_attr__( 'Select all', 'openbuilder' ) . '"></th>';
		foreach ( array( __( 'Main field', 'openbuilder' ), __( 'Form', 'openbuilder' ), __( 'Page', 'openbuilder' ), __( 'Date', 'openbuilder' ), __( 'Actions', 'openbuilder' ) ) as $th ) {
			echo '<th scope="col">' . esc_html( $th ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		foreach ( $result['rows'] as $row ) {
			$id   = (int) $row['id'];
			$main = '';
			foreach ( isset( $values[ $id ] ) ? $values[ $id ] : array() as $value ) {
				if ( '' === $main && '' !== (string) $value['value'] ) {
					$main = (string) $value['value'];
				}
			}
			$view = $this->url( array( 'submission' => $id ) );
			echo '<tr>';
			/* translators: %d: submission number. */
			echo '<td class="ob-check"><input type="checkbox" name="ids[]" value="' . esc_attr( $id ) . '" aria-label="' . esc_attr( sprintf( __( 'Select submission #%d', 'openbuilder' ), $id ) ) . '"></td>';
			echo '<td><a href="' . esc_url( $view ) . '"><strong>' . esc_html( '' !== $main ? wp_html_excerpt( $main, 60, '…' ) : '#' . $id ) . '</strong></a>';
			if ( empty( $row['is_read'] ) && 'trash' !== $status ) {
				echo ' <span class="ob-pill ob-pill--lemon">' . esc_html__( 'New', 'openbuilder' ) . '</span>';
			}
			echo '</td>';
			echo '<td>' . esc_html( (string) $row['form_name'] ) . '</td>';
			echo '<td>' . ( $row['referer'] ? '<a href="' . esc_url( $row['referer'] ) . '">' . esc_html( $row['referer_title'] ? $row['referer_title'] : $row['referer'] ) . '</a>' : '' ) . '</td>';
			echo '<td>' . esc_html( mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $row['created_at'] ) ) . '</td>';
			echo '<td class="ob-template__actions">' . $this->row_actions( $id, 'trash' === $status, $view ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
			echo '</tr>';
		}
		echo '</tbody></table></section></form>';

		$pages = (int) ceil( $result['total'] / self::PER_PAGE );
		if ( $pages > 1 ) {
			echo '<nav class="ob-actions" aria-label="' . esc_attr__( 'Pages', 'openbuilder' ) . '">';
			echo paginate_links( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes the links.
				array(
					'base'    => add_query_arg( 'paged', '%#%', $this->url( $this->filter_args( $filters ) ) ),
					'format'  => '',
					'current' => $paged,
					'total'   => $pages,
				)
			);
			echo '</nav>';
		}
	}

	/**
	 * Icon buttons of a row.
	 *
	 * @param int    $id       Submission ID.
	 * @param bool   $in_trash Whether it is in the trash.
	 * @param string $view     View URL.
	 * @return string
	 */
	private function row_actions( $id, $in_trash, $view ) {
		$button = function ( $url, $icon, $label, $class = '' ) {
			return sprintf( '<a class="ob-icon-button%1$s" href="%2$s" title="%3$s" aria-label="%3$s">%4$s</a>', $class, esc_url( $url ), esc_attr( $label ), Icons::get( $icon, '', 18 ) );
		};
		$out    = '' !== $view ? $button( $view, 'eye', __( 'View', 'openbuilder' ) ) : '';
		if ( $in_trash ) {
			$out .= $button( $this->action_url( 'restore', $id ), 'refresh', __( 'Restore', 'openbuilder' ) );
			$out .= $button( $this->action_url( 'delete', $id ), 'trash', __( 'Delete permanently', 'openbuilder' ), ' ob-icon-button--danger' );
		} else {
			$out .= $button( $this->action_url( 'trash', $id ), 'trash', __( 'Move to trash', 'openbuilder' ), ' ob-icon-button--danger' );
		}
		return $out;
	}

	/**
	 * One submission: values, details and action log.
	 *
	 * @param int $id Submission ID.
	 */
	private function render_single( $id ) {
		$row = Query::get_submission( $id );
		if ( ! $row ) {
			$this->head( __( 'Submission not found', 'openbuilder' ) );
			echo '<p><a class="ob-button ob-button--ghost" href="' . esc_url( $this->url() ) . '">' . esc_html__( 'Back to submissions', 'openbuilder' ) . '</a></p>';
			return;
		}
		if ( empty( $row['is_read'] ) ) {
			Query::mark_read( $id );
		}

		$labels = array();
		foreach ( Snapshots::get( (int) $row['post_id'] ) as $form ) {
			if ( isset( $form['id'], $form['fields'] ) && $form['id'] === $row['element_id'] && is_array( $form['fields'] ) ) {
				foreach ( $form['fields'] as $field ) {
					if ( isset( $field['id'] ) ) {
						$labels[ $field['id'] ] = isset( $field['label'] ) && '' !== $field['label'] ? $field['label'] : $field['id'];
					}
				}
			}
		}

		$in_trash = Query::STATUS_TRASH === $row['status'];
		$back     = '<div class="ob-sub-actions"><a class="ob-button ob-button--ghost ob-sub-actions__back" href="' . esc_url( $this->url( array( 'status' => $in_trash ? 'trash' : 'all' ) ) ) . '">' . Icons::get( 'arrow-left', '', 16 ) . '<span>' . esc_html__( 'Back', 'openbuilder' ) . '</span></a>' . $this->row_actions( $id, $in_trash, '' ) . '</div>';
		/* translators: %d: submission number. */
		$this->head( sprintf( __( 'Submission #%d', 'openbuilder' ), $id ), (string) $row['form_name'], $back );

		echo '<section class="ob-grid ob-grid--2"><article class="ob-card"><div class="ob-card__head"><span class="ob-badge-icon ob-tone--lavender">' . Icons::get( 'form', '', 20 ) . '</span><h2>' . esc_html__( 'Fields', 'openbuilder' ) . '</h2></div><table class="ob-table ob-table--fields"><tbody>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon markup is escaped by Icons::get().
		foreach ( $row['values'] as $value ) {
			$label = isset( $labels[ $value['key'] ] ) ? $labels[ $value['key'] ] : $value['key'];
			$text  = (string) $value['value'];
			// An upload field with several files holds their addresses in one list.
			$urls = preg_split( '#\s*,\s*(?=https?://)#i', $text );
			$cell = count( array_filter( $urls, 'wp_http_validate_url' ) ) === count( $urls )
				? implode(
					'<br>',
					array_map(
						static function ( $url ) {
							return '<a href="' . esc_url( $url ) . '">' . esc_html( $url ) . '</a>';
						},
						$urls
					)
				)
				: nl2br( esc_html( $text ) );
			echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td>' . $cell . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
		}
		echo '</tbody></table></article>';

		$details = array(
			__( 'Date', 'openbuilder' )       => mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $row['created_at'] ),
			__( 'Page', 'openbuilder' )       => $row['referer_title'] ? $row['referer_title'] : $row['referer'],
			__( 'User', 'openbuilder' )       => $row['user_id'] ? ( get_userdata( (int) $row['user_id'] ) ? get_userdata( (int) $row['user_id'] )->display_name : '#' . $row['user_id'] ) : __( 'Guest', 'openbuilder' ),
			__( 'IP address', 'openbuilder' ) => $row['user_ip'],
			__( 'Browser', 'openbuilder' )    => $row['user_agent'],
		);
		echo '<article class="ob-card"><div class="ob-card__head"><span class="ob-badge-icon ob-tone--sky">' . Icons::get( 'info', '', 20 ) . '</span><h2>' . esc_html__( 'Details', 'openbuilder' ) . '</h2></div><ul class="ob-feature-list">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon markup is escaped by Icons::get().
		foreach ( $details as $label => $value ) {
			if ( '' !== (string) $value ) {
				echo '<li><span>' . esc_html( $label ) . '</span><span>' . esc_html( (string) $value ) . '</span></li>';
			}
		}
		echo '</ul>';
		if ( ! empty( $row['log'] ) ) {
			echo '<h3 class="ob-sub-log__title">' . esc_html__( 'Actions', 'openbuilder' ) . '</h3><ul class="ob-sub-log">';
			foreach ( $row['log'] as $entry ) {
				$ok   = 'success' === $entry['status'];
				$tone = $ok ? 'mint' : 'rose';
				echo '<li class="ob-sub-log__item ob-sub-log__item--' . esc_attr( $ok ? 'done' : 'failed' ) . '">'
					. '<span class="ob-badge-icon ob-tone--' . esc_attr( $tone ) . '">' . Icons::get( $ok ? 'check' : 'close', '', 18 ) . '</span>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon markup is escaped by Icons::get().
					. '<span class="ob-sub-log__text"><strong>' . esc_html( $entry['action_label'] ) . '</strong>'
					. ( $entry['log'] ? '<span>' . esc_html( $entry['log'] ) . '</span>' : '' ) . '</span>'
					. '<span class="ob-status ob-tone--' . esc_attr( $tone ) . '">' . Icons::get( $ok ? 'check' : 'warning', '', 14 ) . esc_html( $ok ? __( 'Done', 'openbuilder' ) : __( 'Failed', 'openbuilder' ) ) . '</span>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon markup is escaped by Icons::get().
					. '</li>';
			}
			echo '</ul>';
		}
		echo '</article></section>';
	}
}
