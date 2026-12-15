<?php
/**
 * The WooCommerce shipping method.
 *
 * @package WCWS
 */

defined( 'ABSPATH' ) || exit;

class WCWS_Shipping_Method extends WC_Shipping_Method {

	/**
	 * @param int $instance_id Shipping zone method instance id.
	 */
	public function __construct( $instance_id = 0 ) {
		parent::__construct( $instance_id );

		$this->id                 = WCWS_METHOD_ID;
		$this->method_title       = __( 'Weight Based Shipping', 'wc-weight-shipping' );
		$this->method_description = __( 'Charge shipping by parcel weight (e.g. J&T Express rates) with optional free shipping above an order amount or quantity.', 'wc-weight-shipping' );
		$this->supports           = array( 'shipping-zones', 'instance-settings', 'instance-settings-modal' );

		$this->init();
	}

	/**
	 * Load settings.
	 */
	public function init() {
		$this->instance_form_fields = $this->build_form_fields();
		$this->title                = $this->get_option( 'title' );
		$this->tax_status           = $this->get_option( 'tax_status' );

		add_action( 'woocommerce_update_options_shipping_' . $this->id, array( $this, 'process_admin_options' ) );
	}

	/* ---------------------------------------------------------------------
	 * Settings
	 * ------------------------------------------------------------------- */

