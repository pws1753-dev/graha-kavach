<?php
/** Customer contact, dispatch checks and a compact sales work queue. */
declare( strict_types = 1 );
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class GK_Sales_Tools {
	private const CONFIRMED = array( 'processing', 'completed', 'shipped', 'delivered' );

	public static function init(): void {
		add_filter( 'manage_woocommerce_page_wc-orders_columns', array( __CLASS__, 'columns' ), 20 );
		add_filter( 'manage_edit-shop_order_columns', array( __CLASS__, 'columns' ), 20 );
		add_action( 'manage_woocommerce_page_wc-orders_custom_column', array( __CLASS__, 'contact_column' ), 10, 2 );
		add_action( 'manage_shop_order_posts_custom_column', array( __CLASS__, 'legacy_contact' ), 10, 2 );
		add_action( 'admin_head', array( __CLASS__, 'styles' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
	}

	public static function phone( $order ): string {
		if ( ! $order instanceof WC_Order ) { return ''; }
		$shipping = is_callable( array( $order, 'get_shipping_phone' ) ) ? trim( (string) $order->get_shipping_phone() ) : '';
		return $shipping ?: trim( (string) $order->get_billing_phone() );
	}

	public static function dispatchable( $order ): bool {
		if ( ! $order instanceof WC_Order || ! in_array( $order->get_status(), self::CONFIRMED, true ) ) { return false; }
		// An advance-required COD booking must have a recorded payment before dispatch.
		if ( 'cod' === $order->get_payment_method() && (int) $order->get_meta( '_cod_advance_minor' ) > 0 ) {
			return GK_Part_Payment::advance( $order ) > 0 && '' !== $order->get_transaction_id();
		}
		return true;
	}

	public static function columns( $columns ): array {
		$columns['gk_contact'] = __( 'Customer contact', 'grahakavach-part-payment' );
		return $columns;
	}
	public static function contact_column( $column, $order ): void {
		if ( 'gk_contact' === $column ) { self::contact( $order ); }
	}
	public static function legacy_contact( $column, $id ): void {
		if ( 'gk_contact' === $column ) { self::contact( wc_get_order( $id ) ); }
	}
	public static function contact( $order ): void {
		if ( ! $order instanceof WC_Order ) { return; }
		$phone = self::phone( $order );
		$digits = preg_replace( '/\D+/', '', $phone );
		if ( 10 === strlen( $digits ) ) { $digits = '91' . $digits; }
		if ( $phone && strlen( $digits ) >= 10 && strlen( $digits ) <= 15 ) {
			echo '<a href="' . esc_url( 'tel:+' . $digits ) . '">' . esc_html( $phone ) . '</a><br>';
			// Opens a chat only. Never sends a message automatically.
			echo '<a href="' . esc_url( 'https://wa.me/' . $digits ) . '" target="_blank" rel="noopener noreferrer">WhatsApp</a>';
		} else { echo '<strong style="color:#b45309">Phone missing</strong>'; }
		echo '<br><small>' . esc_html( $order->get_shipping_city() . ' ' . $order->get_shipping_postcode() ) . '</small>';
	}

	public static function styles(): void {
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->id, array( 'woocommerce_page_wc-orders', 'edit-shop_order', 'woocommerce_page_gk-sales-desk' ), true ) ) { return; }
		echo '<style>.column-gk_payment{width:175px}.column-gk_contact{width:155px}.column-order_total{width:95px}.column-gk_payment strong{font-size:12px}.gk-sales-cards{display:flex;gap:16px;flex-wrap:wrap;margin:16px 0}.gk-sales-card{background:#fff;border:1px solid #ddd;padding:16px;min-width:160px}.gk-sales-card strong{display:block;font-size:26px}.gk-sales-table td{vertical-align:top;padding:12px}.gk-sales-table th{text-align:left}</style>';
	}
	public static function menu(): void {
		add_submenu_page( 'woocommerce', 'Sales Desk', 'Sales Desk', 'manage_woocommerce', 'gk-sales-desk', array( __CLASS__, 'page' ) );
	}
	public static function page(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) { return; }
		$orders = wc_get_orders( array( 'status' => self::CONFIRMED, 'limit' => 50, 'orderby' => 'date', 'order' => 'DESC' ) );
		$ready = 0; $due = 0.0; $missing = 0;
		foreach ( $orders as $order ) {
			if ( 'processing' === $order->get_status() && self::dispatchable( $order ) ) { ++$ready; }
			if ( ! self::phone( $order ) ) { ++$missing; }
			if ( 'cod' === $order->get_payment_method() && ! GK_Part_Payment::delivered( $order ) ) { $due += max( 0, (float) $order->get_total() - GK_Part_Payment::advance( $order ) - (float) $order->get_total_refunded() ); }
		}
		echo '<div class="wrap"><h1>Sales Desk</h1><p>Latest 50 confirmed orders. Unpaid checkout attempts are excluded. Open an order to update notes, delivery details or tracking.</p><div class="gk-sales-cards">';
		echo '<div class="gk-sales-card">Ready to dispatch<strong>' . esc_html( (string) $ready ) . '</strong></div>';
		echo '<div class="gk-sales-card">COD balance outstanding<strong>' . wp_kses_post( wc_price( $due ) ) . '</strong></div>';
		echo '<div class="gk-sales-card">Missing customer phone<strong>' . esc_html( (string) $missing ) . '</strong></div></div>';
		echo '<table class="widefat striped gk-sales-table"><thead><tr><th>Order / customer</th><th>Contact / delivery</th><th>Status</th><th>Payment</th><th>Dispatch</th></tr></thead><tbody>';
		foreach ( $orders as $order ) {
			echo '<tr><td><a href="' . esc_url( $order->get_edit_order_url() ) . '">#' . esc_html( $order->get_order_number() ) . '</a><br>' . esc_html( $order->get_formatted_billing_full_name() ) . '</td><td>';
			self::contact( $order );
			echo '</td><td>' . esc_html( wc_get_order_status_name( $order->get_status() ) ) . '</td><td>';
			GK_Part_Payment::column_content( 'gk_payment', $order );
			echo '</td><td>' . esc_html( self::dispatchable( $order ) ? ( self::phone( $order ) ? 'Contact available' : 'Confirm phone before dispatch' ) : 'Hold - payment requires review' ) . '</td></tr>';
		}
		echo '</tbody></table><p><a href="' . esc_url( admin_url( 'admin.php?page=wc-orders' ) ) . '">Open all orders and cancelled attempts</a></p></div>';
	}
}
