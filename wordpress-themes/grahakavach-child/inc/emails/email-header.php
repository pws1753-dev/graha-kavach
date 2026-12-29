<?php
/**
 * Graha Kavach email header. Keeps WooCommerce's element ids so its own styles
 * and third party email content still apply.
 */
defined( 'ABSPATH' ) || exit;
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo esc_html( get_bloginfo( 'name', 'display' ) ); ?></title>
</head>
<body <?php echo is_rtl() ? 'rightmargin="0"' : 'leftmargin="0"'; ?> marginwidth="0" topmargin="0" marginheight="0" offset="0" style="margin:0;padding:0;background:#eef0f3">
<table width="100%" id="outer_wrapper" role="presentation" border="0" cellpadding="0" cellspacing="0" style="background:#eef0f3"><tr><td align="center">
<div id="wrapper" dir="<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>" style="max-width:600px;width:100%;margin:0 auto;padding:24px 0">
<table id="template_container" role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%" style="background:#ffffff;border:1px solid #dfe3e8;border-radius:10px">
	<tr><td align="center" style="padding:18px 24px 14px">
		<a href="https://grahakavach.in"><img src="<?php echo esc_url( GK_Emails::logo() ); ?>" width="168" alt="Graha Kavach" style="display:block;border:0;width:168px;max-width:168px;height:auto"></a>
	</td></tr>
	<tr><td style="background:#131a22;padding:10px 24px;text-align:center;font:12px Arial,sans-serif">
		<a href="https://grahakavach.in/shop" style="color:#ffffff;text-decoration:none">Shop</a>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
		<a href="https://grahakavach.in/track-order" style="color:#ffffff;text-decoration:none">Track Order</a>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
		<a href="https://grahakavach.in/contact" style="color:#ffffff;text-decoration:none">Help</a>
	</td></tr>
	<tr><td id="header_wrapper" style="padding:28px 32px 4px;text-align:left">
		<h1 style="margin:0;color:#111827;font:bold 24px/1.3 Arial,sans-serif;text-align:left;text-shadow:none"><?php echo esc_html( $email_heading ); ?></h1>
		<div style="width:44px;height:3px;background:#d9480f;margin-top:12px;font-size:0;line-height:0">&nbsp;</div>
	</td></tr>
	<tr><td id="body_content" style="background:#ffffff">
		<table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%"><tr>
			<td id="body_content_inner_cell" valign="top" style="padding:18px 32px 30px">
				<div id="body_content_inner" style="text-align:left">
