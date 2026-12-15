<?php
/**
 * The «Spargo» action of Elementor Pro forms (1.6.0).
 *
 * Loaded only by Spargo_Consent_Elementor::register_action(), from Elementor Pro's
 * `elementor_pro/forms/actions/register` hook: the parent class exists only there.
 * Structure as in Elementor's developer documentation, «Form Actions»
 * (developers.elementor.com/docs/form-actions/action-structure).
 *
 * @package SpargoConsent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\ElementorPro\Modules\Forms\Classes\Action_Base' ) ) {
	return;
}

/**
 * After a successful submission: the proof of consent to Spargo, and the contact to its CRM if wanted.
 */
final class Spargo_Consent_Elementor_Action extends \ElementorPro\Modules\Forms\Classes\Action_Base {

	/**
	 * Name of the action, saved in the form's `submit_actions`.
	 *
	 * @return string
	 */
	public function get_name(): string {
		return Spargo_Consent_Elementor::ACTION;
	}

	/**
	 * Label in «Actions After Submit».
	 *
	 * @return string
	 */
	public function get_label(): string {
		return esc_html__( 'Spargo', 'spargo-cookie' );
	}

	/**
	 * The section of the action, shown only when the action is chosen.
	 *
	 * @param \ElementorPro\Modules\Forms\Widgets\Form $widget The form widget.
	 */
	public function register_settings_section( $widget ): void {
		$widget->start_controls_section(
			'section_spargo',
			array(
				'label'     => esc_html__( 'Spargo', 'spargo-cookie' ),
				'condition' => array(
					'submit_actions' => $this->get_name(),
				),
			)
		);

		if ( ! Spargo_Consent_Elementor::connected() ) {
			$widget->add_control(
				'spargo_not_connected',
				array(
					'type'            => \Elementor\Controls_Manager::RAW_HTML,
					'raw'             => esc_html__( 'This site is not connected to Spargo: until it is, this action records nothing and sends nothing to the CRM. Connect it from the Spargo Cookie page of WordPress, which also sets the management key.', 'spargo-cookie' )
						. ' <a href="' . esc_url( admin_url( 'admin.php?page=spargo-cookie' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Open Spargo Cookie', 'spargo-cookie' ) . '</a>',
					'content_classes' => 'elementor-panel-alert elementor-panel-alert-warning',
				)
			);
		}

		$widget->add_control(
			'spargo_note',
			array(
				'type'            => \Elementor\Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'At every successful submission your server sends Spargo the proof of consent: who (the email, or the phone when there is no email), the exact text of each acceptance checkbox and whether it was ticked, the page and the form. The other fields, such as the message, are not sent.', 'spargo-cookie' ),
				'content_classes' => 'elementor-descriptor',
			)
		);

		$widget->add_control(
			'spargo_email_field',
			array(
				'label'       => esc_html__( 'Email field ID', 'spargo-cookie' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => 'email',
				'description' => esc_html__( 'The ID is in the Advanced tab of each field. If the form has no field with this ID, the first Email field is used.', 'spargo-cookie' ),
			)
		);

		$widget->add_control(
			'spargo_name_field',
			array(
				'label'   => esc_html__( 'Name field ID', 'spargo-cookie' ),
				'type'    => \Elementor\Controls_Manager::TEXT,
				'default' => 'name',
			)
		);

		$widget->add_control(
			'spargo_phone_field',
			array(
				'label'       => esc_html__( 'Phone field ID', 'spargo-cookie' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => '',
				'description' => esc_html__( 'Leave it empty to use the first Tel field of the form. The phone identifies the person only when there is no email.', 'spargo-cookie' ),
			)
		);

		$widget->add_control(
			'spargo_crm',
			array(
				'label'        => esc_html__( 'Send the contact to the Spargo CRM', 'spargo-cookie' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'description'  => esc_html__( 'Name, email and phone of whoever submits the form go to the contacts of your Spargo CRM, with the consents given.', 'spargo-cookie' ),
			)
		);

		$widget->end_controls_section();
	}

	/**
	 * Runs after Elementor has accepted the submission. Whatever happens with Spargo,
	 * the visitor's form answers as if this action were not there: no error added to
	 * the AJAX handler, nothing thrown.
	 *
	 * @param \ElementorPro\Modules\Forms\Classes\Form_Record  $record       The submission.
	 * @param \ElementorPro\Modules\Forms\Classes\Ajax_Handler $ajax_handler Elementor's answer to the browser (not used).
	 */
	public function run( $record, $ajax_handler ): void {
		try {
			Spargo_Consent_Elementor::handle( $record );
		} catch ( \Throwable $e ) {
			Spargo_Consent_Elementor::debug_log( get_class( $e ) );
		}
	}

	/**
	 * Nothing to clear when a template is exported: the settings are field IDs and a
	 * switch. The management key stays in the plugin's options, never in Elementor's data.
	 *
	 * @param array<string, mixed> $element The exported element.
	 * @return array<string, mixed>
	 */
	public function on_export( $element ): array {
		return is_array( $element ) ? $element : array();
	}
}
