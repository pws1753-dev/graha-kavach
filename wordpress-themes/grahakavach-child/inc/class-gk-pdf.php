<?php
/**
 * Tax invoice PDFs, rendered with Dompdf.
 *
 * Invoice numbers and dates use the order meta written by the previous invoice
 * plugin (`_wcpdf_invoice_number`, `_wcpdf_invoice_date`), so issued invoices
 * keep their numbers and the sequence carries on.
 */
defined( 'ABSPATH' ) || exit;

/** One document of one order. The templates read it as `$this`. */
final class GK_Document {
	public $order;
	private $type;

	public function __construct( string $type, $order ) {
		$this->type  = $type;
		$this->order = $order;
	}

	public function get_type(): string {
		return $this->type;
	}

	public function is_allowed(): bool {
		return GK_Sales_Tools::dispatchable( $this->order );
	}

	public function get_shop_name(): string {
		return (string) get_bloginfo( 'name' );
	}

	public function get_shop_address(): string {
		$country = explode( ':', (string) get_option( 'woocommerce_default_country', 'IN:RJ' ) );
		$city    = trim( get_option( 'woocommerce_store_city', '' ) . ' ' . get_option( 'woocommerce_store_postcode', '' ) );
		return implode(
			"\n",
			array_filter(
				array(
					get_option( 'woocommerce_store_address', '' ),
					get_option( 'woocommerce_store_address_2', '' ),
					$city,
					GK_Documents::state_name( $country[1] ?? '' ),
					'India',
				)
			)
		);
	}

	public function get_number(): string {
		return (string) $this->order->get_meta( '_wcpdf_invoice_number' );
	}

	public function get_date() {
		$stamp = (int) $this->order->get_meta( '_wcpdf_invoice_date' );
		if ( ! $stamp ) {
			return null;
		}
		$date = new WC_DateTime( '@' . $stamp );
		$date->setTimezone( wp_timezone() );
		return $date;
	}

	/** The document body. */
	public function html(): string {
		ob_start();
		require __DIR__ . '/document.php';
		return (string) ob_get_clean();
	}
}

final class GK_PDF {
	const TYPES   = array( 'invoice' => 'Tax invoice' );
	const COUNTER = 'gk_invoice_last_number';

