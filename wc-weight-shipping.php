<?php
/**
 * Plugin Name:       Weight Based Shipping for WooCommerce
 * Description:       Weight-based shipping rates (first kg + additional kg, or weight tables) with courier presets (J&T Express) and flexible free-shipping rules by order amount or quantity.
 * Version:           1.1.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * WC requires at least: 8.0
 * WC tested up to:   11.3
 * Text Domain:       wc-weight-shipping
 * Domain Path:       /languages
 * License:           MIT
 * License URI:       https://opensource.org/licenses/MIT
 *
 * @package WCWS
 */

defined( 'ABSPATH' ) || exit;

define( 'WCWS_VERSION', '1.1.0' );
define( 'WCWS_FILE', __FILE__ );
define( 'WCWS_DIR', plugin_dir_path( __FILE__ ) );
define( 'WCWS_URL', plugin_dir_url( __FILE__ ) );
define( 'WCWS_METHOD_ID', 'wcws_weight' );

// Pure-PHP core (no WordPress dependency, unit-testable).
require_once WCWS_DIR . 'includes/class-rate-calculator.php';
require_once WCWS_DIR . 'includes/conditions/interface-condition.php';
require_once WCWS_DIR . 'includes/conditions/class-condition-min-amount.php';
require_once WCWS_DIR . 'includes/conditions/class-condition-min-quantity.php';
require_once WCWS_DIR . 'includes/conditions/class-condition-max-weight.php';
require_once WCWS_DIR . 'includes/class-free-shipping-rules.php';
require_once WCWS_DIR . 'includes/class-surcharges.php';
require_once WCWS_DIR . 'includes/presets/interface-preset.php';
require_once WCWS_DIR . 'includes/presets/class-preset-jnt.php';
require_once WCWS_DIR . 'includes/class-registry.php';

/**
 * Declare compatibility with HPOS and Cart/Checkout blocks.
 */
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

/**
 * Boot once WooCommerce is loaded.
 */
add_action(
	'plugins_loaded',
	function () {
		load_plugin_textdomain( 'wc-weight-shipping', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );

		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action(
				'admin_notices',
				function () {
					echo '<div class="notice notice-error"><p>' . esc_html__( 'Weight Based Shipping requires WooCommerce to be installed and active.', 'wc-weight-shipping' ) . '</p></div>';
				}
			);
			return;
		}

		require_once WCWS_DIR . 'includes/class-package-analyzer.php';
		require_once WCWS_DIR . 'includes/class-shipping-method.php';
		require_once WCWS_DIR . 'includes/class-cart-notice.php';
		require_once WCWS_DIR . 'includes/class-admin.php';
		require_once WCWS_DIR . 'includes/class-zone-setup.php';

		add_filter(
			'woocommerce_shipping_methods',
			function ( $methods ) {
				$methods[ WCWS_METHOD_ID ] = 'WCWS_Shipping_Method';
				return $methods;
			}
		);

		WCWS_Cart_Notice::init();
		WCWS_Admin::init();
		WCWS_Zone_Setup::init();
	}
);
