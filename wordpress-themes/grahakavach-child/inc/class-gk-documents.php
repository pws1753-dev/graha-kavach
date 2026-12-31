<?php
defined( 'ABSPATH' ) || exit;

final class GK_Documents {
	const FIELDS = [
		'seller' => 'Seller name', 'address' => 'Seller address', 
		'copy_label' => 'Invoice copy label',
		'phone' => 'Support phone / WhatsApp',
		'gst' => 'Seller GSTIN', 'pan' => 'PAN', 'rate' => 'GST rate % (prices include GST; used when the order has no tax)', 'hsn' => 'Default HSN (only if shared by all items)',
		'signer' => 'Authorised signatory', 'note' => 'Invoice note',
		'support' => 'Support email', 'footer' => 'Email footer',
		'contact' => 'Contact confirmation', 'dealer' => 'Dealer confirmation',
		'inquiry' => 'New enquiry heading', 'application' => 'Dealer application heading',
	];
	const MAIL = [
		'support' => 'support@grahakavach.in', 'phone' => '+91 78911 11390', 'footer' => 'Graha Kavach  ·  Udaipur, Rajasthan',
		'contact' => 'We received your message. A member of our fire safety team will get in touch with you shortly.',
		'dealer' => 'Thank you for your interest in becoming a Graha Kavach dealer. Our team will call you to discuss pricing and terms.',
		'inquiry' => 'New customer enquiry', 'application' => 'New dealer application',
	];

	const DEFAULTS = [ 'copy_label' => 'Original for Recipient', 'logo_id' => '', 'signature_id' => '', 'attach' => [], 'rate' => '18' ];
	// Customer emails that may carry the invoice.
	const ATTACHABLE = [ 'customer_processing_order' => 'Order confirmation', 'customer_completed_order' => 'Shipped', 'customer_delivered_order' => 'Delivered' ];
	const STATES = [
		'JK' => [ 'Jammu and Kashmir', '01' ], 'HP' => [ 'Himachal Pradesh', '02' ], 'PB' => [ 'Punjab', '03' ], 'CH' => [ 'Chandigarh', '04' ], 'UK' => [ 'Uttarakhand', '05' ], 'UT' => [ 'Uttarakhand', '05' ], 'HR' => [ 'Haryana', '06' ], 'DL' => [ 'Delhi', '07' ], 'RJ' => [ 'Rajasthan', '08' ], 'UP' => [ 'Uttar Pradesh', '09' ], 'BR' => [ 'Bihar', '10' ], 'SK' => [ 'Sikkim', '11' ], 'AR' => [ 'Arunachal Pradesh', '12' ], 'NL' => [ 'Nagaland', '13' ], 'MN' => [ 'Manipur', '14' ], 'MZ' => [ 'Mizoram', '15' ], 'TR' => [ 'Tripura', '16' ], 'ML' => [ 'Meghalaya', '17' ], 'AS' => [ 'Assam', '18' ], 'WB' => [ 'West Bengal', '19' ], 'JH' => [ 'Jharkhand', '20' ], 'OD' => [ 'Odisha', '21' ], 'OR' => [ 'Odisha', '21' ], 'CG' => [ 'Chhattisgarh', '22' ], 'CT' => [ 'Chhattisgarh', '22' ], 'MP' => [ 'Madhya Pradesh', '23' ], 'GJ' => [ 'Gujarat', '24' ], 'DN' => [ 'Dadra and Nagar Haveli and Daman and Diu', '26' ], 'DD' => [ 'Daman and Diu', '26' ], 'MH' => [ 'Maharashtra', '27' ], 'KA' => [ 'Karnataka', '29' ], 'GA' => [ 'Goa', '30' ], 'LD' => [ 'Lakshadweep', '31' ], 'KL' => [ 'Kerala', '32' ], 'TN' => [ 'Tamil Nadu', '33' ], 'PY' => [ 'Puducherry', '34' ], 'AN' => [ 'Andaman and Nicobar Islands', '35' ], 'TS' => [ 'Telangana', '36' ], 'TG' => [ 'Telangana', '36' ], 'AP' => [ 'Andhra Pradesh', '37' ], 'LA' => [ 'Ladakh', '38' ],
	];
	static function state_name( $code ): string { return self::STATES[ $code ][0] ?? (string) $code; }
	static function state_code( $code ): string { return self::STATES[ $code ][1] ?? ''; }

