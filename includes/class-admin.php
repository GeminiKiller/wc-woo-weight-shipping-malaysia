<?php
/**
 * Admin assets + plugin action links.
 *
 * @package WCWS
 */

defined( 'ABSPATH' ) || exit;

class WCWS_Admin {

	public static function init() {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WCWS_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Load JS/CSS on WooCommerce → Settings → Shipping.
	 *
	 * @param string $hook Page hook.
	 */
	public static function enqueue( $hook ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'woocommerce_page_wc-settings' !== $hook || ( isset( $_GET['tab'] ) && 'shipping' !== $_GET['tab'] ) || ! isset( $_GET['tab'] ) ) {
			return;
		}

		wp_enqueue_style( 'wcws-admin', WCWS_URL . 'assets/admin.css', array(), WCWS_VERSION );
		wp_enqueue_script( 'wcws-admin', WCWS_URL . 'assets/admin.js', array( 'jquery' ), WCWS_VERSION, true );

		$presets = array();
		foreach ( WCWS_Registry::presets() as $id => $preset ) {
			$presets[ $id ] = $preset->get_settings();
		}

		$conditions = array();
		foreach ( WCWS_Registry::conditions() as $id => $condition ) {
			$conditions[] = array(
				'id'    => $id,
				'label' => $condition->get_label(),
				'unit'  => $condition->get_unit(),
			);
		}

		wp_localize_script(
			'wcws-admin',
			'wcwsAdmin',
			array(
				'prefix'     => 'woocommerce_' . WCWS_METHOD_ID . '_',
				'presets'    => $presets,
				'conditions' => $conditions,
				'i18n'       => array(
					'choosePreset' => __( 'Please choose a preset first.', 'wc-weight-shipping' ),
					'confirm'      => __( 'Replace the current rates with this preset?', 'wc-weight-shipping' ),
					'loaded'       => __( 'Preset loaded. Review the values, then click Save.', 'wc-weight-shipping' ),
					'remove'       => __( 'Remove', 'wc-weight-shipping' ),
				),
			)
		);
	}

	/**
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift(
			$links,
			'<a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=shipping' ) ) . '">' . esc_html__( 'Shipping zones', 'wc-weight-shipping' ) . '</a>'
		);
		return $links;
	}
}
