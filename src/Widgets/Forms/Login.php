<?php
/**
 * Login widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms;

use Elementor\Controls_Manager;
use Elementor\Core\Kits\Documents\Tabs\Global_Colors;
use Elementor\Core\Kits\Documents\Tabs\Global_Typography;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress login form (posts to wp-login.php), or a "logged in as" line.
 */
class Login extends Widget_Base {

	const NAME = 'login';

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return self::NAME;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return esc_html__( 'Login', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-lock-user';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'login', 'user', 'form' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function has_widget_inner_wrapper(): bool {
		return ! \Elementor\Plugin::$instance->experiments->is_feature_active( 'e_optimized_markup' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_style_depends(): array {
		return array( 'widget-login', 'widget-form' );
	}

	/**
	 * Show/Hide switcher.
	 *
	 * @param string $id      Control ID.
	 * @param string $label   Label.
	 * @param string $on      On label.
	 * @param string $off     Off label.
	 * @param string $default Default.
	 */
	private function switcher( $id, $label, $on, $off, $default ) {
		$this->add_control(
			$id,
			array(
				'label'     => $label,
				'type'      => Controls_Manager::SWITCHER,
				'default'   => $default,
				'label_off' => $off,
				'label_on'  => $on,
			)
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$optimized = \Elementor\Plugin::$instance->experiments->is_feature_active( 'e_optimized_markup' );
		$container = $optimized ? '' : ' .elementor-widget-container';
		$show      = esc_html__( 'Show', 'openbuilder' );
		$hide      = esc_html__( 'Hide', 'openbuilder' );
		$on        = esc_html__( 'On', 'openbuilder' );
		$off       = esc_html__( 'Off', 'openbuilder' );

		$this->start_controls_section( 'section_fields_content', array( 'label' => esc_html__( 'Form fields', 'openbuilder' ) ) );
		$this->switcher( 'show_labels', esc_html__( 'Label', 'openbuilder' ), $show, $hide, 'yes' );
		$this->add_control(
			'input_size',
			array(
				'label'   => esc_html__( 'Input size', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'options' => Form::get_button_sizes(),
				'default' => 'sm',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_button_content', array( 'label' => esc_html__( 'Button', 'openbuilder' ) ) );
		$this->add_control(
			'button_text',
			array(
				'label'   => esc_html__( 'Text', 'openbuilder' ),
				'type'    => Controls_Manager::TEXT,
				'dynamic' => array( 'active' => true ),
				'ai'      => array( 'active' => false ),
				'default' => esc_html__( 'Log In', 'openbuilder' ),
			)
		);
		$this->add_control(
			'button_size',
			array(
				'label'   => esc_html__( 'Size', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'options' => Form::get_button_sizes(),
				'default' => 'sm',
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'        => esc_html__( 'Alignment', 'openbuilder' ),
				'type'         => Controls_Manager::CHOOSE,
				'options'      => array(
					'start'   => array(
						'title' => esc_html__( 'Left', 'openbuilder' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center'  => array(
						'title' => esc_html__( 'Center', 'openbuilder' ),
						'icon'  => 'eicon-text-align-center',
					),
					'end'     => array(
						'title' => esc_html__( 'Right', 'openbuilder' ),
						'icon'  => 'eicon-text-align-right',
					),
					'stretch' => array(
						'title' => esc_html__( 'Justified', 'openbuilder' ),
						'icon'  => 'eicon-text-align-justify',
					),
				),
				'prefix_class' => 'elementor%s-button-align-',
				'default'      => '',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_login_content', array( 'label' => esc_html__( 'Additional options', 'openbuilder' ) ) );
		foreach ( array(
'login'  => esc_html__( 'Redirect after login', 'openbuilder' ),
'logout' => esc_html__( 'Redirect after logout', 'openbuilder' )
) as $when => $label ) {
			$this->switcher( 'redirect_after_' . $when, $label, $on, $off, '' );
			$this->add_control(
				'login' === $when ? 'redirect_url' : 'redirect_logout_url',
				array(
					'type'        => Controls_Manager::URL,
					'show_label'  => false,
					'options'     => false,
					'description' => esc_html__( 'For security, only addresses on this site are used.', 'openbuilder' ),
					'dynamic'     => array( 'active' => true ),
					'condition'   => array( 'redirect_after_' . $when => 'yes' ),
				)
			);
		}
		$this->switcher( 'show_lost_password', esc_html__( 'Lost your password?', 'openbuilder' ), $show, $hide, 'yes' );
		if ( get_option( 'users_can_register' ) ) {
			$this->switcher( 'show_register', esc_html__( 'Register', 'openbuilder' ), $show, $hide, 'yes' );
		}
		$this->switcher( 'show_remember_me', esc_html__( 'Remember me', 'openbuilder' ), $show, $hide, 'yes' );
		$this->switcher( 'show_logged_in_message', esc_html__( 'Logged in message', 'openbuilder' ), $show, $hide, 'yes' );
		$this->add_control(
			'custom_labels',
			array(
				'label' => esc_html__( 'Custom label', 'openbuilder' ),
				'type'  => Controls_Manager::SWITCHER,
			)
		);

		$label_or_custom = array(
			'relation' => 'or',
			'terms'    => array(
				array(
					'name'     => 'show_labels',
					'operator' => '===',
					'value'    => 'yes',
				),
				array(
					'name'     => 'custom_labels',
					'operator' => '===',
					'value'    => 'yes',
				),
			),
		);
		$texts           = array(
			'user'     => array( esc_html__( 'Username label', 'openbuilder' ), esc_html__( 'Username placeholder', 'openbuilder' ), esc_html__( 'Username or Email Address', 'openbuilder' ) ),
			'password' => array( esc_html__( 'Password label', 'openbuilder' ), esc_html__( 'Password placeholder', 'openbuilder' ), esc_html__( 'Password', 'openbuilder' ) ),
		);
		foreach ( $texts as $key => $labels ) {
			$this->add_control(
				$key . '_label',
				array(
					'label'      => $labels[0],
					'type'       => Controls_Manager::TEXT,
					'dynamic'    => array( 'active' => true ),
					'ai'         => array( 'active' => false ),
					'default'    => $labels[2],
					'conditions' => $label_or_custom,
				)
			);
			$this->add_control(
				$key . '_placeholder',
				array(
					'label'     => $labels[1],
					'type'      => Controls_Manager::TEXT,
					'default'   => $labels[2],
					'condition' => array( 'custom_labels' => 'yes' ),
					'dynamic'   => array( 'active' => true ),
					'ai'        => array( 'active' => false ),
				)
			);
		}
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => esc_html__( 'Form', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'row_gap',
			array(
				'label'      => esc_html__( 'Rows gap', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem', 'custom' ),
				'default'    => array( 'size' => 10 ),
				'range'      => array(
					'px'  => array( 'max' => 60 ),
					'em'  => array( 'max' => 6 ),
					'rem' => array( 'max' => 6 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .elementor-field-group' => 'margin-bottom: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .elementor-form-fields-wrapper' => 'margin-bottom: -{{SIZE}}{{UNIT}};',
				),
			)
		);
		$this->add_control(
			'links_color',
			array(
				'label'     => esc_html__( 'Links color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .elementor-field-group > a' => 'color: {{VALUE}};' ),
				'global'    => array( 'default' => Global_Colors::COLOR_TEXT ),
			)
		);
		$this->add_control(
			'links_hover_color',
			array(
				'label'     => esc_html__( 'Links hover color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .elementor-field-group > a:hover' => 'color: {{VALUE}};' ),
				'global'    => array( 'default' => Global_Colors::COLOR_ACCENT ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_labels',
			array(
				'label'     => esc_html__( 'Label', 'openbuilder' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_labels!' => '' ),
			)
		);
		$this->add_control(
			'label_spacing',
			array(
				'label'      => esc_html__( 'Spacing', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem', 'custom' ),
				'default'    => array( 'size' => 0 ),
				'range'      => array(
					'px'  => array( 'max' => 60 ),
					'em'  => array( 'max' => 6 ),
					'rem' => array( 'max' => 6 ),
				),
				'selectors'  => array( 'body {{WRAPPER}} .elementor-field-group > label' => 'padding-bottom: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'label_color',
			array(
				'label'     => esc_html__( 'Text color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .elementor-form-fields-wrapper label' => 'color: {{VALUE}};' ),
				'global'    => array( 'default' => Global_Colors::COLOR_TEXT ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'label_typography',
				'selector' => '{{WRAPPER}} .elementor-form-fields-wrapper label',
				'global'   => array( 'default' => Global_Typography::TYPOGRAPHY_TEXT ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_field_style',
			array(
				'label' => esc_html__( 'Fields', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Form::add_field_style_controls( $this );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_button_style',
			array(
				'label' => esc_html__( 'Button', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->start_controls_tabs( 'tabs_button_style' );

		$this->start_controls_tab( 'tab_button_normal', array( 'label' => esc_html__( 'Normal', 'openbuilder' ) ) );
		$this->add_control(
			'button_text_color',
			array(
				'label'     => esc_html__( 'Text color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array( '{{WRAPPER}} .elementor-button' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'button_typography',
				'global'   => array( 'default' => Global_Typography::TYPOGRAPHY_ACCENT ),
				'selector' => '{{WRAPPER}} .elementor-button',
			)
		);
		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'           => 'button_background',
				'types'          => array( 'classic', 'gradient' ),
				'exclude'        => array( 'image' ),
				'selector'       => '{{WRAPPER}} .elementor-button',
				'fields_options' => array(
					'background' => array( 'default' => 'classic' ),
					'color'      => array( 'global' => array( 'default' => Global_Colors::COLOR_ACCENT ) ),
				),
			)
		);
		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'button_border',
				'selector'  => '{{WRAPPER}} .elementor-button',
				'separator' => 'before',
			)
		);
		foreach ( array(
'button_border_radius' => array( esc_html__( 'Border radius', 'openbuilder' ), 'border-radius' ),
'button_text_padding'  => array( esc_html__( 'Text padding', 'openbuilder' ), 'padding' )
) as $id => $info ) {
			$this->add_control(
				$id,
				array(
					'label'      => $info[0],
					'type'       => Controls_Manager::DIMENSIONS,
					'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
					'selectors'  => array( '{{WRAPPER}} .elementor-button' => $info[1] . ': {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
				)
			);
		}
		$this->end_controls_tab();

		$this->start_controls_tab( 'tab_button_hover', array( 'label' => esc_html__( 'Hover', 'openbuilder' ) ) );
		$this->add_control(
			'button_hover_color',
			array(
				'label'     => esc_html__( 'Text color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .elementor-button:hover' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'           => 'button_background_hover',
				'types'          => array( 'classic', 'gradient' ),
				'exclude'        => array( 'image' ),
				'selector'       => '{{WRAPPER}} .elementor-button:hover',
				'fields_options' => array( 'background' => array( 'default' => 'classic' ) ),
			)
		);
		$this->add_control(
			'button_hover_border_color',
			array(
				'label'     => esc_html__( 'Border color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .elementor-button:hover' => 'border-color: {{VALUE}};' ),
				'condition' => array( 'button_border_border!' => '' ),
			)
		);
		$this->add_control(
			'button_hover_animation',
			array(
				'label' => esc_html__( 'Animation', 'openbuilder' ),
				'type'  => Controls_Manager::HOVER_ANIMATION,
			)
		);
		$this->add_control(
			'button_hover_transition_duration',
			array(
				'label'      => esc_html__( 'Transition duration', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 's', 'ms', 'custom' ),
				'default'    => array( 'unit' => 'ms' ),
				'selectors'  => array( '{{WRAPPER}} .elementor-button' => 'transition-duration: {{SIZE}}{{UNIT}}' ),
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();
		$this->end_controls_section();

		$message   = '{{WRAPPER}}' . $container . ' .elementor-login__logged-in-message';
		$condition = array( 'show_logged_in_message' => 'yes' );
		$this->start_controls_section(
			'section_style_message',
			array(
				'label'     => esc_html__( 'Logged in message', 'openbuilder' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => $condition,
			)
		);
		$this->add_control(
			'message_color',
			array(
				'label'     => esc_html__( 'Text color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $message => 'color: {{VALUE}};' ),
				'global'    => array( 'default' => Global_Colors::COLOR_TEXT ),
				'condition' => $condition,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'message_typography',
				'selector'  => $message,
				'global'    => array( 'default' => Global_Typography::TYPOGRAPHY_TEXT ),
				'condition' => $condition,
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Field, label and button attributes.
	 *
	 * @param array $settings Settings.
	 */
	private function add_field_attributes( $settings ) {
		if ( ! empty( $settings['button_size'] ) ) {
			$this->add_render_attribute( 'button', 'class', 'elementor-size-' . $settings['button_size'] );
		}
		if ( $settings['button_hover_animation'] ) {
			$this->add_render_attribute( 'button', 'class', 'elementor-animation-' . $settings['button_hover_animation'] );
		}

		$id = $this->get_id();
		$this->add_render_attribute(
			array(
				'wrapper'        => array( 'class' => array( 'elementor-form-fields-wrapper' ) ),
				'field-group'    => array( 'class' => array( 'elementor-field-type-text', 'elementor-field-group', 'elementor-column', 'elementor-col-100' ) ),
				'submit-group'   => array( 'class' => array( 'elementor-field-group', 'elementor-column', 'elementor-field-type-submit', 'elementor-col-100' ) ),
				'button'         => array(
					'class' => array( 'elementor-button' ),
					'name'  => 'wp-submit',
				),
				'user_label'     => array(
					'for'   => 'user-' . $id,
					'class' => 'elementor-field-label',
				),
				'user_input'     => array(
					'size'        => '1',
					'type'        => 'text',
					'name'        => 'log',
					'id'          => 'user-' . $id,
					'placeholder' => $settings['user_placeholder'],
					'class'       => array( 'elementor-field', 'elementor-field-textual', 'elementor-size-' . $settings['input_size'] ),
				),
				'password_label' => array(
					'for'   => 'password-' . $id,
					'class' => 'elementor-field-label',
				),
				'password_input' => array(
					'size'        => '1',
					'type'        => 'password',
					'name'        => 'pwd',
					'id'          => 'password-' . $id,
					'placeholder' => $settings['password_placeholder'],
					'class'       => array( 'elementor-field', 'elementor-field-textual', 'elementor-size-' . $settings['input_size'] ),
				),
			)
		);

		if ( ! $settings['show_labels'] ) {
			$this->add_render_attribute( 'user_label', 'class', 'elementor-screen-only' );
			$this->add_render_attribute( 'password_label', 'class', 'elementor-screen-only' );
		}

		$this->add_render_attribute( 'field-group', 'class', 'elementor-field-required' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render() {
		$settings        = $this->get_settings_for_display();
		$current_url     = remove_query_arg( 'fake_arg' );
		$redirect_url    = $current_url;
		$logout_redirect = $current_url;

		if ( 'yes' === $settings['redirect_after_login'] && ! empty( $settings['redirect_url']['url'] ) ) {
			$redirect_url = $settings['redirect_url']['url'];
		}
		if ( 'yes' === $settings['redirect_after_logout'] && ! empty( $settings['redirect_logout_url']['url'] ) ) {
			$logout_redirect = $settings['redirect_logout_url']['url'];
		}

		if ( is_user_logged_in() && ! \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			if ( 'yes' === $settings['show_logged_in_message'] ) {
				$user = wp_get_current_user();
				echo '<div class="elementor-login elementor-login__logged-in-message">' . sprintf(
					/* translators: 1: user name, 2: link start, 3: link end. */
					esc_html__( 'You are Logged in as %1$s (%2$sLogout%3$s)', 'openbuilder' ),
					wp_kses_post( $user->display_name ),
					'<a href="' . esc_url( wp_logout_url( $logout_redirect ) ) . '" target="_blank">',
					'</a>'
				) . '</div>';
			}
			return;
		}

		$this->add_field_attributes( $settings );
		$show_lost     = 'yes' === $settings['show_lost_password'];
		$show_register = get_option( 'users_can_register' ) && isset( $settings['show_register'] ) && 'yes' === $settings['show_register'];
		?>
		<form class="elementor-login elementor-form" method="post" action="<?php echo esc_url( site_url( 'wp-login.php', 'login_post' ) ); ?>" aria-label="<?php echo esc_attr__( 'Login form', 'openbuilder' ); ?>">
			<input type="hidden" name="redirect_to" value="<?php echo esc_attr( $redirect_url ); ?>">
			<div <?php $this->print_render_attribute_string( 'wrapper' ); ?>>
				<div <?php $this->print_render_attribute_string( 'field-group' ); ?>>
					<label <?php $this->print_render_attribute_string( 'user_label' ); ?>><?php echo wp_kses_post( $settings['user_label'] ); ?></label>
					<input <?php $this->print_render_attribute_string( 'user_input' ); ?>>
				</div>
				<div <?php $this->print_render_attribute_string( 'field-group' ); ?>>
					<label <?php $this->print_render_attribute_string( 'password_label' ); ?>><?php echo wp_kses_post( $settings['password_label'] ); ?></label>
					<input <?php $this->print_render_attribute_string( 'password_input' ); ?>>
				</div>

				<?php if ( 'yes' === $settings['show_remember_me'] ) : ?>
					<div class="elementor-field-type-checkbox elementor-field-group elementor-column elementor-col-100 elementor-remember-me">
						<label for="elementor-login-remember-me">
							<input type="checkbox" id="elementor-login-remember-me" name="rememberme" value="forever">
							<?php echo esc_html__( 'Remember Me', 'openbuilder' ); ?>
						</label>
					</div>
				<?php endif; ?>

				<div <?php $this->print_render_attribute_string( 'submit-group' ); ?>>
					<button type="submit" <?php $this->print_render_attribute_string( 'button' ); ?>>
							<?php if ( ! empty( $settings['button_text'] ) ) : ?>
								<span class="elementor-button-text"><?php echo wp_kses_post( $settings['button_text'] ); ?></span>
							<?php endif; ?>
					</button>
				</div>

				<?php if ( $show_lost || $show_register ) : ?>
					<div class="elementor-field-group elementor-column elementor-col-100">
						<?php if ( $show_lost ) : ?>
							<a class="elementor-lost-password" href="<?php echo esc_url_raw( wp_lostpassword_url( $redirect_url ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- esc_url_raw strips quotes and unsafe characters. ?>">
								<?php echo esc_html__( 'Lost your password?', 'openbuilder' ); ?>
							</a>
						<?php endif; ?>

						<?php if ( $show_register ) : ?>
							<?php if ( $show_lost ) : ?>
								<span class="elementor-login-separator"> | </span>
							<?php endif; ?>
							<a class="elementor-register" href="<?php echo esc_url_raw( wp_registration_url() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- esc_url_raw strips quotes and unsafe characters. ?>">
								<?php echo esc_html__( 'Register', 'openbuilder' ); ?>
							</a>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</div>
		</form>
		<?php
	}
}
