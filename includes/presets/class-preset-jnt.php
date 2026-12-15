<?php
/**
 * J&T Express (Malaysia) rate presets.
 *
 * IMPORTANT: J&T does not publish a public rate API for regular merchants, so
 * these are editable starting values based on typical counter rates. Replace
 * them with your own contracted J&T rate card – after loading a preset every
 * value can be changed in the shipping method settings, or override the
 * numbers in code with the `wcws_jnt_rates` filter.
 *
 * @package WCWS
 */

defined( 'ABSPATH' ) || exit;

class WCWS_Preset_JNT implements WCWS_Preset {

	/** @var string */
	protected $route;

	/**
	 * @param string $route peninsular|to_east|within_east.
	 */
	public function __construct( $route ) {
		$this->route = $route;
	}

	/**
	 * Route => rates. Prices in the store currency (RM).
	 *
	 * @return array
	 */
	public static function rates() {
		$rates = array(
			'peninsular'  => array(
				'first_weight'     => 1,
				'first_price'      => 8.00,
				'additional_step'  => 1,
				'additional_price' => 2.00,
			),
			'to_east'     => array(
				'first_weight'     => 1,
				'first_price'      => 15.00,
				'additional_step'  => 1,
				'additional_price' => 10.00,
			),
			'within_east' => array(
				'first_weight'     => 1,
				'first_price'      => 9.00,
				'additional_step'  => 1,
				'additional_price' => 3.00,
			),
		);
		return function_exists( 'apply_filters' ) ? apply_filters( 'wcws_jnt_rates', $rates ) : $rates;
	}

	public function get_id() {
		return 'jnt_' . $this->route;
	}

	public function get_label() {
		$labels = array(
			'peninsular'  => __( 'J&T Express – Within Peninsular Malaysia', 'wc-weight-shipping' ),
			'to_east'     => __( 'J&T Express – Peninsular to Sabah / Sarawak / Labuan', 'wc-weight-shipping' ),
			'within_east' => __( 'J&T Express – Within Sabah / Sarawak', 'wc-weight-shipping' ),
		);
		return isset( $labels[ $this->route ] ) ? $labels[ $this->route ] : 'J&T Express';
	}

	public function get_settings() {
		$rates = self::rates();
		$rate  = isset( $rates[ $this->route ] ) ? $rates[ $this->route ] : $rates['peninsular'];

		return array_merge(
			array(
				'title'          => 'J&T Express',
				'pricing_mode'   => WCWS_Rate_Calculator::MODE_FIRST_ADDITIONAL,
				'max_weight'     => 50,
				'rate_table'     => array(),
				'table_overflow' => 'additional',
			),
			$rate
		);
	}
}
