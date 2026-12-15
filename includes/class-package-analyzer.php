<?php
/**
 * Reads a WooCommerce shipping package and works out weight, amount and quantity.
 *
 * @package WCWS
 */

defined( 'ABSPATH' ) || exit;

class WCWS_Package_Analyzer {

	/**
	 * Analyze a package.
	 *
	 * @param array $package WooCommerce shipping package.
	 * @param array $args {
	 *     @type float  $volumetric_divisor 0 disables volumetric weight (e.g. 5000 or 6000, dimensions in cm).
	 *     @type float  $default_weight     Weight (kg) used for products without a weight.
	 *     @type string $amount_basis       before_discount|after_discount.
	 *     @type bool   $amount_include_tax Count tax in the amount.
	 *     @type int[]  $exclude_categories Product category ids not counted for free shipping.
	 *     @type int[]  $exclude_classes    Shipping class ids not counted for free shipping.
	 * }
	 * @return array { weight: float, amount: float, quantity: int, package: array }
	 */
	public static function analyze( array $package, array $args ) {
		$args = wp_parse_args(
			$args,
			array(
				'volumetric_divisor' => 0,
				'default_weight'     => 0,
				'amount_basis'       => 'before_discount',
				'amount_include_tax' => false,
				'exclude_categories' => array(),
				'exclude_classes'    => array(),
			)
		);

		$exclude_categories = array_map( 'absint', (array) $args['exclude_categories'] );
		$exclude_classes    = array_map( 'absint', (array) $args['exclude_classes'] );
		$divisor            = (float) $args['volumetric_divisor'];

		$weight   = 0.0;
		$amount   = 0.0;
		$quantity = 0;
		$items    = array();

		$contents = isset( $package['contents'] ) ? (array) $package['contents'] : array();

		foreach ( $contents as $item ) {
			if ( empty( $item['data'] ) || ! is_a( $item['data'], 'WC_Product' ) ) {
				continue;
			}
			/** @var WC_Product $product */
			$product = $item['data'];
			$qty     = isset( $item['quantity'] ) ? (float) $item['quantity'] : 1;

			if ( ! $product->needs_shipping() ) {
				continue;
			}

			// ---- Weight -------------------------------------------------------
			$item_weight = $product->get_weight();
			$item_weight = ( '' === $item_weight || null === $item_weight )
				? (float) $args['default_weight']
				: (float) wc_get_weight( (float) $item_weight, 'kg' );

			if ( $divisor > 0 ) {
				$l = (float) $product->get_length();
				$w = (float) $product->get_width();
				$h = (float) $product->get_height();
				if ( $l > 0 && $w > 0 && $h > 0 ) {
					$volumetric  = wc_get_dimension( $l, 'cm' ) * wc_get_dimension( $w, 'cm' ) * wc_get_dimension( $h, 'cm' ) / $divisor;
					$item_weight = max( $item_weight, $volumetric );
				}
			}

			$weight += $item_weight * $qty;

			// Per-line summary for shipping class / category rules.
			$items[] = array(
				'class'  => (int) $product->get_shipping_class_id(),
				'cats'   => self::category_ids( $product ),
				'qty'    => $qty,
				'weight' => $item_weight * $qty,
			);

			// ---- Amount / quantity for free shipping --------------------------
			if ( self::is_excluded( $product, $exclude_categories, $exclude_classes ) ) {
				continue;
			}

			$quantity += (int) $qty;

			if ( 'after_discount' === $args['amount_basis'] ) {
				$line = isset( $item['line_total'] ) ? (float) $item['line_total'] : 0;
				$tax  = isset( $item['line_tax'] ) ? (float) $item['line_tax'] : 0;
			} else {
				$line = isset( $item['line_subtotal'] ) ? (float) $item['line_subtotal'] : 0;
				$tax  = isset( $item['line_subtotal_tax'] ) ? (float) $item['line_subtotal_tax'] : 0;
			}
			$amount += $line + ( $args['amount_include_tax'] ? $tax : 0 );
		}

		$result = array(
			'weight'   => round( $weight, 4 ),
			'amount'   => round( $amount, wc_get_price_decimals() ),
			'quantity' => $quantity,
			'items'    => $items,
			'package'  => $package,
		);

		/**
		 * Filter the context used for pricing and free-shipping conditions.
		 * Add your own keys here for custom conditions.
		 */
		return apply_filters( 'wcws_condition_context', $result, $package, $args );
	}

	/**
	 * Is the product excluded from free-shipping counting?
	 *
	 * @param WC_Product $product    Product.
	 * @param int[]      $categories Excluded category ids.
	 * @param int[]      $classes    Excluded shipping class ids.
	 * @return bool
	 */
	protected static function is_excluded( $product, array $categories, array $classes ) {
		if ( $classes && in_array( (int) $product->get_shipping_class_id(), $classes, true ) ) {
			return true;
		}
		if ( $categories ) {
			if ( array_intersect( self::category_ids( $product ), $categories ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Product category ids (variations use their parent's categories).
	 *
	 * @param WC_Product $product Product.
	 * @return int[]
	 */
	protected static function category_ids( $product ) {
		$id = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
		return array_map( 'absint', wc_get_product_term_ids( $id, 'product_cat' ) );
	}
}