	/** An uploaded image as a data URI, or '' when unset/unreadable. */
	static function image( int $id ): string {
		$path = $id ? get_attached_file( $id ) : '';
		if ( ! $path || ! is_readable( $path ) ) { return ''; }
		$mime = wp_check_filetype( $path )['type'];
		return in_array( $mime, [ 'image/png', 'image/jpeg' ], true ) ? 'data:' . $mime . ';base64,' . base64_encode( file_get_contents( $path ) ) : '';
	}

	static function settings() {
		return array_replace( array_fill_keys( array_keys( self::FIELDS ), '' ), self::MAIL, self::DEFAULTS, (array) get_option( 'gk_documents', [] ) );
	}

	/** Copy what the previous invoice plugin knew, once, so removing it loses nothing. */
	static function migrate() {
		if ( get_option( 'gk_documents_migrated' ) ) { return; }
		$data    = (array) get_option( 'gk_documents', [] );
		$general = (array) get_option( 'wpo_wcpdf_settings_general', [] );
		$invoice = (array) get_option( 'wpo_wcpdf_documents_settings_invoice', [] );
		$text    = static function ( $value ) {
			while ( is_array( $value ) ) { $value = reset( $value ); }
			return trim( (string) $value );
		};
		foreach ( [ 'seller' => 'shop_name', 'address' => 'shop_address', 'gst' => 'vat_number' ] as $key => $old ) {
			$value = $text( $general[ $old ] ?? '' );
			if ( empty( $data[ $key ] ) && '' !== $value ) { $data[ $key ] = sanitize_textarea_field( $value ); }
		}
		$data['attach'] = array_values( array_intersect( array_keys( self::ATTACHABLE ), array_keys( array_filter( (array) ( $invoice['attach_to_email_ids'] ?? [] ) ) ) ) );
		update_option( 'gk_documents', $data );
		update_option( 'gk_documents_migrated', time(), false );
	}

	/** The storefront sends codes such as OR that WooCommerce does not list, so print the name. */
	static function full_state_name( $replacements, $args ) {
		if ( 'IN' === ( $args['country'] ?? '' ) && isset( self::STATES[ $args['state'] ?? '' ] ) ) {
			$name = self::STATES[ $args['state'] ][0];
			$replacements['{state}']       = $name;
			$replacements['{state_upper}'] = strtoupper( $name );
		}
		return $replacements;
	}

	static function init() {
		add_filter( 'woocommerce_formatted_address_replacements', [ __CLASS__, 'full_state_name' ], 10, 2 );
		add_action( 'admin_init', [ __CLASS__, 'migrate' ] );
		add_action( 'rest_api_init', [ __CLASS__, 'migrate' ], 1 );
		add_action( 'admin_menu', static function () {
			add_submenu_page( 'woocommerce', 'Documents & Emails', 'Documents & Emails', 'manage_woocommerce', 'gk-documents', [ __CLASS__, 'page' ] );
		} );
		add_action( 'rest_api_init', static function () {
			register_rest_route( 'gk-sales/v1', '/email-copy', [
				'methods' => 'GET', 'permission_callback' => '__return_true',
				'callback' => static function () {
					// Only public text used by the storefront, never tax or order details.
					return array_intersect_key( self::settings(), self::MAIL );
				},
			] );
		} );
		add_action( 'woocommerce_product_options_general_product_data', static function () {
			woocommerce_wp_text_input( [ 'id' => '_hsn_code', 'label' => 'HSN code', 'description' => 'Printed on the tax invoice.', 'desc_tip' => true ] );
		} );
		add_action( 'woocommerce_admin_process_product_object', static function ( $product ) {
			if ( isset( $_POST['_hsn_code'] ) ) { $product->update_meta_data( '_hsn_code', sanitize_text_field( wp_unslash( $_POST['_hsn_code'] ) ) ); }
		} );
	}

