<?php
/** Graha Kavach email footer: help block, then the editable footer text. */
defined( 'ABSPATH' ) || exit;
$s    = GK_Documents::settings();
$wa   = preg_replace( '/\D+/', '', $s['phone'] );
$text = trim( (string) apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text', '' ) ) );
?>
				</div>
			</td>
		</tr></table>
	</td></tr>
	<tr><td style="padding:18px 32px;background:#f6f7f9;border-top:1px solid #e3e6ea;text-align:center;font:13px/1.7 Arial,sans-serif;color:#2b3342">
		<strong>Need help with your order?</strong><br>
		<a href="mailto:<?php echo esc_attr( $s['support'] ); ?>" style="color:#b83c0c"><?php echo esc_html( $s['support'] ); ?></a>
		<?php if ( $wa ) : ?>&nbsp;·&nbsp; <a href="<?php echo esc_url( 'https://wa.me/' . $wa ); ?>" style="color:#b83c0c">WhatsApp <?php echo esc_html( $s['phone'] ); ?></a><?php endif; ?>
	</td></tr>
	<tr><td id="template_footer" style="padding:16px 24px;background:#131a22;border-radius:0 0 9px 9px;text-align:center;font:12px/1.7 Arial,sans-serif;color:#aeb6c2">
		<div id="credit">
			<?php echo esc_html( $s['footer'] ); ?><br>
			<?php if ( $text ) : ?><?php echo wp_kses_post( wpautop( wptexturize( $text ) ) ); ?><?php endif; ?>
			<a href="https://grahakavach.in" style="color:#ffffff;text-decoration:none">grahakavach.in</a>
		</div>
	</td></tr>
</table>
</div>
</td></tr></table>
</body>
</html>
