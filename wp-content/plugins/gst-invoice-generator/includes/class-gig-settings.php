<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class GIG_Settings {
	const OPTION_KEY = 'gig_settings';
	const PAGE_SLUG  = 'gig-settings';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
	}

	public static function get_defaults() {
		return array(
			'company_name'     => get_bloginfo( 'name' ),
			'gst_number'       => '',
			'company_address'  => '',
			'company_state'    => '',
			'logo_url'         => '',
			'default_tax_rate' => '18',
			'invoice_prefix'   => 'GST',
			'email_enabled'    => 'yes',
		);
	}

	public static function get_settings() {
		$saved = get_option( self::OPTION_KEY, array() );

		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::get_defaults() );
	}

	public static function get_setting( $key, $default = '' ) {
		$settings = self::get_settings();

		return isset( $settings[ $key ] ) ? $settings[ $key ] : $default;
	}

	public static function register_menu() {
		add_submenu_page(
			'woocommerce',
			__( 'GST Invoices', 'gst-invoice-generator' ),
			__( 'GST Invoices', 'gst-invoice-generator' ),
			'manage_woocommerce',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	public static function register_settings() {
		register_setting(
			'gig_settings_group',
			self::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
				'default'           => self::get_defaults(),
			)
		);

		add_settings_section(
			'gig_company_section',
			__( 'Company Details', 'gst-invoice-generator' ),
			static function () {
				echo '<p>' . esc_html__( 'Configure the invoice header and default GST rules for your WooCommerce store.', 'gst-invoice-generator' ) . '</p>';
			},
			self::PAGE_SLUG
		);

		$fields = array(
			'company_name'     => __( 'Company Name', 'gst-invoice-generator' ),
			'gst_number'       => __( 'GST Number', 'gst-invoice-generator' ),
			'company_address'  => __( 'Address', 'gst-invoice-generator' ),
			'company_state'    => __( 'Store State', 'gst-invoice-generator' ),
			'logo_url'         => __( 'Logo', 'gst-invoice-generator' ),
			'default_tax_rate' => __( 'Default GST Rate (%)', 'gst-invoice-generator' ),
			'invoice_prefix'   => __( 'Invoice Prefix', 'gst-invoice-generator' ),
			'email_enabled'    => __( 'Attach PDF To Emails', 'gst-invoice-generator' ),
		);

		foreach ( $fields as $key => $label ) {
			add_settings_field(
				$key,
				$label,
				array( __CLASS__, 'render_field' ),
				self::PAGE_SLUG,
				'gig_company_section',
				array(
					'key'   => $key,
					'label' => $label,
				)
			);
		}
	}

	public static function sanitize_settings( $input ) {
		$defaults = self::get_defaults();
		$input    = is_array( $input ) ? $input : array();

		return array(
			'company_name'     => sanitize_text_field( $input['company_name'] ?? $defaults['company_name'] ),
			'gst_number'       => strtoupper( sanitize_text_field( $input['gst_number'] ?? '' ) ),
			'company_address'  => sanitize_textarea_field( $input['company_address'] ?? '' ),
			'company_state'    => sanitize_text_field( $input['company_state'] ?? '' ),
			'logo_url'         => esc_url_raw( $input['logo_url'] ?? '' ),
			'default_tax_rate' => (string) max( 0, min( 100, (float) ( $input['default_tax_rate'] ?? 18 ) ) ),
			'invoice_prefix'   => sanitize_text_field( $input['invoice_prefix'] ?? 'GST' ),
			'email_enabled'    => ( isset( $input['email_enabled'] ) && 'yes' === $input['email_enabled'] ) ? 'yes' : 'no',
		);
	}

	public static function render_field( $args ) {
		$key      = isset( $args['key'] ) ? $args['key'] : '';
		$settings = self::get_settings();
		$value    = isset( $settings[ $key ] ) ? $settings[ $key ] : '';
		$name     = self::OPTION_KEY . '[' . $key . ']';

		switch ( $key ) {
			case 'company_address':
				printf(
					'<textarea class="large-text" rows="4" name="%1$s">%2$s</textarea>',
					esc_attr( $name ),
					esc_textarea( $value )
				);
				break;

			case 'logo_url':
				printf(
					'<input type="url" class="regular-text gig-logo-url" name="%1$s" value="%2$s" /> <button type="button" class="button gig-upload-logo">%3$s</button>',
					esc_attr( $name ),
					esc_attr( $value ),
					esc_html__( 'Upload Logo', 'gst-invoice-generator' )
				);
				if ( ! empty( $value ) ) {
					echo '<div style="margin-top:10px;"><img src="' . esc_url( $value ) . '" alt="" style="max-width:120px;height:auto;" /></div>';
				}
				break;

			case 'email_enabled':
				printf(
					'<label><input type="checkbox" name="%1$s" value="yes" %2$s /> %3$s</label>',
					esc_attr( $name ),
					checked( $value, 'yes', false ),
					esc_html__( 'Automatically attach invoice PDFs to WooCommerce order emails.', 'gst-invoice-generator' )
				);
				break;

			case 'default_tax_rate':
				printf(
					'<input type="number" min="0" max="100" step="0.01" class="small-text" name="%1$s" value="%2$s" />',
					esc_attr( $name ),
					esc_attr( $value )
				);
				break;

			default:
				printf(
					'<input type="text" class="regular-text" name="%1$s" value="%2$s" />',
					esc_attr( $name ),
					esc_attr( $value )
				);
				break;
		}
	}

	public static function render_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'gst-invoice-generator' ) );
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'GST Invoice Generator', 'gst-invoice-generator' ); ?></h1>
			<form method="post" action="options.php">
				<?php
				settings_fields( 'gig_settings_group' );
				do_settings_sections( self::PAGE_SLUG );
				submit_button( __( 'Save Settings', 'gst-invoice-generator' ) );
				?>
			</form>
		</div>
		<?php
	}

	public static function enqueue_assets( $hook_suffix ) {
		if ( 'woocommerce_page_' . self::PAGE_SLUG !== $hook_suffix ) {
			return;
		}

		wp_enqueue_media();
		wp_add_inline_script(
			'jquery-core',
			'jQuery(function($){$(document).on("click",".gig-upload-logo",function(e){e.preventDefault();var button=$(this);var input=button.siblings(".gig-logo-url");var frame=wp.media({title:"Select Logo",button:{text:"Use Logo"},multiple:false});frame.on("select",function(){var attachment=frame.state().get("selection").first().toJSON();input.val(attachment.url).trigger("change");});frame.open();});});'
		);
	}
}


