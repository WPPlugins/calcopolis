<?php
/**
 * Elementor Free widget for Calcopolis embeds.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Calcopolis_Elementor_Form_Widget extends \Elementor\Widget_Base {

	public function get_name() {
		return 'calcopolis_form';
	}

	public function get_title() {
		return __( 'Calcopolis Form', 'calcopolis' );
	}

	public function get_icon() {
		return 'eicon-form-horizontal';
	}

	public function get_categories() {
		return array( 'general' );
	}

	public function get_keywords() {
		return array( 'calcopolis', 'form', 'calculator', 'embed' );
	}

	protected function register_controls() {
		$options = array( '' => __( '— Select a form —', 'calcopolis' ) );
		if ( Calcopolis_Connection::is_connected() ) {
			$result = Calcopolis_Forms_Cache::get_forms( false );
			if ( ! empty( $result['ok'] ) && ! empty( $result['forms'] ) ) {
				foreach ( $result['forms'] as $form ) {
					if ( empty( $form['is_published'] ) ) {
						continue;
					}
					$id             = $form['company_id'] . '/' . $form['hashcode'];
					$options[ $id ] = $form['name'] . ' (' . $form['hashcode'] . ')';
				}
			}
		}

		$this->start_controls_section(
			'section_form',
			array(
				'label' => __( 'List of published forms', 'calcopolis' ),
			)
		);

		if ( ! Calcopolis_Connection::is_connected() ) {
			$this->add_control(
				'reconnect_notice',
				array(
					'type'            => \Elementor\Controls_Manager::RAW_HTML,
					'raw'             => '<a href="' . esc_url( admin_url( 'admin.php?page=calcopolis' ) ) . '">' . esc_html__( 'Reconnect Calcopolis', 'calcopolis' ) . '</a>',
					'content_classes' => 'elementor-panel-alert elementor-panel-alert-danger',
				)
			);
		}

		$this->add_control(
			'form_id',
			array(
				'label'   => __( 'Form', 'calcopolis' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => $options,
				'default' => '',
			)
		);

		// Snapshot of the form title at selection time (no extra API call on preview).
		$this->add_control(
			'form_name',
			array(
				'type'    => \Elementor\Controls_Manager::HIDDEN,
				'default' => '',
			)
		);

		$this->add_control(
			'anchor_help',
			array(
				'type'            => \Elementor\Controls_Manager::RAW_HTML,
				'raw'             => '<p style="margin:0 0 8px;color:#646970;font-size:12px;line-height:1.4;">'
					. esc_html__( 'By default the form appears where you place this widget. Optionally attach it to any element on the page.', 'calcopolis' )
					. '</p>',
				'content_classes' => 'elementor-descriptor',
			)
		);

		$this->add_control(
			'anchor',
			array(
				'label'       => __( 'CSS Selector (optional)', 'calcopolis' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'placeholder' => __( 'Empty = place inline', 'calcopolis' ),
				'description' => __( 'Example: #hero or .pricing-section', 'calcopolis' ),
			)
		);

		$this->add_control(
			'position',
			array(
				'label'       => __( 'Position', 'calcopolis' ),
				'type'        => \Elementor\Controls_Manager::SELECT,
				'options'     => array(
					'before' => __( 'Before', 'calcopolis' ),
					'after'  => __( 'After', 'calcopolis' ),
				),
				'default'     => 'before',
				'description' => __( 'Used with CSS Selector: place the form before or after that element.', 'calcopolis' ),
			)
		);

		$this->add_control(
			'animation',
			array(
				'label'        => __( 'Loading animation', 'calcopolis' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'calcopolis' ),
				'label_off'    => __( 'No', 'calcopolis' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'lazy',
			array(
				'label'        => __( 'Lazy load', 'calcopolis' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'calcopolis' ),
				'label_off'    => __( 'No', 'calcopolis' ),
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$repeater = new \Elementor\Repeater();
		$repeater->add_control(
			'name',
			array(
				'label' => __( 'Variable name', 'calcopolis' ),
				'type'  => \Elementor\Controls_Manager::TEXT,
			)
		);
		$repeater->add_control(
			'value',
			array(
				'label' => __( 'Value', 'calcopolis' ),
				'type'  => \Elementor\Controls_Manager::TEXT,
			)
		);

		$this->add_control(
			'variable_overrides',
			array(
				'label'       => __( 'Variable defaults', 'calcopolis' ),
				'type'        => \Elementor\Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ name }}}',
				'condition'   => array(
					'advanced_json' => '',
				),
			)
		);

		$this->add_control(
			'advanced_json',
			array(
				'label'       => __( 'Advanced (JSON object)', 'calcopolis' ),
				'type'        => \Elementor\Controls_Manager::TEXTAREA,
				'description' => __( 'When set, this is the sole source of variable defaults.', 'calcopolis' ),
			)
		);

		$this->add_control(
			'copy_shortcode',
			array(
				'type' => \Elementor\Controls_Manager::RAW_HTML,
				'raw'  => '<p><em>' . esc_html__( 'Shortcode uses id="company_id/hashcode" from the form you select above.', 'calcopolis' ) . '</em></p>',
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$id       = isset( $settings['form_id'] ) ? $settings['form_id'] : '';

		$elementor = \Elementor\Plugin::$instance;
		$is_edit   = $elementor && isset( $elementor->editor ) && $elementor->editor->is_edit_mode();

		if ( $is_edit ) {
			$form_name = isset( $settings['form_name'] ) ? sanitize_text_field( (string) $settings['form_name'] ) : '';
			if ( $form_name === '' && $id !== '' ) {
				$form_name = self::lookup_form_name( $id );
			}
			$placeholder = self::editor_placeholder_html( $id, $form_name );
			// Already escaped inside editor_placeholder_html().
			echo $placeholder; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			$shortcode = Calcopolis_Embed_Renderer::build_shortcode(
				array(
					'id'        => $id,
					'anchor'    => isset( $settings['anchor'] ) ? $settings['anchor'] : '',
					'position'  => isset( $settings['position'] ) ? $settings['position'] : '',
					'animation' => isset( $settings['animation'] ) ? $settings['animation'] : 'yes',
					'lazy'      => isset( $settings['lazy'] ) ? $settings['lazy'] : 'no',
				)
			);
			echo '<!-- calcopolis shortcode: ' . esc_html( $shortcode ) . ' -->';
			return;
		}

		$defaults = array();
		if ( empty( $settings['advanced_json'] ) && ! empty( $settings['variable_overrides'] ) && is_array( $settings['variable_overrides'] ) ) {
			foreach ( $settings['variable_overrides'] as $row ) {
				if ( empty( $row['name'] ) ) {
					continue;
				}
				$val = isset( $row['value'] ) ? $row['value'] : '';
				if ( is_numeric( $val ) && $val !== '' ) {
					$val = $val + 0;
				}
				$defaults[ $row['name'] ] = $val;
			}
		}

		echo calcopolis_render_embed( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			array(
				'id'            => $id,
				'anchor'        => isset( $settings['anchor'] ) ? $settings['anchor'] : '',
				'position'      => isset( $settings['position'] ) ? $settings['position'] : '',
				'animation'     => isset( $settings['animation'] ) ? $settings['animation'] : 'yes',
				'lazy'          => isset( $settings['lazy'] ) ? $settings['lazy'] : 'no',
				'defaults'      => $defaults,
				'advanced_json' => isset( $settings['advanced_json'] ) ? $settings['advanced_json'] : '',
			)
		);
	}

	/**
	 * Resolve form title from the local forms cache (no forced API refresh).
	 *
	 * @param string $id company_id/hashcode.
	 * @return string
	 */
	private static function lookup_form_name( $id ) {
		$result = Calcopolis_Forms_Cache::get_forms( false );
		if ( empty( $result['ok'] ) || empty( $result['forms'] ) || ! is_array( $result['forms'] ) ) {
			return '';
		}
		foreach ( $result['forms'] as $form ) {
			if ( empty( $form['company_id'] ) || empty( $form['hashcode'] ) ) {
				continue;
			}
			$key = $form['company_id'] . '/' . $form['hashcode'];
			if ( $key === $id && ! empty( $form['name'] ) ) {
				return sanitize_text_field( (string) $form['name'] );
			}
		}
		return '';
	}

	/**
	 * Canvas placeholder for Elementor edit mode (no CDN embed / loading spinner).
	 *
	 * @param string $id        company_id/hashcode.
	 * @param string $form_name Saved form title (may be empty for older widgets).
	 * @return string
	 */
	private static function editor_placeholder_html( $id, $form_name ) {
		$id        = trim( (string) $id );
		$form_name = trim( (string) $form_name );

		if ( $id === '' ) {
			$label = __( 'No form selected', 'calcopolis' );
		} elseif ( $form_name !== '' ) {
			/* translators: 1: form id (company_id/hashcode), 2: form name */
			$label = sprintf( __( 'Calcopolis Form %1$s — %2$s', 'calcopolis' ), $id, $form_name );
		} else {
			/* translators: %s: form id (company_id/hashcode) */
			$label = sprintf( __( 'Calcopolis Form %s', 'calcopolis' ), $id );
		}

		return '<div class="calcopolis-embed-placeholder" style="padding:12px 16px;border:1px dashed #c3c4c7;background:#f6f7f7;color:#1d2327;font-size:13px;line-height:1.4;">'
			. esc_html( $label )
			. '</div>';
	}

	protected function content_template() {
		?>
		<#
		var id = settings.form_id || '';
		var formName = settings.form_name || '';
		var label;
		if ( ! id ) {
			label = '<?php echo esc_js( __( 'No form selected', 'calcopolis' ) ); ?>';
		} else if ( formName ) {
			label = '<?php
			/* translators: 1: form id (company_id/hashcode), 2: form name */
			echo esc_js( __( 'Calcopolis Form %1$s — %2$s', 'calcopolis' ) );
			?>'
				.replace( '%1$s', id )
				.replace( '%2$s', formName );
		} else {
			label = '<?php
			/* translators: %s: form id (company_id/hashcode) */
			echo esc_js( __( 'Calcopolis Form %s', 'calcopolis' ) );
			?>'.replace( '%s', id );
		}
		#>
		<div class="calcopolis-embed-placeholder" style="padding:12px 16px;border:1px dashed #c3c4c7;background:#f6f7f7;color:#1d2327;font-size:13px;line-height:1.4;">
			{{ label }}
		</div>
		<?php
	}
}