	/**
	 * @return array
	 */
	protected function build_form_fields() {
		$currency = html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' );

		$categories = array();
		foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) ) as $term ) {
			if ( ! is_wp_error( $term ) && isset( $term->term_id ) ) {
				$categories[ $term->term_id ] = $term->name;
			}
		}

		$classes = array();
		foreach ( WC()->shipping()->get_shipping_classes() as $class ) {
			$classes[ $class->term_id ] = $class->name;
		}

		return array(
			'title'                   => array(
				'title'       => __( 'Method title', 'wc-weight-shipping' ),
				'type'        => 'text',
				'description' => __( 'Shown to customers at checkout.', 'wc-weight-shipping' ),
				'default'     => 'J&T Express',
				'desc_tip'    => true,
			),
			'tax_status'              => array(
				'title'   => __( 'Tax status', 'wc-weight-shipping' ),
				'type'    => 'select',
				'class'   => 'wc-enhanced-select',
				'default' => 'none',
				'options' => array(
					'taxable' => __( 'Taxable', 'wc-weight-shipping' ),
					'none'    => _x( 'None', 'Tax status', 'wc-weight-shipping' ),
				),
			),

			// ---------------------------------------------------------------- Preset.
			'preset'                  => array(
				'title'       => __( 'Courier preset', 'wc-weight-shipping' ),
				'type'        => 'wcws_preset',
				'description' => __( 'Fills in the rates below. You can edit everything afterwards. Remember to save.', 'wc-weight-shipping' ),
				'default'     => '',
			),

			// ---------------------------------------------------------------- Pricing.
			'pricing_title'           => array(
				'title' => __( 'Weight pricing', 'wc-weight-shipping' ),
				'type'  => 'title',
			),
			'pricing_mode'            => array(
				'title'   => __( 'Pricing mode', 'wc-weight-shipping' ),
				'type'    => 'select',
				'class'   => 'wcws-pricing-mode',
				'default' => WCWS_Rate_Calculator::MODE_FIRST_ADDITIONAL,
				'options' => array(
					WCWS_Rate_Calculator::MODE_FIRST_ADDITIONAL => __( 'First weight + each additional weight', 'wc-weight-shipping' ),
					WCWS_Rate_Calculator::MODE_TABLE            => __( 'Weight range table', 'wc-weight-shipping' ),
				),
			),
			'first_weight'            => array(
				'title'             => __( 'First weight (kg)', 'wc-weight-shipping' ),
				'type'              => 'text',
				'class'             => 'wc_input_decimal',
				'default'           => '1',
				'placeholder'       => '1',
			),
			'first_price'             => array(
				/* translators: %s currency symbol */
				'title'             => sprintf( __( 'First weight price (%s)', 'wc-weight-shipping' ), $currency ),
				'type'              => 'text',
				'class'             => 'wc_input_price',
				'default'           => '8.00',
			),
			'rate_table'              => array(
				'title'       => __( 'Weight ranges', 'wc-weight-shipping' ),
				'type'        => 'wcws_rate_table',
				'class'       => '',
				'description' => __( 'Each row applies to parcels up to (and including) its weight, starting after the previous row.', 'wc-weight-shipping' ),
				'default'     => array(),
			),
			'table_overflow'          => array(
				'title'   => __( 'Heavier than the last row', 'wc-weight-shipping' ),
				'type'    => 'select',
				'class'   => '',
				'default' => 'additional',
				'options' => array(
					'additional' => __( 'Last row price + additional weight price', 'wc-weight-shipping' ),
					'hide'       => __( 'Do not offer this method', 'wc-weight-shipping' ),
				),
			),
			'additional_step'         => array(
				'title'       => __( 'Additional weight step (kg)', 'wc-weight-shipping' ),
				'type'        => 'text',
				'class'       => 'wc_input_decimal',
				'default'     => '1',
				'description' => __( 'Every started step is charged in full (1.2 kg extra with a 1 kg step = 2 steps).', 'wc-weight-shipping' ),
				'desc_tip'    => true,
			),
			'additional_price'        => array(
				/* translators: %s currency symbol */
				'title'   => sprintf( __( 'Price per additional step (%s)', 'wc-weight-shipping' ), $currency ),
				'type'    => 'text',
				'class'   => 'wc_input_price',
				'default' => '2.00',
			),
			'handling_fee'            => array(
				'title'       => __( 'Handling fee', 'wc-weight-shipping' ),
				'type'        => 'text',
				'default'     => '',
				'placeholder' => __( 'e.g. 1.50 or 5%', 'wc-weight-shipping' ),
				'description' => __( 'Fixed amount, or a percentage of the shipping cost. Leave empty for none.', 'wc-weight-shipping' ),
				'desc_tip'    => true,
			),
			'min_cost'                => array(
				/* translators: %s currency symbol */
				'title'       => sprintf( __( 'Minimum charge (%s)', 'wc-weight-shipping' ), $currency ),
				'type'        => 'text',
				'class'       => 'wc_input_price',
				'default'     => '',
			),
			'max_cost'                => array(
				/* translators: %s currency symbol */
				'title'       => sprintf( __( 'Maximum charge (%s)', 'wc-weight-shipping' ), $currency ),
				'type'        => 'text',
				'class'       => 'wc_input_price',
				'default'     => '',
			),
			'max_weight'              => array(
				'title'       => __( 'Maximum parcel weight (kg)', 'wc-weight-shipping' ),
				'type'        => 'text',
				'class'       => 'wc_input_decimal',
				'default'     => '',
				'description' => __( 'Hide this method when the parcel is heavier. Leave empty for no limit.', 'wc-weight-shipping' ),
				'desc_tip'    => true,
			),
			'volumetric_divisor'      => array(
				'title'       => __( 'Volumetric weight', 'wc-weight-shipping' ),
				'type'        => 'select',
				'default'     => '0',
				'options'     => array(
					'0'    => __( 'Off: use actual weight only', 'wc-weight-shipping' ),
					'5000' => __( 'L × W × H (cm) ÷ 5000', 'wc-weight-shipping' ),
					'6000' => __( 'L × W × H (cm) ÷ 6000', 'wc-weight-shipping' ),
				),
				'description' => __( 'When on, each product is charged at the higher of its actual and volumetric weight.', 'wc-weight-shipping' ),
				'desc_tip'    => true,
			),
			'default_weight'          => array(
				'title'       => __( 'Weight for products without a weight (kg)', 'wc-weight-shipping' ),
				'type'        => 'text',
				'class'       => 'wc_input_decimal',
				'default'     => '0',
			),

			// ---------------------------------------------------------------- Class / category rules.
			'surcharge_title'         => array(
				'title'       => __( 'Shipping class & category rules', 'wc-weight-shipping' ),
				'type'        => 'title',
				'description' => __( 'Add extra charges for bulky or fragile products, or hide this method for products it cannot carry.', 'wc-weight-shipping' ),
			),
			'surcharges'              => array(
				'title'       => __( 'Rules', 'wc-weight-shipping' ),
				'type'        => 'wcws_surcharges',
				'default'     => array(),
				'description' => __( 'Per order: charged once if any matching product is in the cart. Per item: times the quantity. Per kg: per started kg of matching products. A product matching several rules gets every charge.', 'wc-weight-shipping' ),
			),
			'surcharges_when_free'    => array(
				'title'   => __( 'When shipping is free', 'wc-weight-shipping' ),
				'type'    => 'checkbox',
				'label'   => __( 'Still charge these extras when free shipping applies', 'wc-weight-shipping' ),
				'default' => 'no',
			),

			// ---------------------------------------------------------------- Free shipping.
			'free_title'              => array(
				'title' => __( 'Free shipping', 'wc-weight-shipping' ),
				'type'  => 'title',
			),
			'free_enabled'            => array(
				'title'   => __( 'Enable free shipping rules', 'wc-weight-shipping' ),
				'type'    => 'checkbox',
				'label'   => __( 'Make this method free when the conditions below are met', 'wc-weight-shipping' ),
				'default' => 'no',
			),
			'free_conditions'         => array(
				'title'   => __( 'Conditions', 'wc-weight-shipping' ),
				'type'    => 'wcws_conditions',
				'default' => array(
					array(
						'type'  => 'min_amount',
						'value' => '150',
					),
				),
			),
			'free_logic'              => array(
				'title'   => __( 'Match', 'wc-weight-shipping' ),
				'type'    => 'select',
				'default' => WCWS_Free_Shipping_Rules::LOGIC_ANY,
				'options' => array(
					WCWS_Free_Shipping_Rules::LOGIC_ANY => __( 'ANY condition (amount OR quantity)', 'wc-weight-shipping' ),
					WCWS_Free_Shipping_Rules::LOGIC_ALL => __( 'ALL conditions (amount AND quantity)', 'wc-weight-shipping' ),
				),
			),
			'free_amount_basis'       => array(
				'title'   => __( 'Order amount is counted', 'wc-weight-shipping' ),
				'type'    => 'select',
				'default' => 'before_discount',
				'options' => array(
					'before_discount' => __( 'Before coupon discounts', 'wc-weight-shipping' ),
					'after_discount'  => __( 'After coupon discounts', 'wc-weight-shipping' ),
				),
			),
			'free_amount_include_tax' => array(
				'title'   => __( 'Include tax in amount', 'wc-weight-shipping' ),
				'type'    => 'checkbox',
				'label'   => __( 'Count product tax towards the order amount', 'wc-weight-shipping' ),
				'default' => 'no',
			),
			'free_exclude_categories' => array(
				'title'       => __( 'Do not count these categories', 'wc-weight-shipping' ),
				'type'        => 'multiselect',
				'class'       => 'wc-enhanced-select',
				'options'     => $categories,
				'default'     => array(),
				'description' => __( 'Products in these categories do not count towards the amount or quantity.', 'wc-weight-shipping' ),
				'desc_tip'    => true,
			),
			'free_exclude_classes'    => array(
				'title'       => __( 'Do not count these shipping classes', 'wc-weight-shipping' ),
				'type'        => 'multiselect',
				'class'       => 'wc-enhanced-select',
				'options'     => $classes,
				'default'     => array(),
			),
			'free_coupon'             => array(
				'title'   => __( 'Free shipping coupons', 'wc-weight-shipping' ),
				'type'    => 'checkbox',
				'label'   => __( 'Also make this method free when a coupon with "Allow free shipping" is applied', 'wc-weight-shipping' ),
				'default' => 'yes',
			),
			'free_label'              => array(
				'title'       => __( 'Label when free', 'wc-weight-shipping' ),
				'type'        => 'text',
				'default'     => '{title} (Free)',
				'description' => __( '{title} is replaced with the method title.', 'wc-weight-shipping' ),
				'desc_tip'    => true,
			),
			'free_notice'             => array(
				'title'   => __( 'Progress notice', 'wc-weight-shipping' ),
				'type'    => 'checkbox',
				'label'   => __( 'Show "add X more for free shipping" on the cart and checkout', 'wc-weight-shipping' ),
				'default' => 'yes',
			),
			'free_notice_text'        => array(
				'title'       => __( 'Notice text', 'wc-weight-shipping' ),
				'type'        => 'text',
				'default'     => __( 'Add {remaining} to get FREE shipping!', 'wc-weight-shipping' ),
				'description' => __( '{remaining} becomes e.g. "RM23.00 more" or "2 more items".', 'wc-weight-shipping' ),
				'desc_tip'    => true,
			),
		);
	}

	/* ---------------------------------------------------------------------
	 * Custom field types (rendered in the shipping zone modal)
	 * ------------------------------------------------------------------- */

	/**
	 * Wrap custom field markup in a standard settings row.
	 *
	 * @param string $key   Field key.
	 * @param array  $data  Field data.
	 * @param string $inner Field markup.
	 * @return string
	 */
	protected function wrap_row( $key, $data, $inner ) {
		$field_key = $this->get_field_key( $key );
		$data      = wp_parse_args( $data, array( 'title' => '', 'class' => '', 'description' => '' ) );
		ob_start();
		?>
		<tr valign="top" class="wcws-row <?php echo esc_attr( $data['class'] ); ?>">
			<th scope="row" class="titledesc">
				<label for="<?php echo esc_attr( $field_key ); ?>"><?php echo wp_kses_post( $data['title'] ); ?></label>
			</th>
			<td class="forminp">
				<div class="wcws-field" data-field="<?php echo esc_attr( $key ); ?>">
					<?php echo $inner; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped by callers. ?>
					<?php if ( $data['description'] ) : ?>
						<p class="description"><?php echo wp_kses_post( $data['description'] ); ?></p>
					<?php endif; ?>
				</div>
			</td>
		</tr>
		<?php
		return ob_get_clean();
	}

	/**
	 * Preset picker.
	 *
	 * @param string $key  Field key.
	 * @param array  $data Field data.
	 * @return string
	 */
	public function generate_wcws_preset_html( $key, $data ) {
		$field_key = $this->get_field_key( $key );
		ob_start();
		?>
		<select id="<?php echo esc_attr( $field_key ); ?>" class="wcws-preset-select" style="min-width:320px">
			<option value=""><?php esc_html_e( 'Choose a preset…', 'wc-weight-shipping' ); ?></option>
			<?php foreach ( WCWS_Registry::presets() as $preset ) : ?>
				<option value="<?php echo esc_attr( $preset->get_id() ); ?>"><?php echo esc_html( $preset->get_label() ); ?></option>
			<?php endforeach; ?>
		</select>
		<button type="button" class="button wcws-load-preset"><?php esc_html_e( 'Load preset', 'wc-weight-shipping' ); ?></button>
		<?php
		return $this->wrap_row( $key, $data, ob_get_clean() );
	}

	/**
	 * Weight range table. Rows are kept in a hidden JSON input so they survive
	 * WooCommerce's modal form serialisation.
	 *
	 * @param string $key  Field key.
	 * @param array  $data Field data.
	 * @return string
	 */
	public function generate_wcws_rate_table_html( $key, $data ) {
		$field_key = $this->get_field_key( $key );
		$rows      = WCWS_Rate_Calculator::normalize_table( $this->get_option( $key, array() ) );
		$currency  = html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' );
		ob_start();
		?>
		<div class="wcws-repeater" data-kind="rate_table">
			<input type="hidden" class="wcws-json" name="<?php echo esc_attr( $field_key ); ?>" id="<?php echo esc_attr( $field_key ); ?>" value="<?php echo esc_attr( wp_json_encode( $rows ) ); ?>" />
			<table class="widefat wcws-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Up to weight (kg)', 'wc-weight-shipping' ); ?></th>
						<?php /* translators: %s currency symbol */ ?>
						<th><?php echo esc_html( sprintf( __( 'Price (%s)', 'wc-weight-shipping' ), $currency ) ); ?></th>
						<th></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $rows as $row ) : ?>
						<tr>
							<td><input type="text" class="wcws-f-max" value="<?php echo esc_attr( $row['max'] ); ?>" placeholder="1" /></td>
							<td><input type="text" class="wcws-f-price" value="<?php echo esc_attr( $row['price'] ); ?>" placeholder="0.00" /></td>
							<td><button type="button" class="button-link wcws-remove" aria-label="<?php esc_attr_e( 'Remove row', 'wc-weight-shipping' ); ?>">&times;</button></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<p><button type="button" class="button wcws-add"><?php esc_html_e( '+ Add weight range', 'wc-weight-shipping' ); ?></button></p>
		</div>
		<?php
		return $this->wrap_row( $key, $data, ob_get_clean() );
	}

	/**
	 * Free shipping condition list.
	 *
	 * @param string $key  Field key.
	 * @param array  $data Field data.
	 * @return string
	 */
	public function generate_wcws_conditions_html( $key, $data ) {
		$field_key  = $this->get_field_key( $key );
		$engine     = WCWS_Registry::rules_engine();
		$rows       = $engine->normalize( $this->get_option( $key, array() ) );
		$conditions = WCWS_Registry::conditions();
		ob_start();
		?>
		<div class="wcws-repeater" data-kind="conditions">
			<input type="hidden" class="wcws-json" name="<?php echo esc_attr( $field_key ); ?>" id="<?php echo esc_attr( $field_key ); ?>" value="<?php echo esc_attr( wp_json_encode( $rows ) ); ?>" />
			<table class="widefat wcws-table">
				<tbody>
					<?php foreach ( $rows as $row ) : ?>
						<tr>
							<td>
								<select class="wcws-f-type">
									<?php foreach ( $conditions as $condition ) : ?>
										<option value="<?php echo esc_attr( $condition->get_id() ); ?>" data-unit="<?php echo esc_attr( $condition->get_unit() ); ?>" <?php selected( $row['type'], $condition->get_id() ); ?>><?php echo esc_html( $condition->get_label() ); ?></option>
									<?php endforeach; ?>
								</select>
							</td>
							<td><input type="text" class="wcws-f-value" value="<?php echo esc_attr( $row['value'] ); ?>" /> <span class="wcws-unit"><?php echo esc_html( $conditions[ $row['type'] ]->get_unit() ); ?></span></td>
							<td><button type="button" class="button-link wcws-remove" aria-label="<?php esc_attr_e( 'Remove condition', 'wc-weight-shipping' ); ?>">&times;</button></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<p><button type="button" class="button wcws-add"><?php esc_html_e( '+ Add condition', 'wc-weight-shipping' ); ?></button></p>
		</div>
		<?php
		return $this->wrap_row( $key, $data, ob_get_clean() );
	}

	/**
	 * Targets for shipping class / category rules, grouped for a <select>.
	 *
	 * @return array [ group label => [ target => label ] ]
	 */
	public static function surcharge_targets() {
		$classes = array( 'class:0' => __( 'No shipping class', 'wc-weight-shipping' ) );
		foreach ( WC()->shipping()->get_shipping_classes() as $class ) {
			$classes[ 'class:' . $class->term_id ] = $class->name;
		}

		$cats  = array();
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
			)
		);
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$cats[ 'cat:' . $term->term_id ] = $term->name;
			}
		}

		return array(
			__( 'Shipping class', 'wc-weight-shipping' ) => $classes,
			__( 'Category', 'wc-weight-shipping' )       => $cats,
		);
	}

	/**
	 * Labels for surcharge rule types.
	 *
	 * @return array
	 */
	public static function surcharge_type_labels() {
		$currency = html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' );
		return array(
			/* translators: %s currency symbol */
			WCWS_Surcharges::TYPE_ORDER => sprintf( __( 'Add %s per order', 'wc-weight-shipping' ), $currency ),
			/* translators: %s currency symbol */
			WCWS_Surcharges::TYPE_ITEM  => sprintf( __( 'Add %s per item', 'wc-weight-shipping' ), $currency ),
			/* translators: %s currency symbol */
			WCWS_Surcharges::TYPE_KG    => sprintf( __( 'Add %s per kg', 'wc-weight-shipping' ), $currency ),
			WCWS_Surcharges::TYPE_HIDE  => __( 'Hide this method', 'wc-weight-shipping' ),
		);
	}

	/**
	 * Shipping class / category rules.
	 *
	 * @param string $key  Field key.
	 * @param array  $data Field data.
	 * @return string
	 */
	public function generate_wcws_surcharges_html( $key, $data ) {
		$field_key = $this->get_field_key( $key );
		$rows      = WCWS_Surcharges::normalize( $this->get_option( $key, array() ) );
		$targets   = self::surcharge_targets();
		$types     = self::surcharge_type_labels();
		ob_start();
		?>
		<div class="wcws-repeater" data-kind="surcharges">
			<input type="hidden" class="wcws-json" name="<?php echo esc_attr( $field_key ); ?>" id="<?php echo esc_attr( $field_key ); ?>" value="<?php echo esc_attr( wp_json_encode( $rows ) ); ?>" />
			<table class="widefat wcws-table">
				<tbody>
					<?php foreach ( $rows as $row ) : ?>
						<tr>
							<td>
								<select class="wcws-f-target">
									<?php foreach ( $targets as $group => $options ) : ?>
										<optgroup label="<?php echo esc_attr( $group ); ?>">
											<?php foreach ( $options as $value => $label ) : ?>
												<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $row['target'], $value ); ?>><?php echo esc_html( $label ); ?></option>
											<?php endforeach; ?>
										</optgroup>
									<?php endforeach; ?>
								</select>
							</td>
							<td>
								<select class="wcws-f-stype">
									<?php foreach ( $types as $value => $label ) : ?>
										<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $row['type'], $value ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</td>
							<td><input type="text" class="wcws-f-amount" value="<?php echo esc_attr( WCWS_Surcharges::TYPE_HIDE === $row['type'] ? '' : $row['amount'] ); ?>" placeholder="0.00" <?php disabled( WCWS_Surcharges::TYPE_HIDE, $row['type'] ); ?> /></td>
							<td><button type="button" class="button-link wcws-remove" aria-label="<?php esc_attr_e( 'Remove rule', 'wc-weight-shipping' ); ?>">&times;</button></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<p><button type="button" class="button wcws-add"><?php esc_html_e( '+ Add rule', 'wc-weight-shipping' ); ?></button></p>
		</div>
		<?php
		return $this->wrap_row( $key, $data, ob_get_clean() );
	}

	/**
	 * @param string $key   Key.
	 * @param mixed  $value Posted JSON.
	 * @return array
	 */
	public function validate_wcws_surcharges_field( $key, $value ) {
		return WCWS_Surcharges::normalize( self::decode_json( $value ) );
	}

	/**
	 * The preset picker is a UI helper only; never store anything.
	 *
	 * @param string $key   Key.
	 * @param mixed  $value Value.
	 * @return string
	 */
	public function validate_wcws_preset_field( $key, $value ) {
		return '';
	}

	/**
	 * @param string $key   Key.
	 * @param mixed  $value Posted JSON.
	 * @return array
	 */
	public function validate_wcws_rate_table_field( $key, $value ) {
		return WCWS_Rate_Calculator::normalize_table( self::decode_json( $value ) );
	}

	/**
	 * @param string $key   Key.
	 * @param mixed  $value Posted JSON.
	 * @return array
	 */
	public function validate_wcws_conditions_field( $key, $value ) {
		$rows = WCWS_Registry::rules_engine()->normalize( self::decode_json( $value ) );
		foreach ( $rows as &$row ) {
			$row['value'] = wc_format_decimal( $row['value'] );
		}
		return $rows;
	}

	/**
	 * @param mixed $value JSON string or array.
	 * @return array
	 */
	protected static function decode_json( $value ) {
		if ( is_array( $value ) ) {
			return $value;
		}
		$decoded = json_decode( (string) $value, true );
		return is_array( $decoded ) ? $decoded : array();
	}

	/* ---------------------------------------------------------------------
	 * Calculation
	 * ------------------------------------------------------------------- */

	/**
	 * Settings for WCWS_Rate_Calculator.
	 *
	 * @return array
	 */
	public function get_calculator_config() {
		$config = array();
		foreach ( array_keys( WCWS_Rate_Calculator::defaults() ) as $key ) {
			$config[ $key ] = $this->get_option( $key );
		}
		return $config;
	}

	/**
	 * Context (weight / amount / quantity) for a package.
	 *
	 * @param array $package Package.
	 * @return array
	 */
	public function get_context( $package ) {
		return WCWS_Package_Analyzer::analyze(
			$package,
			array(
				'volumetric_divisor' => (float) $this->get_option( 'volumetric_divisor', 0 ),
				'default_weight'     => WCWS_Rate_Calculator::num( $this->get_option( 'default_weight', 0 ) ),
				'amount_basis'       => $this->get_option( 'free_amount_basis', 'before_discount' ),
				'amount_include_tax' => 'yes' === $this->get_option( 'free_amount_include_tax', 'no' ),
				'exclude_categories' => (array) $this->get_option( 'free_exclude_categories', array() ),
				'exclude_classes'    => (array) $this->get_option( 'free_exclude_classes', array() ),
			)
		);
	}

	/**
	 * Is there a valid coupon granting free shipping?
	 *
	 * @param array $package Package.
	 * @return bool
	 */
	protected function has_free_shipping_coupon( $package ) {
		$codes = ! empty( $package['applied_coupons'] ) ? $package['applied_coupons'] : ( WC()->cart ? WC()->cart->get_applied_coupons() : array() );
		foreach ( (array) $codes as $code ) {
			$coupon = new WC_Coupon( $code );
			if ( $coupon->get_id() && $coupon->get_free_shipping() ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Does this package ship free?
	 *
	 * @param array $package Package.
	 * @param array $context Context from get_context().
	 * @return bool
	 */
	public function is_free( $package, $context ) {
		$free = false;
		if ( 'yes' === $this->get_option( 'free_enabled', 'no' ) ) {
			$free = WCWS_Registry::rules_engine()->qualifies(
				$this->get_option( 'free_conditions', array() ),
				$this->get_option( 'free_logic', WCWS_Free_Shipping_Rules::LOGIC_ANY ),
				$context
			);
		}
		if ( ! $free && 'yes' === $this->get_option( 'free_coupon', 'yes' ) ) {
			$free = $this->has_free_shipping_coupon( $package );
		}
		return (bool) apply_filters( 'wcws_is_free_shipping', $free, $context, $this, $package );
	}

	/**
	 * What's missing for free shipping (for the cart notice).
	 *
	 * @param array $package Package.
	 * @return array Same shape as WCWS_Free_Shipping_Rules::remaining().
	 */
	public function get_free_shipping_remaining( $package ) {
		if ( 'yes' !== $this->get_option( 'free_enabled', 'no' ) || 'yes' !== $this->get_option( 'free_notice', 'yes' ) ) {
			return array();
		}
		$context = $this->get_context( $package );
		if ( null === WCWS_Rate_Calculator::calculate( $context['weight'], $this->get_calculator_config() )
			|| $this->get_surcharge( $context )['hide']
			|| $this->is_free( $package, $context ) ) {
			return array();
		}
		return WCWS_Registry::rules_engine()->remaining(
			$this->get_option( 'free_conditions', array() ),
			$this->get_option( 'free_logic', WCWS_Free_Shipping_Rules::LOGIC_ANY ),
			$context
		);
	}

	/**
	 * Shipping class / category rules for a context.
	 *
	 * @param array $context Context from get_context().
	 * @return array { cost: float, hide: bool }
	 */
	public function get_surcharge( $context ) {
		return WCWS_Surcharges::calculate(
			$this->get_option( 'surcharges', array() ),
			isset( $context['items'] ) ? $context['items'] : array()
		);
	}

	/**
	 * Calculate shipping for a package.
	 *
	 * @param array $package Package.
	 */
	public function calculate_shipping( $package = array() ) {
		$context = $this->get_context( $package );
		$cost    = WCWS_Rate_Calculator::calculate( $context['weight'], $this->get_calculator_config() );

		if ( null === $cost ) {
			return; // Too heavy / no matching range: don't offer.
		}

		$surcharge = $this->get_surcharge( $context );
		if ( $surcharge['hide'] ) {
			return; // A shipping class / category rule hides this method.
		}
		$cost += $surcharge['cost'];

		// WooCommerce stores "J&T" as "J&amp;T"; keep labels plain so emails/order items read correctly.
		$title = str_replace( '&amp;', '&', $this->get_title() );
		$label = $title;

		if ( $this->is_free( $package, $context ) ) {
			$cost = 'yes' === $this->get_option( 'surcharges_when_free', 'no' ) ? $surcharge['cost'] : 0;
			if ( $cost <= 0 ) {
				$label = str_replace( array( '{title}', '&amp;' ), array( $title, '&' ), $this->get_option( 'free_label', '{title} (Free)' ) );
			}
		}

		$cost = apply_filters( 'wcws_shipping_cost', $cost, $context, $this, $package );
		if ( null === $cost || false === $cost ) {
			return;
		}

		$this->add_rate(
			array(
				'id'        => $this->get_rate_id(),
				'label'     => $label,
				'cost'      => (float) $cost,
				'package'   => $package,
				'meta_data' => array(
					/* translators: shipping rate meta label */
					__( 'Chargeable weight', 'wc-weight-shipping' ) => wc_format_localized_decimal( $context['weight'] ) . ' kg',
				),
			)
		);
	}
}