	public static function init(): void {
		add_action( 'admin_init', array( __CLASS__, 'seed_counter' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'seed_counter' ), 1 );
		add_action( 'admin_post_gk_pdf', array( __CLASS__, 'download' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'meta_box' ) );
		add_filter( 'woocommerce_admin_order_actions', array( __CLASS__, 'row_actions' ), 20, 2 );
		add_filter( 'bulk_actions-woocommerce_page_wc-orders', array( __CLASS__, 'bulk_actions' ) );
		add_filter( 'bulk_actions-edit-shop_order', array( __CLASS__, 'bulk_actions' ) );
		add_filter( 'handle_bulk_actions-woocommerce_page_wc-orders', array( __CLASS__, 'bulk' ), 10, 3 );
		add_filter( 'handle_bulk_actions-edit-shop_order', array( __CLASS__, 'bulk' ), 10, 3 );
		add_filter( 'woocommerce_email_attachments', array( __CLASS__, 'attach' ), 20, 3 );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	/** Returns the document, issuing an invoice number first when asked to. */
	public static function document( string $type, $order, bool $create = false ) {
		if ( ! isset( self::TYPES[ $type ] ) || ! $order instanceof WC_Order ) {
			return null;
		}
		if ( $create && 'invoice' === $type ) {
			self::issue_number( $order );
		}
		return new GK_Document( $type, $order );
	}

	/** Save the sequence once, while the previous plugin's number table still exists. */
	public static function seed_counter(): void {
		if ( false === get_option( self::COUNTER ) ) {
			update_option( self::COUNTER, self::highest_issued(), false );
		}
	}

	/** Highest invoice number already issued, including by the previous plugin. */
	private static function highest_issued(): int {
		global $wpdb;
		$highest = 0;
		$table   = $wpdb->prefix . 'wcpdf_invoice_number';
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table ) {
			$highest = (int) $wpdb->get_var( "SELECT MAX(id) FROM `$table`" ); // phpcs:ignore WordPress.DB.PreparedSQL
		}
		foreach ( array( $wpdb->prefix . 'wc_orders_meta', $wpdb->postmeta ) as $meta ) {
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $meta ) ) !== $meta ) {
				continue;
			}
			$highest = max( $highest, (int) $wpdb->get_var( "SELECT MAX(CAST(meta_value AS UNSIGNED)) FROM `$meta` WHERE meta_key = '_wcpdf_invoice_number'" ) ); // phpcs:ignore WordPress.DB.PreparedSQL
		}
		return $highest;
	}

	public static function issue_number( WC_Order $order ): void {
		global $wpdb;
		if ( $order->get_meta( '_wcpdf_invoice_number' ) || ! GK_Sales_Tools::dispatchable( $order ) ) {
			return;
		}
		// Two people printing at once must not share a number.
		$lock = 'gk_invoice_' . $wpdb->prefix;
		if ( 1 !== (int) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 10)', $lock ) ) ) {
			return;
		}
		$fresh = wc_get_order( $order->get_id() );
		$fresh->read_meta_data( true );
		if ( ! $fresh->get_meta( '_wcpdf_invoice_number' ) ) {
			wp_cache_delete( self::COUNTER, 'options' );
			$next = max( (int) get_option( self::COUNTER, 0 ), self::highest_issued() ) + 1;
			update_option( self::COUNTER, $next, false );
			$fresh->update_meta_data( '_wcpdf_invoice_number', (string) $next );
			$fresh->update_meta_data( '_wcpdf_invoice_date', time() );
			$fresh->save_meta_data();
		}
		foreach ( array( '_wcpdf_invoice_number', '_wcpdf_invoice_date' ) as $key ) {
			$order->update_meta_data( $key, $fresh->get_meta( $key ) );
		}
		$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
	}

	/** Writable folder for Dompdf's font cache and temporary attachments. */
	private static function cache_dir(): string {
		$dir = trailingslashit( wp_upload_dir()['basedir'] ) . 'gk-pdf-cache';
		wp_mkdir_p( $dir );
		if ( ! file_exists( "$dir/.htaccess" ) ) {
			file_put_contents( "$dir/.htaccess", "Require all denied\n" );
			file_put_contents( "$dir/index.php", "<?php\n" );
		}
		return $dir;
	}

	/** PDF bytes for one or more orders, or '' when none of them may be printed. */
	public static function render( string $type, array $orders ): string {
		$pages = array();
		foreach ( $orders as $order ) {
			$document = self::document( $type, $order, 'invoice' === $type );
			if ( $document && $document->is_allowed() ) {
				$pages[] = $document->html();
			}
		}
		if ( ! $pages ) {
			return '';
		}
		if ( ! class_exists( 'Dompdf\Dompdf' ) ) {
			require_once get_stylesheet_directory() . '/vendor/dompdf/autoload.inc.php';
		}
		$options = new Dompdf\Options();
		$options->setChroot( array( get_stylesheet_directory(), wp_upload_dir()['basedir'] ) );
		$options->setFontDir( self::cache_dir() );
		$options->setFontCache( self::cache_dir() );
		$options->setIsRemoteEnabled( false );
		$dompdf = new Dompdf\Dompdf( $options );
		$dompdf->setPaper( 'A4' );
		$dompdf->loadHtml(
			'<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>'
			. implode( '<div style="page-break-before:always"></div>', $pages )
			. '</body></html>',
			'UTF-8'
		);
		$dompdf->render();
		return (string) $dompdf->output();
	}

	public static function url( string $type, $order_id ): string {
		return wp_nonce_url( admin_url( "admin-post.php?action=gk_pdf&type=$type&order_id=$order_id" ), 'gk_pdf' );
	}

	private static function send( string $pdf, string $name ): void {
		if ( '' === $pdf ) {
			wp_die( 'This order is not confirmed or paid yet, so no document can be printed.' );
		}
		nocache_headers();
		header( 'Content-Type: application/pdf' );
		header( 'Content-Disposition: inline; filename="' . $name . '.pdf"' );
		header( 'Content-Length: ' . strlen( $pdf ) );
		echo $pdf; // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}

	public static function download(): void {
		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			wp_die( 'Not allowed.', 403 );
		}
		check_admin_referer( 'gk_pdf' );
		$type  = sanitize_key( wp_unslash( $_GET['type'] ?? '' ) );
		$order = wc_get_order( absint( $_GET['order_id'] ?? 0 ) );
		if ( ! isset( self::TYPES[ $type ] ) || ! $order ) {
			wp_die( 'Order not found.', 404 );
		}
		self::send( self::render( $type, array( $order ) ), $type . '-' . $order->get_order_number() );
	}

	public static function meta_box(): void {
		$screen = function_exists( 'wc_get_page_screen_id' ) ? wc_get_page_screen_id( 'shop-order' ) : 'shop_order';
		add_meta_box(
			'gk-documents',
			'Tax Invoice',
			static function ( $post_or_order ) {
				$order = $post_or_order instanceof WC_Order ? $post_or_order : wc_get_order( $post_or_order->ID );
				if ( ! $order || ! GK_Sales_Tools::dispatchable( $order ) ) {
					echo '<p>Available once the order is confirmed and paid.</p>';
					return;
				}
				foreach ( self::TYPES as $type => $label ) {
					echo '<p><a class="button button-primary" style="width:100%;text-align:center" target="_blank" href="' . esc_url( self::url( $type, $order->get_id() ) ) . '">' . esc_html( $label ) . ' PDF</a></p>';
				}
				$number = $order->get_meta( '_wcpdf_invoice_number' );
				echo '<p>' . ( $number ? 'Invoice number: <strong>' . esc_html( $number ) . '</strong>' : 'No invoice number yet.' ) . '</p>';
			},
			$screen,
			'side',
			'high'
		);
	}

	public static function row_actions( $actions, $order ) {
		if ( GK_Sales_Tools::dispatchable( $order ) ) {
			foreach ( self::TYPES as $type => $label ) {
				$actions[ "gk-$type" ] = array(
					'url'    => self::url( $type, $order->get_id() ),
					'name'   => $label,
					'action' => "gk-$type",
				);
			}
			add_action(
				'admin_footer',
				static function () {
					echo '<style>.wc-action-button-gk-invoice::after{font-family:dashicons!important;content:"\f497"!important}</style>';
				}
			);
		}
		return $actions;
	}

	public static function bulk_actions( $actions ) {
		foreach ( self::TYPES as $type => $label ) {
			$actions[ "gk_$type" ] = "Print: $label PDF";
		}
		return $actions;
	}

	public static function bulk( $redirect, $action, $ids ) {
		$type = 0 === strpos( (string) $action, 'gk_' ) ? substr( $action, 3 ) : '';
		if ( ! isset( self::TYPES[ $type ] ) || ! current_user_can( 'edit_shop_orders' ) ) {
			return $redirect;
		}
		$orders = array_filter( array_map( 'wc_get_order', array_slice( (array) $ids, 0, 50 ) ) );
		self::send( self::render( $type, $orders ), $type . '-' . gmdate( 'Y-m-d' ) );
		return $redirect;
	}

	/** Attach the invoice to the customer emails chosen in the settings. */
	public static function attach( $attachments, $email_id, $order ) {
		if ( ! $order instanceof WC_Order || ! in_array( $email_id, (array) GK_Documents::settings()['attach'], true ) ) {
			return $attachments;
		}
		try {
			$pdf = self::render( 'invoice', array( $order ) );
			if ( '' !== $pdf ) {
				$dir = self::cache_dir() . '/' . wp_generate_password( 20, false );
				wp_mkdir_p( $dir );
				$file = $dir . '/invoice-' . sanitize_file_name( $order->get_order_number() ) . '.pdf';
				file_put_contents( $file, $pdf );
				$attachments[] = $file;
				register_shutdown_function(
					static function () use ( $file, $dir ) {
						wp_delete_file( $file );
						@rmdir( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
					}
				);
			}
		} catch ( Throwable $error ) {
			// A PDF problem must never stop the order email.
			wc_get_logger()->error( 'Invoice attachment failed: ' . $error->getMessage(), array( 'source' => 'gk-pdf' ) );
		}
		return $attachments;
	}

	/** Administrator-only export, used to check the real output. */
	public static function routes(): void {
		register_rest_route(
			'gk-sales/v1',
			'/orders/(?P<id>\d+)/(?P<type>invoice)',
			array(
				'methods'             => 'GET',
				'permission_callback' => static function () {
					return current_user_can( 'manage_woocommerce' );
				},
				'callback'            => static function ( $request ) {
					$order = wc_get_order( (int) $request['id'] );
					if ( ! $order ) {
						return new WP_Error( 'gk_order_missing', 'Order not found.', array( 'status' => 404 ) );
					}
					$pdf = self::render( $request['type'], array( $order ) );
					if ( '' === $pdf ) {
						return new WP_Error( 'gk_dispatch_blocked', 'Unconfirmed or cancelled orders cannot be printed.', array( 'status' => 409 ) );
					}
					$result = new WP_REST_Response(
						array(
							'filename'       => $request['type'] . '-' . $order->get_id() . '.pdf',
							'content_type'   => 'application/pdf',
							'content_base64' => base64_encode( $pdf ),
						)
					);
					$result->header( 'Cache-Control', 'private, no-store, max-age=0' );
					return $result;
				},
			)
		);
	}
}
