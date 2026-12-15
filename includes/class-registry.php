<?php
/**
 * Central place to fetch (filterable) presets and free-shipping conditions.
 *
 * @package WCWS
 */

defined( 'ABSPATH' ) || exit;

class WCWS_Registry {

	/**
	 * @return WCWS_Preset[] keyed by id.
	 */
	public static function presets() {
		$presets = array(
			new WCWS_Preset_JNT( 'peninsular' ),
			new WCWS_Preset_JNT( 'to_east' ),
			new WCWS_Preset_JNT( 'within_east' ),
		);

		if ( function_exists( 'apply_filters' ) ) {
			$presets = apply_filters( 'wcws_presets', $presets );
		}

		$out = array();
		foreach ( (array) $presets as $preset ) {
			if ( $preset instanceof WCWS_Preset ) {
				$out[ $preset->get_id() ] = $preset;
			}
		}
		return $out;
	}

	/**
	 * @return WCWS_Condition[] keyed by id.
	 */
	public static function conditions() {
		$conditions = array(
			new WCWS_Condition_Min_Amount(),
			new WCWS_Condition_Min_Quantity(),
			new WCWS_Condition_Max_Weight(),
		);

		if ( function_exists( 'apply_filters' ) ) {
			$conditions = apply_filters( 'wcws_free_shipping_conditions', $conditions );
		}

		$out = array();
		foreach ( (array) $conditions as $condition ) {
			if ( $condition instanceof WCWS_Condition ) {
				$out[ $condition->get_id() ] = $condition;
			}
		}
		return $out;
	}

	/**
	 * @return WCWS_Free_Shipping_Rules
	 */
	public static function rules_engine() {
		return new WCWS_Free_Shipping_Rules( array_values( self::conditions() ) );
	}
}
