<?php
/** Marketplace style tax invoice. Every value comes from the order or the settings. */
defined( 'ABSPATH' ) || exit;

$buyer   = $order->get_meta( '_billing_gstin' ) ?: $order->get_meta( 'GSTIN' ) ?: $order->get_meta( 'gstin' );
$invoice = $this->get_number();
$date    = $this->get_date();
$created = $order->get_date_created();
$paid    = $order->get_date_paid() ?: $created;
$paise   = (int) round( $total * 100 );
$origin  = explode( ':', (string) get_option( 'woocommerce_default_country', 'IN:RJ' ) )[1] ?? '';
$billed  = $order->get_billing_state();
$year    = $date ? (int) $date->date_i18n( 'y' ) : 0;
if ( $date && (int) $date->date_i18n( 'n' ) < 4 ) { --$year; }
$details = $invoice ? implode( '-', array_filter( [ $origin, $number, sprintf( '%02d%02d', $year, $year + 1 ) ] ) ) : '';
$logo    = GK_Documents::image( (int) $s['logo_id'] ) ?: 'data:image/jpeg;base64,' . base64_encode( file_get_contents( __DIR__ . '/logo.jpg' ) );
$sign    = GK_Documents::image( (int) $s['signature_id'] );
?>
<table style="font-size:11.2pt">
<tr>
<td style="width:52%;height:88pt"><img style="width:176pt" src="<?= $logo ?>"></td>
<td class="right" style="padding-top:6pt;font-size:13pt"><b>Tax Invoice/Bill of Supply/Cash Memo</b><br>(<?= $e( $s['copy_label'] ) ?>)</td>
</tr>
</table>
<table style="font-size:11.2pt">
<tr>
<td style="width:44%">
<b>Sold By :</b><br><?= $lines( $seller ) ?><br><?= $lines( $address ) ?><br><br><br>
<?php if ( $s['pan'] ) : ?><b>PAN No:</b> <?= $e( $s['pan'] ) ?><br><?php endif; ?>
<?php if ( $gst ) : ?><b>GST Registration No:</b> <?= $e( $gst ) ?><?php endif; ?>
</td>
<td style="width:4%"></td>
<td class="right">
<b>Billing Address :</b><br><?= $lines( $billing ) ?><br>
<?php if ( GK_Documents::state_code( $billed ) ) : ?><b>State/UT Code:</b> <?= $e( GK_Documents::state_code( $billed ) ) ?><br><?php endif; ?>
<?php if ( $buyer ) : ?><b>GSTIN:</b> <?= $e( $buyer ) ?><br><?php endif; ?>
<br><b>Shipping Address :</b><br><?= $lines( $shipping ) ?><br>
<?php if ( GK_Documents::state_code( $state ) ) : ?><b>State/UT Code:</b> <?= $e( GK_Documents::state_code( $state ) ) ?><br><?php endif; ?>
<b>Place of supply:</b> <?= $e( strtoupper( GK_Documents::state_name( $state ) ) ) ?><br>
<b>Place of delivery:</b> <?= $e( strtoupper( GK_Documents::state_name( $state ) ) ) ?>
</td>
</tr>
</table>
<table style="font-size:11.2pt;margin-top:8pt">
<tr>
<td><br><b>Order Number:</b> <?= $e( $number ) ?><br><b>Order Date:</b> <?= $created ? $e( $created->date_i18n( 'd.m.Y' ) ) : '-' ?></td>
<td class="right"><b>Invoice Number :</b> <?= $invoice ? $e( $invoice ) : 'Pending' ?><br>
<?php if ( $details ) : ?><b>Invoice Details :</b> <?= $e( $details ) ?><br><?php endif; ?>
<b>Invoice Date :</b> <?= $date ? $e( $date->date_i18n( 'd.m.Y' ) ) : '-' ?></td>
</tr>
</table>

