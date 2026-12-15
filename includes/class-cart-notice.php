<?php
/**
 * "Add RM X more to get FREE shipping!" notice.
 *
 * Classic cart/checkout: rendered inside the totals areas so it refreshes
 * automatically when the cart or address changes.
 * Block cart/checkout: inserted above the block by assets/frontend.js (the block
 * markup itself is never modified) and refreshed live as the cart changes.
 * Anywhere else: [wcws_free_shipping_notice] shortcode.
 *
 * @package WCWS
 */

defined( 'ABSPATH' ) || exit;

class WCWS_Cart_Notice {

	public static function init() {
		add_action( 'woocommerce_before_cart_totals', array( __CLASS__, 'render_cart' ) );
		add_action( 'woocommerce_review_order_before_shipping', array( __CLASS__, 'render_checkout_row' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_block_script' ) );
		add_shortcode( 'wcws_free_shipping_notice', array( __CLASS__, 'shortcode' ) );
		add_action( 'wc_ajax_wcws_free_shipping_notice', array( __CLASS__, 'ajax' ) );
	}

	/**
	 * Build the notice text for the current cart, or '' when nothing to say.
	 *
	 * @return string
	 */
	public static function get_message() {
		if ( ! function_exists( 'WC' ) || ! WC()->cart || WC()->cart->is_empty() || ! WC()->cart->needs_shipping() ) {
			return '';
		}

		$best = null;

		foreach ( WC()->cart->get_shipping_packages() as $package ) {
			$zone = WC_Shipping_Zones::get_zone_matching_package( $package );
			foreach ( $zone->get_shipping_methods( true ) as $method ) {
				if ( ! $method instanceof WCWS_Shipping_Method ) {
					continue;
				}
				$remaining = $method->get_free_shipping_remaining( $package );
				if ( empty( $remaining ) ) {
					continue;
				}
				// Prefer the method that needs the smallest extra spend.
				$score = isset( $remaining['min_amount'] ) ? $remaining['min_amount'] : PHP_INT_MAX;
				if ( null === $best || $score < $best['score'] ) {
					$best = array(
						'score'     => $score,
						'remaining' => $remaining,
						'method'    => $method,
					);
				}
			}
		}

		if ( null === $best ) {
			return '';
		}

		$parts = array();
		foreach ( $best['remaining'] as $type => $left ) {
			if ( 'min_amount' === $type ) {
				/* translators: %s amount, e.g. RM23.00 */
				$parts[] = sprintf( __( '%s more', 'wc-weight-shipping' ), html_entity_decode( wp_strip_all_tags( wc_price( $left ) ), ENT_QUOTES, 'UTF-8' ) );
			} elseif ( 'min_quantity' === $type ) {
				/* translators: %d number of items */
				$parts[] = sprintf( _n( '%d more item', '%d more items', (int) $left, 'wc-weight-shipping' ), (int) $left );
			} else {
				$part = apply_filters( 'wcws_notice_remaining_part', '', $type, $left );
				if ( $part ) {
					$parts[] = $part;
				}
			}
		}

		if ( empty( $parts ) ) {
			return '';
		}

		$glue = WCWS_Free_Shipping_Rules::LOGIC_ALL === $best['method']->get_option( 'free_logic' )
			? ' ' . __( 'and', 'wc-weight-shipping' ) . ' '
			: ' ' . __( 'or', 'wc-weight-shipping' ) . ' ';

		$text    = $best['method']->get_option( 'free_notice_text', __( 'Add {remaining} to get FREE shipping!', 'wc-weight-shipping' ) );
		$message = str_replace( '{remaining}', implode( $glue, $parts ), $text );

		return apply_filters( 'wcws_free_shipping_notice', $message, $best['remaining'], $best['method'] );
	}

	/**
	 * @return string
	 */
	protected static function html() {
		$message = self::get_message();
		return $message ? '<div class="woocommerce-info wcws-free-notice" role="status">' . esc_html( $message ) . '</div>' : '';
	}

	public static function render_cart() {
		echo self::html(); // phpcs:ignore WordPress.Security.EscapeOutput
	}

	public static function render_checkout_row() {
		$message = self::get_message();
		if ( $message ) {
			echo '<tr class="wcws-free-notice-row"><td colspan="2"><div class="woocommerce-info wcws-free-notice" role="status">' . esc_html( $message ) . '</div></td></tr>';
		}
	}

	/**
	 * Block-based Cart / Checkout: load the script that shows and refreshes the notice.
	 *
	 * Never prepend HTML to the block output itself: WooCommerce mounts the
	 * Cart/Checkout app on the first element of that output, so extra markup
	 * there leaves the checkout stuck on its loading skeleton.
	 */
	public static function enqueue_block_script() {
		if ( ! ( is_cart() || is_checkout() ) || ! function_exists( 'has_block' ) ) {
			return;
		}
		$page_id = is_cart() ? wc_get_page_id( 'cart' ) : wc_get_page_id( 'checkout' );
		$post    = get_post( get_queried_object_id() ? get_queried_object_id() : $page_id );
		if ( ! $post || ! ( has_block( 'woocommerce/cart', $post ) || has_block( 'woocommerce/checkout', $post ) ) ) {
			return;
		}

		wp_enqueue_script( 'wcws-frontend', WCWS_URL . 'assets/frontend.js', array( 'wp-data' ), WCWS_VERSION, true );
		wp_localize_script(
			'wcws-frontend',
			'wcwsNotice',
			array(
				'url'  => WC_AJAX::get_endpoint( 'wcws_free_shipping_notice' ),
				'html' => self::html(),
			)
		);
	}

	/**
	 * Return fresh notice HTML for the block cart/checkout.
	 */
	public static function ajax() {
		nocache_headers();
		wp_send_json( array( 'html' => self::html() ) );
	}

	/**
	 * @return string
	 */
	public static function shortcode() {
		return self::html();
	}
}
