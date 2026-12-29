<?php
/**
 * One design for every WooCommerce HTML email: branded header and footer
 * templates, an order progress tracker and a "Track your order" button.
 * Subjects, headings and extra text stay editable under WooCommerce > Settings > Emails.
 */
defined( 'ABSPATH' ) || exit;

final class GK_Emails {
	static function init() {
		add_filter( 'wc_get_template', static function ( $path, $name ) {
			return in_array( $name, [ 'emails/email-header.php', 'emails/email-footer.php' ], true ) ? __DIR__ . '/' . $name : $path;
		}, 20, 2 );
		add_filter( 'woocommerce_email_styles', [ __CLASS__, 'styles' ], 99 );
		add_action( 'woocommerce_email_before_order_table', [ __CLASS__, 'progress' ], 1, 4 );
	}

	static function logo(): string {
		return get_option( 'woocommerce_email_header_image' ) ?: get_stylesheet_directory_uri() . '/inc/logo.jpg';
	}

	static function progress( $order, $sent_to_admin = false, $plain_text = false, $email = null ) {
		if ( $sent_to_admin || $plain_text || ! $order instanceof WC_Order ) { return; }
		$step = [ 'on-hold' => 1, 'processing' => 2, 'completed' => 3, 'shipped' => 3, 'delivered' => 4 ][ $order->get_status() ] ?? 0;
		if ( ! $step ) { return; }
		echo '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:4px 0 22px;table-layout:fixed"><tr>';
		foreach ( [ 'Ordered', 'Confirmed', 'Shipped', 'Delivered' ] as $i => $label ) {
			$done = $i < $step;
			echo '<td align="center" style="padding:0;border-top:4px solid ' . ( $done ? '#d9480f' : '#e3e6ea' ) . '"><div style="padding-top:8px;font:' . ( $done ? 'bold' : 'normal' ) . ' 12px Arial,sans-serif;color:' . ( $done ? '#111827' : '#8a93a0' ) . '">' . esc_html( $label ) . '</div></td>';
		}
		echo '</tr></table>';
		echo '<p style="text-align:center;margin:0 0 24px"><a href="https://grahakavach.in/track-order" style="display:inline-block;background:#d9480f;color:#ffffff;text-decoration:none;font:bold 14px Arial,sans-serif;padding:12px 28px;border-radius:24px">Track your order</a></p>';
		$advance = GK_Part_Payment::advance( $order );
		if ( $advance > 0 && $step < 4 ) {
			echo '<div style="border:1px solid #f3c9a8;background:#fff7f0;border-radius:8px;padding:14px 16px;margin:0 0 22px;font:14px/1.6 Arial,sans-serif;color:#4a2b12">';
			echo 'Paid online: <strong>' . wp_kses_post( wc_price( $advance ) ) . '</strong><br>Pay on delivery: <strong>' . wp_kses_post( wc_price( GK_Part_Payment::balance( $order ) ) ) . '</strong></div>';
		}
	}

	static function styles( $css ) {
		return $css . '
		body,#wrapper,#outer_wrapper {background-color:#eef0f3!important}
		#template_container {background:#ffffff!important;border:1px solid #dfe3e8!important;border-radius:10px!important;box-shadow:none!important}
		#body_content, #body_content table td {background:#ffffff}
		#body_content_inner, #body_content_inner p, #body_content td, #body_content th {color:#2b3342;font-family:Arial,Helvetica,sans-serif!important;font-size:14px;line-height:1.6}
		#body_content h2 {color:#111827!important;font:bold 17px/1.4 Arial,sans-serif!important;margin:22px 0 10px}
		#body_content h3 {color:#111827!important;font:bold 14px/1.4 Arial,sans-serif!important}
		#body_content a {color:#b83c0c}
		#body_content a.button, #body_content a.wc-button {display:inline-block;background:#d9480f!important;color:#ffffff!important;text-decoration:none;border-radius:24px;padding:12px 26px}
		#body_content table.td {border:1px solid #e3e6ea!important;border-radius:8px}
		#body_content td.td, #body_content th.td {border:0!important;border-bottom:1px solid #e9ecf0!important;padding:11px 12px!important}
		#body_content thead th.td {background:#f6f7f9!important;color:#596273!important;font-size:12px!important;text-transform:uppercase}
		#body_content address {border:1px solid #e3e6ea!important;border-radius:8px;padding:12px 14px;color:#2b3342;font-style:normal;line-height:1.6}
		@media only screen and (max-width:620px){#body_content_inner_cell{padding:20px 16px!important}#header_wrapper{padding:22px 16px!important}#body_content td.td,#body_content th.td{padding:8px 6px!important}}';
	}
}