<style>
.gkdoc .items td,.gkdoc .items th {border:0.7pt solid #000;padding:2pt 2.5pt;vertical-align:middle}
.gkdoc .items th {background:#cacaca;font-weight:bold;vertical-align:top}
.gkdoc .items .shade {background:#cacaca;font-weight:bold;font-size:9.6pt}
.gkdoc .frame td {border:0.9pt solid #000;padding:2pt 3pt}
</style>
<table class="items" style="table-layout:fixed;font-size:8.8pt;margin-top:12pt">
<thead><tr>
<th style="width:4.2%">Sl.<br>No</th><th style="width:41%;vertical-align:middle">Description</th><th style="width:9%">Unit<br>Price</th><th style="width:4.6%;vertical-align:middle">Qty</th>
<th style="width:9%">Taxable<br>Amount</th><th style="width:5%">Tax<br>Rate</th><th style="width:6%">Tax<br>Type</th><th style="width:9%">Tax<br>Amount</th><th style="width:10%">Total<br>Amount</th>
</tr></thead>
<tbody>
<?php
$i           = 0;
$tax_total   = 0.0;
$default     = $gst ? (float) $s['rate'] : 0.0;
$untaxed     = (float) $order->get_total_tax() <= 0;
$supply_code = GK_Documents::state_code( $state );
$intra       = '' === $supply_code || substr( (string) $gst, 0, 2 ) === $supply_code;
foreach ( $order->get_items( [ 'line_item', 'fee', 'shipping' ] ) as $item ) :
	$is_product  = $item->is_type( 'line_item' );
	$is_shipping = $item->is_type( 'shipping' );
	$net         = (float) $item->get_total();
	$tax         = (float) $item->get_total_tax();
	if ( $is_shipping && ! $net && ! $tax ) { continue; }
	$rate = $tax && $net ? round( $tax / $net * 100, 1 ) : 0.0;
	// Orders saved without tax: the price already includes GST, so split it out.
	if ( $untaxed && $default > 0 ) {
		$rate  = $default;
		$gross = $net;
		$net   = round( $gross / ( 1 + $rate / 100 ), 2 );
		$tax   = round( $gross - $net, 2 );
	}
	$tax_total += $tax;
	$product = $is_product ? $item->get_product() : false;
	$hsn     = $product ? ( $product->get_meta( '_hsn_code' ) ?: $s['hsn'] ) : '';
	$qty     = $is_product ? $item->get_quantity() : 1;
	$rates   = [];
	$types   = [];
	$amounts = [];
	if ( $rate ) {
		if ( $intra ) {
			$half    = round( $tax / 2, 2 );
			$rates   = [ ( $rate / 2 ) . '%', ( $rate / 2 ) . '%' ];
			$types   = [ 'CGST', 'SGST' ];
			$amounts = [ $money( $half ), $money( $tax - $half ) ];
		} else {
			$rates   = [ $rate . '%' ];
			$types   = [ 'IGST' ];
			$amounts = [ $money( $tax ) ];
		}
	}
	?>
<tr>
<td style="vertical-align:top"><?= ++$i ?></td>
<td><?php if ( $is_shipping ) : ?>Shipping Charges<?php else : ?><?= $e( $item->get_name() ) ?>
<?php if ( $product && $product->get_sku() ) : ?> | <?= $e( $product->get_sku() ) ?><?php endif; ?>
<?php if ( $hsn ) : ?><br>HSN:<?= $e( $hsn ) ?><?php endif; ?><?php endif; ?></td>
<td><?= $money( $net / max( 1, $qty ) ) ?></td>
<td><?= $is_shipping ? '' : $e( $qty ) ?></td>
<td><?= $money( $net ) ?></td>
<td><?= implode( '<br>', array_map( 'esc_html', $rates ) ) ?></td>
<td><?= implode( '<br>', array_map( 'esc_html', $types ) ) ?></td>
<td><?= $amounts ? implode( '<br>', $amounts ) : $money( $tax ) ?></td>
<td><?= $money( $net + $tax ) ?></td>
</tr>
<?php endforeach; ?>
<tr>
<td colspan="7"><b>TOTAL:</b></td>
<td class="shade"><?= $money( $tax_total ) ?></td>
<td class="shade"><?= $money( $total ) ?></td>
</tr>
</tbody>
</table>

<div style="page-break-inside:avoid">
<table class="frame" style="font-size:11.2pt">
<?php if ( 'INR' === $currency && $paise >= 0 ) : ?>
<tr><td><b>Amount in Words:<br><?= $e( GK_Documents::words( intdiv( $paise, 100 ) ) . ( $paise % 100 ? ' and ' . GK_Documents::words( $paise % 100 ) . ' Paise' : '' ) ) ?> only</b></td></tr>
<?php endif; ?>
<tr><td class="right">
<b>For <?= $e( $seller ) ?>:</b><br>
<?php if ( $sign ) : ?><img style="height:34pt" src="<?= $sign ?>"><br><?php else : ?><br><br><?php endif; ?>
<?php if ( $s['signer'] ) : ?><?= $e( $s['signer'] ) ?><br><?php endif; ?>
<b>Authorized Signatory</b>
</td></tr>
</table>
<div style="font-size:11.2pt">Whether tax is payable under reverse charge - No</div>

<table class="frame" style="table-layout:fixed;font-size:7.8pt;margin-top:14pt"><tr>
<td style="width:44%;height:22pt"><b>Payment Transaction ID:</b><br><?= $e( $order->get_transaction_id() ?: '-' ) ?></td>
<td style="width:25%"><b>Date &amp; Time:</b> <?= $paid ? $e( $paid->date_i18n( 'd/m/Y, H:i:s' ) ) . ' hrs' : '-' ?></td>
<td style="width:15%"><b>Invoice Value:</b><br><?= number_format( $total, 2 ) ?></td>
<td style="width:16%"><b>Mode of Payment:</b><br><?= $e( $order->get_payment_method_title() ) ?></td>
</tr></table>

<?php if ( $advance || $refund || $cod ) : ?>
<div style="font-size:9.5pt;margin-top:8pt">
<?php if ( $advance ) : ?>Paid online: <?= $money( $advance ) ?> &nbsp;&nbsp; <?php endif; ?>
<?php if ( $refund ) : ?>Refunded: <?= $money( $refund ) ?> &nbsp;&nbsp; <?php endif; ?>
<?php if ( $cod ) : ?><b>Balance due on delivery: <?= $money( $due ) ?></b><?php endif; ?>
</div>
<?php endif; ?>

<div style="margin-top:70pt;text-align:center;font-size:7pt;color:#777;line-height:2">
<?= $lines( $s['note'] ) ?><br>
grahakavach.in &nbsp;|&nbsp; <?= $e( $s['support'] ) ?><?php if ( $s['phone'] ) : ?> &nbsp;|&nbsp; <?= $e( $s['phone'] ) ?><?php endif; ?><br>
Please note that this invoice is not a demand for payment
</div>
</div>
