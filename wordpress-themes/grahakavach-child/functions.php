<?php
/**
 * Graha Kavach store code. The storefront is Next.js; this theme only extends
 * the WordPress/WooCommerce back office.
 */
defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	static function () {
		// While the old plugin is still active it owns these classes; stay out of its way.
		if ( ! class_exists( 'WooCommerce' ) || class_exists( 'GK_Part_Payment', false ) ) {
			return;
		}
		foreach ( array( 'part-payment', 'sales-tools', 'documents', 'emails', 'pdf' ) as $part ) {
			require_once __DIR__ . "/inc/class-gk-$part.php";
		}
		GK_Part_Payment::init();
		GK_Sales_Tools::init();
		GK_Documents::init();
		GK_PDF::init();
		GK_Emails::init();
	}
);
