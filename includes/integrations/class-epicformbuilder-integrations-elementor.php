<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Core\Kits\Documents\Tabs\Global_Colors;
use Elementor\Core\Kits\Documents\Tabs\Global_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;

/**
 * Class Epicformbuilder_Integrations_Elementor
 *
 * This class defines a custom Elementor widget for the Epic Forms Builder plugin.
 * It extends the base Widget_Base class provided by Elementor and implements
 * various methods to define the widget's properties, controls, and rendering logic.
 *
 * A classic (Widget_Base) widget, not an Atomic element. Tested with
 * Elementor 3.32 and with Elementor 4.3 with the Atomic editor (Editor V4) on:
 * placing it (also inside the Atomic Div block / Flexbox), the canvas form
 * picker, the panel's Content and Style tabs with live preview, Global
 * Colors / Fonts, responsive values, undo / redo, publishing and the
 * published page. In an Atomic Flexbox (a row by default) a classic widget is
 * as wide as its content: Advanced > Layout > Width "Full Width" or
 * Size "Grow" makes the form fill the row.
 *
 * @since 1.0.0
 */
class Epicformbuilder_Integrations_Elementor extends Widget_Base {
	/**
	 * The widget's form root, where the form reads its CSS custom properties.
	 */
	const ROOT = '{{WRAPPER}} .epicforms';

	/**
	 * The form box.
	 */
	const FORM = self::ROOT . ' form';

	/**
	 * Boxes a visitor types into or picks from.
	 */
	const FIELDS = self::FORM . ' :is(input[type="text"], textarea, .tw-select__control)';

	/**
	 * The same boxes while they have the focus.
	 */
	const FIELDS_FOCUSED = self::FORM . ' :is(input[type="text"]:focus, textarea:focus, .tw-select__control--is-focused, .Paragraph > div:focus-within)';

	/**
	 * Text a visitor types or picks: the boxes, drop-down options, rich text
	 * and the words next to each checkbox / radio button.
	 */
	const FIELD_TEXT = self::FORM . ' :is(input[type="text"], textarea, .tw-select__control, .tw-select__menu, .ql-editor, [role="group"] label > span, [role="radiogroup"] label > span, .Confirm > label > span)';

	/**
	 * Submit and add-on buttons such as a multi-step form's Back / Next.
	 */
	const BUTTONS = self::FORM . ' :is(input[type="submit"], input[type="button"])';

	/**
	 * Whether the editor panel's style and script are hooked (once per request).
	 *
	 * @var bool
	 */
	private static $editor_hooked = false;

	/**
	 * Constructor method for the Epicformbuilder_Integrations_Elementor class.
	 *
	 * This constructor registers the necessary scripts and styles for the Elementor widget.
	 *
	 * @since 1.0.0
	 *
	 * @param array $data Optional. Widget data. Default is an empty array.
	 * @param mixed $args Optional. Additional arguments. Default is null.
	 */
	public function __construct( $data = [], $args = null ) {
		parent::__construct( $data, $args );

		// Elementor loads widget assets via classic script handles (get_script_depends),
		// which cannot reference an ES module. So the Elementor widget uses its own IIFE
		// bundle (dist/elementor.iife.js), like the Gutenberg block, while the shortcode
		// and public paths stay ESM. The bundle self-injects its CSS; the public stylesheet
		// is also registered for get_style_depends().
		// Note: do NOT depend on 'elementor-frontend' here — it is not always
		// registered when the widget enqueues (which raises a "dependencies that are
		// not registered" notice). The frontend path initializes on DOMContentLoaded
		// and only reads window.elementorFrontend (already present in the editor
		// preview) as an optional global, so a hard dependency is unnecessary.
		wp_register_script(
			'epicforms-elementor-client',
			EPICFORMS_URL . 'dist/elementor.iife.js',
			[ 'wp-api', 'wp-element', 'jquery' ],
			EPICFORMS_VERSION,
			true
		);
		if ( ! wp_style_is( 'epicforms-public-css', 'registered' ) ) {
			wp_register_style(
				'epicforms-public-css',
				EPICFORMS_URL . 'dist/public.css',
				[],
				EPICFORMS_VERSION
			);
		}

		// Elementor builds a widget object per element: hook the panel assets once.
		if ( self::$editor_hooked ) {
			return;
		}
		self::$editor_hooked = true;

		add_action(
			'elementor/editor/after_enqueue_styles',
			function () {
				$logo_url = esc_url( EPICFORMS_URL . 'assets/logo-red-28.svg' );
				wp_add_inline_style(
					'elementor-editor',
					'.elementor-panel .elementor-element .icon i.epicforms-logo-red-28::before {'
					. "content: '';"
					. 'display: inline-block;'
					. 'width: 28px;'
					. 'height: 28px;'
					. "background: url('" . $logo_url . "') no-repeat center center / contain;"
					. '}'
					. '.elementor-panel .epicforms-elementor-link { display: inline-flex; align-items: center; gap: 4px; font-weight: 500; }'
				);
			}
		);
		add_action(
			'elementor/editor/after_enqueue_scripts',
			function () {
				wp_add_inline_script( 'elementor-editor', self::panel_script() );
			}
		);
	}