	static function page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) { return; }
		if ( isset( $_POST['gk'] ) ) {
			check_admin_referer( 'gk_documents' );
			$data = [];
			foreach ( self::FIELDS as $key => $label ) {
				$value = sanitize_textarea_field( wp_unslash( $_POST['gk'][ $key ] ?? '' ) );
				if ( 'support' === $key && ! is_email( $value ) ) { $value = ''; }
				if ( '' !== $value ) { $data[ $key ] = $value; }
			}
			$data['attach'] = array_values( array_intersect( array_keys( self::ATTACHABLE ), array_map( 'sanitize_key', (array) ( $_POST['attach'] ?? [] ) ) ) );
			$old = self::settings();
			foreach ( [ 'logo_id' => 'logo_file', 'signature_id' => 'signature_file' ] as $key => $field ) {
				$data[ $key ] = empty( $_POST[ 'remove_' . $key ] ) ? $old[ $key ] : '';
				if ( ! empty( $_FILES[ $field ]['name'] ) && current_user_can( 'upload_files' ) ) {
					require_once ABSPATH . 'wp-admin/includes/file.php';
					require_once ABSPATH . 'wp-admin/includes/media.php';
					require_once ABSPATH . 'wp-admin/includes/image.php';
					$id = media_handle_upload( $field, 0, [], [ 'test_form' => false, 'mimes' => [ 'png' => 'image/png', 'jpg|jpeg' => 'image/jpeg' ] ] );
					if ( is_wp_error( $id ) ) { echo '<div class="notice notice-error"><p>' . esc_html( $id->get_error_message() ) . '</p></div>'; }
					else { $data[ $key ] = $id; }
				}
			}
			update_option( 'gk_documents', $data );
			echo '<div class="notice notice-success"><p>Settings saved.</p></div>';
		}
		$s = self::settings();
		echo '<div class="wrap"><h1>Documents &amp; Emails</h1><form method="post" enctype="multipart/form-data">';
		wp_nonce_field( 'gk_documents' );
		echo '<h2>Tax invoice</h2><p>Blank seller name and address use the site name and the WooCommerce store address. Use verified tax details only. The HSN field on each product overrides the default. GST amounts come from WooCommerce tax rates; orders without tax are split from the inclusive price at the GST rate below. CGST + SGST or IGST follows the GSTIN state and the place of supply. Changes also affect reprints.</p>';
		foreach ( self::FIELDS as $key => $label ) {
			if ( 'support' === $key ) {
				echo '<h2>Email templates</h2><p>Public text for website emails. Support and footer also appear in WooCommerce HTML emails. <a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=email' ) ) . '">Edit individual WooCommerce notifications</a></p>';
			}
			echo '<p><label><strong>' . esc_html( $label ) . '</strong><br><textarea class="large-text" style="max-width:640px" rows="2" name="gk[' . esc_attr( $key ) . ']">' . esc_textarea( $s[ $key ] ) . '</textarea></label></p>';
		}
		echo '<p><strong>Attach the invoice PDF to these customer emails</strong><br>';
		foreach ( self::ATTACHABLE as $id => $label ) {
			echo '<label style="margin-right:20px"><input type="checkbox" name="attach[]" value="' . esc_attr( $id ) . '" ' . checked( in_array( $id, (array) $s['attach'], true ), true, false ) . '> ' . esc_html( $label ) . '</label>';
		}
		echo '</p>';
		foreach ( [ 'logo_id' => [ 'logo_file', 'Invoice logo (PNG/JPG, blank = Graha Kavach logo)' ], 'signature_id' => [ 'signature_file', 'Signature image (PNG/JPG)' ] ] as $key => $field ) {
			echo '<p><strong>' . esc_html( $field[1] ) . '</strong><br><input type="file" name="' . esc_attr( $field[0] ) . '" accept="image/png,image/jpeg">';
			if ( $s[ $key ] ) { echo '<br>' . wp_get_attachment_image( (int) $s[ $key ], [ 160, 80 ] ) . ' <label><input type="checkbox" name="remove_' . esc_attr( $key ) . '" value="1"> Remove</label>'; }
			echo '</p>';
		}
		submit_button();
		echo '</form></div>';
	}

	static function words( int $n ): string {
		$units = explode( ' ', 'Zero One Two Three Four Five Six Seven Eight Nine Ten Eleven Twelve Thirteen Fourteen Fifteen Sixteen Seventeen Eighteen Nineteen' );
		if ( $n < 20 ) { return $units[ $n ]; }
		foreach ( [ 10000000 => 'Crore', 100000 => 'Lakh', 1000 => 'Thousand', 100 => 'Hundred', 10 => '' ] as $step => $name ) {
			if ( $n < $step ) { continue; }
			$q = intdiv( $n, $step );
			$start = $step === 10 ? [ 2 => 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety' ][ $q ] : self::words( $q ) . ' ' . $name;
			return $start . ( $n % $step ? ' ' . self::words( $n % $step ) : '' );
		}
	}

}
