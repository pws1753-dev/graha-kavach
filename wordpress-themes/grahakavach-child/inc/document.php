<?php
/** Page setup shared by every invoice; the body is invoice.php. */
defined( 'ABSPATH' ) || exit;
$order    = $this->order;
$s        = GK_Documents::settings();
// Helvetica only covers Western European letters; anything else prints as "?", so those runs use DejaVu.
$unicode  = static function ( $html ) {
	return preg_replace( '/(?:[^\x00-\xFF\x{20AC}\x{2013}\x{2014}\x{2018}\x{2019}\x{201C}\x{201D}\x{2022}\x{2026}\x{2122}]|[A-Za-z]\p{Mn}+)+/u', '<span class="uni">$0</span>', $html ) ?? $html;
};
$e        = static function ( $text ) use ( $unicode ) { return $unicode( esc_html( (string) $text ) ); };
$lines    = static function ( $text ) use ( $unicode ) {
	return $unicode( nl2br( esc_html( trim( wp_strip_all_tags( preg_replace( '~<br\s*/?>~i', "\n", (string) $text ) ) ) ) ) );
};
$seller   = $s['seller'] ?: ( $this->get_shop_name() ?: 'Graha Kavach' );
$address  = $s['address'] ?: $this->get_shop_address();
$gst      = $s['gst'];
$billing  = $order->get_formatted_billing_address();
$shipping = $order->get_formatted_shipping_address() ?: $billing;
$state    = $order->get_shipping_state() ?: $order->get_billing_state();
$number   = $order->get_order_number();
$total    = (float) $order->get_total();
$refund   = (float) $order->get_total_refunded();
$advance  = GK_Part_Payment::advance( $order );
$cod      = 'cod' === $order->get_payment_method() && ! GK_Part_Payment::delivered( $order );
$due      = $cod ? max( 0, $total - $advance - $refund ) : 0;
$currency = $order->get_currency();
// Helvetica has no rupee glyph, so only the symbol switches to DejaVu.
$money    = static function ( $value ) use ( $currency ) {
	$symbol = 'INR' === $currency ? '<span class="rs">&#8377;</span>' : esc_html( $currency ) . ' ';
	return $symbol . number_format( (float) $value, 2 );
};
?>
<style>
@page {margin:12pt 34pt 24pt 42pt}
body {margin:0;padding:0;font-family:Helvetica,sans-serif;line-height:1.14;color:#000}
.gkdoc table {width:100%;border-collapse:collapse;margin:0}
.gkdoc td,.gkdoc th {vertical-align:top;text-align:left;padding:0;word-wrap:break-word}
.gkdoc .right {text-align:right}
.gkdoc .rs,.gkdoc .uni {font-family:"DejaVu Sans",sans-serif}
</style>
<div class="gkdoc">
<?php require __DIR__ . '/invoice.php'; ?>
</div>