	/**
	 * Get a list of script handles that the widget depends on.
	 *
	 * @since 1.0.0
	 *
	 * @return array An array of script handles that the widget depends on.
	 */
	public function get_script_depends() {
		return [ 'epicforms-elementor-client' ];
	}

	/**
	 * Get a list of style handles that the widget depends on.
	 *
	 * @since 1.0.0
	 *
	 * @return array An array of style handles that the widget depends on.
	 */
	public function get_style_depends(): array {
		return [ 'epicforms-public-css' ];
	}

	/**
	 * Retrieve the widget name.
	 *
	 * @return string The widget name.
	 */
	public function get_name(): string {
		return 'epicforms';
	}

	/**
	 * Retrieve the widget title.
	 *
	 * @return string The widget title.
	 */
	public function get_title(): string {
		return esc_html__( 'Epic Forms', 'epicforms' );
	}

	/**
	 * Retrieve the widget icon.
	 *
	 * @return string The widget icon.
	 */
	public function get_icon(): string {
		return 'epicforms-logo-red-28';
	}

	/**
	 * Retrieve the list of categories the widget belongs to.
	 *
	 * Used to determine where to display the widget in the editor.
	 *
	 * Note that currently Elementor supports only one category.
	 * When multiple categories passed, Elementor uses the first one.
	 *
	 * @return array The list of categories.
	 */
	public function get_categories(): array {
		return [ 'general' ];
	}

	/**
	 * Retrieve the list of keywords the widget belongs to.
	 *
	 * @return array The list of keywords.
	 */
	public function get_keywords(): array {
		/** This filter is documented in docs/hooks.md */
		$keywords = (array) apply_filters( 'epicforms_search_keywords', [ 'epic', 'form', 'forms', 'contact', 'lead', 'redirect', 'thank you page', 'captcha', 'recaptcha', 'spam protection', 'file upload', 'upload', 'attachment' ] );

		return array_values( array_unique( array_map( 'strval', $keywords ) ) );
	}

	/**
	 * Indicates whether the widget has inner wrapper.
	 *
	 * @return bool False because the widget does not have an inner wrapper.
	 */
	public function has_widget_inner_wrapper(): bool {
		return false;
	}

	/**
	 * Register the widget controls.
	 *
	 * Style controls set the form's CSS custom properties on the widget's
	 * `.epicforms` root where the form already reads one (colours, sizes the
	 * fields' inner parts share), and plain properties on the rendered element
	 * otherwise (typography, padding, borders). Selectors reach the React-rendered
	 * form directly: it renders in the page, with no shadow DOM or iframe.
	 */
	protected function register_controls(): void {
		// Content Tab.
		$this->form_settings();

		// Style Tab.
		$this->form_styles();
		$this->label_styles();
		$this->field_styles();
		$this->hint_styles();
		$this->button_styles();
		$this->heading_styles();
		$this->text_styles();
		$this->message_styles();
	}

	/**
	 * Adds a section in the content tab of the Elementor editor to select a form to display.
	 *
	 * @return void
	 */
	private function form_settings() {
		$this->start_controls_section(
			'form_settings',
			[
				'label' => __( 'Pick a Form', 'epicforms' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			]
		);
		$this->add_control(
			'form_id',
			[
				'label'   => __( 'Form to display', 'epicforms' ),
				'type'    => Controls_Manager::SELECT,
				'options' => $this->get_forms(),
				'default' => '',
			]
		);

		// The form editor is an admin page: only people who can open it get the links.
		if ( current_user_can( 'manage_options' ) ) {
			$this->add_control(
				'form_edit_link',
				[
					'type'      => Controls_Manager::RAW_HTML,
					'raw'       => self::panel_link( self::editor_url( '' ), __( 'Edit form', 'epicforms' ), true ),
					'condition' => [ 'form_id!' => '' ],
				]
			);
			$this->add_control(
				'form_create_link',
				[
					'type'            => Controls_Manager::RAW_HTML,
					'raw'             => self::panel_link( admin_url( 'admin.php?page=epicforms#/templates' ), __( 'Create new form', 'epicforms' ), false ),
					'content_classes' => 'elementor-descriptor',
				]
			);
			$this->add_control(
				'form_links_note',
				[
					'type'            => Controls_Manager::RAW_HTML,
					'raw'             => esc_html__( 'Opens Epic Forms in a new tab. A new form shows up in this list once it is published and you reload this page.', 'epicforms' ),
					'content_classes' => 'elementor-descriptor',
				]
			);
		}

		$this->end_controls_section();
	}

	/**
	 * Style tab: the form box, its spacing between fields and its border.
	 *
	 * @return void
	 */
	private function form_styles(): void {
		$this->start_controls_section(
			'form_styles',
			[
				'label' => esc_html__( 'Form', 'epicforms' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'formColumnGap',
			[
				'label'       => esc_html__( 'Columns Gap', 'epicforms' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => [ 'px', 'em', 'rem', 'custom' ],
				'range'       => [ 'px' => [ 'max' => 60 ] ],
				'selectors'   => [ self::ROOT => '--column-gap: {{SIZE}}{{UNIT}};' ],
				'description' => esc_html__( 'Space between fields side by side. It stays within one twelfth of the form\'s width.', 'epicforms' ),
			]
		);

		$this->add_responsive_control(
			'formRowGap',
			[
				'label'      => esc_html__( 'Rows Gap', 'epicforms' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'range'      => [ 'px' => [ 'max' => 80 ] ],
				'selectors'  => [ self::ROOT => '--row-gap: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'formPadding',
			[
				'label'      => esc_html__( 'Padding', 'epicforms' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', 'rem', '%', 'custom' ],
				'selectors'  => [ self::FORM => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
				'separator'  => 'before',
			]
		);

		$this->add_control(
			'blockBackgroundColor',
			[
				'label'     => esc_html__( 'Background Color', 'epicforms' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ self::ROOT => '--block-background-color: {{VALUE}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'      => 'formBorder',
				'selector'  => self::FORM,
				'separator' => 'before',
			]
		);

		$this->add_responsive_control(
			'formBorderRadius',
			[
				'label'      => esc_html__( 'Border Radius', 'epicforms' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', 'rem', '%', 'custom' ],
				'selectors'  => [ self::FORM => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'formShadow',
				'selector' => self::FORM,
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style tab: field labels.
	 *
	 * @return void
	 */
	private function label_styles(): void {
		$this->start_controls_section(
			'label_styles',
			[
				'label' => esc_html__( 'Labels', 'epicforms' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->typography( 'labelTypography', self::ROOT . ' .epicforms-label', Global_Typography::TYPOGRAPHY_TEXT );

		$this->add_control(
			'labelColor',
			[
				'label'     => esc_html__( 'Color', 'epicforms' ),
				'type'      => Controls_Manager::COLOR,
				'global'    => [ 'default' => Global_Colors::COLOR_TEXT ],
				'selectors' => [ self::ROOT => '--label-text-color: {{VALUE}};' ],
			]
		);

		$this->add_responsive_control(
			'labelSpacing',
			[
				'label'      => esc_html__( 'Spacing', 'epicforms' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'range'      => [ 'px' => [ 'max' => 60 ] ],
				'selectors'  => [ self::ROOT . ' .epicforms-label' => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style tab: the fields (text inputs, text areas, drop-downs, choices),
	 * with their Normal, Focus and Error states.
	 *
	 * @return void
	 */
	private function field_styles(): void {
		$this->start_controls_section(
			'field_styles',
			[
				'label' => esc_html__( 'Fields', 'epicforms' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		// Every field part (inputs, drop-down options, date picker days...) reads
		// --font-size, so the size goes there; the rest styles the fields' text.
		$this->typography( 'fieldTypography', self::FIELD_TEXT, Global_Typography::TYPOGRAPHY_TEXT, '--font-size' );

		$this->add_responsive_control(
			'fieldPadding',
			[
				'label'      => esc_html__( 'Padding', 'epicforms' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'selectors'  => [ self::FIELDS => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
			]
		);

		$this->add_control(
			'inputBorderStyle',
			[
				'label'     => esc_html__( 'Border Type', 'epicforms' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => [
					''       => esc_html__( 'Default', 'epicforms' ),
					'none'   => esc_html__( 'None', 'epicforms' ),
					'solid'  => esc_html__( 'Solid', 'epicforms' ),
					'dashed' => esc_html__( 'Dashed', 'epicforms' ),
					'dotted' => esc_html__( 'Dotted', 'epicforms' ),
				],
				'default'   => '',
				'selectors' => [ self::ROOT => '--input-border-style: {{VALUE}};' ],
				'separator' => 'before',
			]
		);

		$this->add_responsive_control(
			'fieldBorderWidth',
			[
				'label'      => esc_html__( 'Border Width', 'epicforms' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'max' => 10 ] ],
				'selectors'  => [ self::ROOT => '--input-border-width: {{SIZE}}{{UNIT}};' ],
				'condition'  => [ 'inputBorderStyle!' => 'none' ],
			]
		);

		$this->add_responsive_control(
			'fieldBorderRadius',
			[
				'label'      => esc_html__( 'Border Radius', 'epicforms' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem' ],
				'range'      => [ 'px' => [ 'max' => 50 ] ],
				'selectors'  => [ self::ROOT => '--input-border-radius: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->start_controls_tabs( 'fieldStates', [ 'separator' => 'before' ] );

		$this->start_controls_tab( 'fieldNormal', [ 'label' => esc_html__( 'Normal', 'epicforms' ) ] );
		$this->add_control(
			'inputTextColor',
			[
				'label'     => esc_html__( 'Text Color', 'epicforms' ),
				'type'      => Controls_Manager::COLOR,
				'global'    => [ 'default' => Global_Colors::COLOR_TEXT ],
				'selectors' => [ self::ROOT => '--input-text-color: {{VALUE}};' ],
			]
		);
		$this->add_control(
			'inputPlaceholderColor',
			[
				'label'     => esc_html__( 'Placeholder Color', 'epicforms' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ self::ROOT => '--input-placeholder-color: {{VALUE}};' ],
			]
		);
		$this->add_control(
			'inputBackgroundColor',
			[
				'label'     => esc_html__( 'Background Color', 'epicforms' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ self::ROOT => '--input-background-color: {{VALUE}};' ],
			]
		);
		$this->add_control(
			'inputBorderColor',
			[
				'label'     => esc_html__( 'Border Color', 'epicforms' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ self::ROOT => '--input-border-color: {{VALUE}};' ],
			]
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'fieldFocus', [ 'label' => esc_html__( 'Focus', 'epicforms' ) ] );
		$this->add_control(
			'fieldFocusBackgroundColor',
			[
				'label'     => esc_html__( 'Background Color', 'epicforms' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ self::ROOT => '--input-focus-background-color: {{VALUE}};' ],
			]
		);
		$this->add_control(
			'fieldFocusBorderColor',
			[
				'label'     => esc_html__( 'Border Color', 'epicforms' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ self::ROOT => '--input-focus-border-color: {{VALUE}};' ],
			]
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'fieldFocusShadow',
				'selector' => self::FIELDS_FOCUSED,
			]
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'fieldError', [ 'label' => esc_html__( 'Error', 'epicforms' ) ] );
		$this->add_control(
			'fieldErrorBackgroundColor',
			[
				'label'     => esc_html__( 'Background Color', 'epicforms' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ self::ROOT => '--input-error-background-color: {{VALUE}};' ],
			]
		);
		$this->add_control(
			'fieldErrorBorderColor',
			[
				'label'     => esc_html__( 'Border Color', 'epicforms' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ self::ROOT => '--input-error-border-color: {{VALUE}};' ],
			]
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/**
	 * Style tab: help text under a field.
	 *
	 * @return void
	 */
	private function hint_styles(): void {
		$this->start_controls_section(
			'hint_styles',
			[
				'label' => esc_html__( 'Help Text', 'epicforms' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->typography( 'hintTypography', self::ROOT . ' .epicforms-hint', Global_Typography::TYPOGRAPHY_TEXT );

		$this->add_control(
			'hintColor',
			[
				'label'     => esc_html__( 'Color', 'epicforms' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ self::ROOT => '--hint-text-color: {{VALUE}};' ],
			]
		);

		$this->add_responsive_control(
			'hintSpacing',
			[
				'label'      => esc_html__( 'Spacing', 'epicforms' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'range'      => [ 'px' => [ 'max' => 60 ] ],
				'selectors'  => [ self::ROOT . ' :is(.epicforms-hint, .field-error)' => 'margin-top: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style tab: the Submit button and other form buttons (an add-on's Back /
	 * Next), with Normal, Hover and Focus states.
	 *
	 * @return void
	 */
	private function button_styles(): void {
		$this->start_controls_section(
			'button_styles',
			[
				'label' => esc_html__( 'Buttons', 'epicforms' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->typography( 'buttonTypography', self::BUTTONS, Global_Typography::TYPOGRAPHY_ACCENT );

		$this->add_responsive_control(
			'buttonAlign',
			[
				'label'                => esc_html__( 'Alignment', 'epicforms' ),
				'type'                 => Controls_Manager::CHOOSE,
				'options'              => [
					'start'   => [
						'title' => esc_html__( 'Start', 'epicforms' ),
						'icon'  => 'eicon-h-align-left',
					],
					'center'  => [
						'title' => esc_html__( 'Center', 'epicforms' ),
						'icon'  => 'eicon-h-align-center',
					],
					'end'     => [
						'title' => esc_html__( 'End', 'epicforms' ),
						'icon'  => 'eicon-h-align-right',
					],
					'stretch' => [
						'title' => esc_html__( 'Full Width', 'epicforms' ),
						'icon'  => 'eicon-h-align-stretch',
					],
				],
				'selectors_dictionary' => [
					'start'   => 'flex-start',
					'center'  => 'center',
					'end'     => 'flex-end',
					'stretch' => 'stretch',
				],
				'selectors'            => [ self::ROOT => '--button-align: {{VALUE}};' ],
				'description'          => esc_html__( 'Applies to the Submit button.', 'epicforms' ),
			]
		);

		$this->add_responsive_control(
			'buttonPadding',
			[
				'label'      => esc_html__( 'Padding', 'epicforms' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'selectors'  => [ self::BUTTONS => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'      => 'buttonBorder',
				'selector'  => self::BUTTONS,
				'separator' => 'before',
			]
		);

		$this->add_responsive_control(
			'buttonRadius',
			[
				'label'      => esc_html__( 'Border Radius', 'epicforms' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', 'rem', '%', 'custom' ],
				'selectors'  => [ self::BUTTONS => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
			]
		);

		$this->start_controls_tabs( 'buttonStates', [ 'separator' => 'before' ] );

		$this->start_controls_tab( 'buttonNormal', [ 'label' => esc_html__( 'Normal', 'epicforms' ) ] );
		$this->add_control(
			'buttonTextColor',
			[
				'label'     => esc_html__( 'Text Color', 'epicforms' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ self::ROOT => '--button-text-color: {{VALUE}};' ],
			]
		);
		$this->add_control(
			'buttonBackgroundColor',
			[
				'label'     => esc_html__( 'Background Color', 'epicforms' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ self::ROOT => '--button-background-color: {{VALUE}};' ],
			]
		);
		$this->end_controls_tab();

		foreach ( [
			'Hover' => [ esc_html__( 'Hover', 'epicforms' ), ':hover' ],
			'Focus' => [ esc_html__( 'Focus', 'epicforms' ), ':focus-visible' ],
		] as $state => [ $label, $pseudo ] ) {
			$selector = self::BUTTONS . $pseudo;

			$this->start_controls_tab( 'button' . $state, [ 'label' => $label ] );
			$this->add_control(
				'button' . $state . 'TextColor',
				[
					'label'     => esc_html__( 'Text Color', 'epicforms' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => [ $selector => 'color: {{VALUE}};' ],
				]
			);
			$this->add_control(
				'button' . $state . 'BackgroundColor',
				[
					'label'     => esc_html__( 'Background Color', 'epicforms' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => [ $selector => 'background-color: {{VALUE}};' ],
				]
			);
			$this->add_control(
				'button' . $state . 'BorderColor',
				[
					'label'     => esc_html__( 'Border Color', 'epicforms' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => [ $selector => 'border-color: {{VALUE}};' ],
					'condition' => [ 'buttonBorder_border!' => 'none' ],
				]
			);
			$this->end_controls_tab();
		}

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/**
	 * Style tab: the Title and Subtitle fields.
	 *
	 * @return void
	 */
	private function heading_styles(): void {
		$this->start_controls_section(
			'heading_styles',
			[
				'label' => esc_html__( 'Title and Subtitle', 'epicforms' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'titleHeading',
			[
				'label' => esc_html__( 'Title', 'epicforms' ),
				'type'  => Controls_Manager::HEADING,
			]
		);
		$this->typography( 'titleTypography', self::ROOT . ' .Title > h2', Global_Typography::TYPOGRAPHY_PRIMARY );
		$this->add_control(
			'titleColor',
			[
				'label'     => esc_html__( 'Color', 'epicforms' ),
				'type'      => Controls_Manager::COLOR,
				'global'    => [ 'default' => Global_Colors::COLOR_PRIMARY ],
				'selectors' => [ self::ROOT => '--title-text-color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'subtitleHeading',
			[
				'label'     => esc_html__( 'Subtitle', 'epicforms' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);
		$this->typography( 'subtitleTypography', self::ROOT . ' .Subtitle > h3', Global_Typography::TYPOGRAPHY_SECONDARY );
		$this->add_control(
			'subtitleColor',
			[
				'label'     => esc_html__( 'Color', 'epicforms' ),
				'type'      => Controls_Manager::COLOR,
				'global'    => [ 'default' => Global_Colors::COLOR_SECONDARY ],
				'selectors' => [ self::ROOT => '--subtitle-text-color: {{VALUE}};' ],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style tab: Text blocks and the Consent field's legal text.
	 *
	 * @return void
	 */
	private function text_styles(): void {
		$this->start_controls_section(
			'text_styles',
			[
				'label' => esc_html__( 'Text Blocks', 'epicforms' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->typography( 'textTypography', self::ROOT . ' :is(.FreeText, .Confirm) > div', Global_Typography::TYPOGRAPHY_TEXT );

		$this->add_control(
			'textColor',
			[
				'label'     => esc_html__( 'Color', 'epicforms' ),
				'type'      => Controls_Manager::COLOR,
				'global'    => [ 'default' => Global_Colors::COLOR_TEXT ],
				'selectors' => [ self::ROOT => '--text-color: {{VALUE}};' ],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style tab: field error messages and the success / failure / sending messages.
	 *
	 * @return void
	 */
	private function message_styles(): void {
		$this->start_controls_section(
			'message_styles',
			[
				'label' => esc_html__( 'Messages', 'epicforms' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->typography( 'messageTypography', self::ROOT . ' :is(.field-error, .SuccessMessage > span, .FailureMessage > span, .ProcessingMessage > span)', Global_Typography::TYPOGRAPHY_TEXT );

		$this->add_control(
			'successColor',
			[
				'label'     => esc_html__( 'Success Message Color', 'epicforms' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ self::ROOT => '--success-text-color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'errorColor',
			[
				'label'     => esc_html__( 'Error Message Color', 'epicforms' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ self::ROOT => '--error-text-color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'messageBackgroundColor',
			[
				'label'     => esc_html__( 'Message Background Color', 'epicforms' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ self::ROOT => '--message-background-color: {{VALUE}};' ],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Adds a Typography group control that starts from one of the site's Global Fonts.
	 *
	 * @param string      $name        Group control name (prefix of its settings).
	 * @param string      $selector    Elements the typography applies to.
	 * @param string      $global_font Global_Typography default.
	 * @param string|null $size_var    CSS custom property that takes the font size
	 *                                 instead of the elements themselves.
	 * @return void
	 */
	private function typography( string $name, string $selector, string $global_font, ?string $size_var = null ): void {
		$args = [
			'name'     => $name,
			'selector' => $selector,
			'global'   => [ 'default' => $global_font ],
		];

		if ( null !== $size_var ) {
			$args['fields_options'] = [
				'font_size' => [
					'selectors' => [ self::ROOT => $size_var . ': {{SIZE}}{{UNIT}};' ],
				],
			];
		}

		$this->add_group_control( Group_Control_Typography::get_type(), $args );
	}

	/**
	 * The Epic Forms editor URL of a form ('' = the URL's prefix, for the panel script).
	 *
	 * @param string $uid Form uid.
	 * @return string
	 */
	public static function editor_url( string $uid ): string {
		return admin_url( 'admin.php?page=epicforms#/editor/' . ( '' === $uid ? '' : rawurlencode( $uid ) . '/fields' ) );
	}

	/**
	 * A panel link that opens Epic Forms in a new tab.
	 *
	 * @param string $url  Link target.
	 * @param string $text Link text.
	 * @param bool   $edit Whether it's the "Edit form" link (its target is set to the picked form on click).
	 * @return string
	 */
	private static function panel_link( string $url, string $text, bool $edit ): string {
		return sprintf(
			'<a class="epicforms-elementor-link" href="%s" target="_blank" rel="noopener"%s>%s <i class="eicon-editor-external-link" aria-hidden="true"></i></a>',
			esc_url( $url ),
			$edit ? ' data-epicforms-edit-form' : '',
			esc_html( $text )
		);
	}

	/**
	 * Script for the editor panel: point the "Edit form" link at the form picked in
	 * the widget being edited, right before it's followed (click, middle click,
	 * keyboard or "Copy link").
	 *
	 * @return string
	 */
	public static function panel_script(): string {
		return '(function(){var base=' . wp_json_encode( self::editor_url( '' ) ) . ';'
			. 'function formId(link){var view=window.elementor&&elementor.getPanelView&&elementor.getPanelView().getCurrentPageView();'
			. 'var edited=view&&view.getOption&&view.getOption("editedElementView");'
			. 'var id=edited&&edited.model&&edited.model.getSetting&&edited.model.getSetting("form_id");'
			. 'if(!id){var panel=link.closest(".elementor-controls-stack")||document;var select=panel.querySelector(".elementor-control-form_id select");id=select&&select.value;}'
			. 'return id||"";}'
			. 'function point(event){var link=event.target&&event.target.closest&&event.target.closest("a[data-epicforms-edit-form]");'
			. 'if(!link)return;var id=formId(link);if(id){link.href=base+encodeURIComponent(id)+"/fields";}}'
			. '["pointerdown","focusin","contextmenu","click"].forEach(function(type){document.addEventListener(type,point,true);});'
			. '})();';
	}

	/**
	 * Render the widget output on the frontend.
	 *
	 * @since 1.0.0
	 */
	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$id       = $settings['form_id'] ?? '';

		wp_enqueue_script( 'epicforms-elementor-client' );
		wp_enqueue_style( 'epicforms-public-css' );

		echo '<div class="epicforms" data-id="' . esc_attr( $id ) . '" data-initialized="false"></div>';
	}

	/**
	 * Retrieve a list of published forms.
	 *
	 * This method fetches a list of published forms from the database
	 * and formats them for use in the Elementor widget control.
	 *
	 * @return array An array of published forms with 'value' and 'label' keys.
	 */
	private function get_forms(): array {
		$pick = [ '' => __( 'Pick a form', 'epicforms' ) ];

		// No forms to list for an owner nobody can tell (since 1.6.0).
		if ( ! Epicformbuilder_Owner::known() ) {
			return $pick;
		}

		$form_factory     = new Epicformbuilder_Factories_Form();
		$forms_repository = new Epicformbuilder_Repositories_Forms( $form_factory );

		$forms = $forms_repository->published( 0, 1000 );

		return array_reduce(
			$forms,
			function ( $acc, $form ) {
				$acc[ $form->uid ] = isset( $form->json->title ) && '' !== $form->json->title ? $form->json->title : $form->uid;
				return $acc;
			},
			$pick
		);
	}
}
