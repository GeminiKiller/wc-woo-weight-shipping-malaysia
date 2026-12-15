<?php
/**
 * One-click Malaysia shipping zones (Peninsular + East Malaysia) with
 * Weight Based Shipping and the matching J&T Express preset.
 *
 * Shown as a notice on WooCommerce > Settings > Shipping for Malaysian stores
 * that do not use this method yet, and always reachable from the
 * "Malaysia zone setup" link on the Plugins screen.
 *
 * @package WCWS
 */

defined( 'ABSPATH' ) || exit;

class WCWS_Zone_Setup {

	const DISMISS_OPTION = 'wcws_zone_setup_dismissed';

	const PENINSULAR = array( 'JHR', 'KDH', 'KTN', 'MLK', 'NSN', 'PHG', 'PNG', 'PRK', 'PLS', 'SGR', 'TRG', 'KUL', 'PJY' );
	const EAST       = array( 'SBH', 'SWK', 'LBN' );

	public static function init() {
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
		add_action( 'admin_post_wcws_setup_zones', array( __CLASS__, 'handle_setup' ) );
		add_action( 'admin_post_wcws_dismiss_zone_setup', array( __CLASS__, 'handle_dismiss' ) );
	}

	/**
	 * URL of the shipping zones screen.
	 *
	 * @param array $args Extra query args.
	 * @return string
	 */
	public static function shipping_url( $args = array() ) {
		return add_query_arg( $args, admin_url( 'admin.php?page=wc-settings&tab=shipping' ) );
	}

	/**
	 * Is the store based in East Malaysia?
	 *
	 * @return bool
	 */
	protected static function store_in_east() {
		$base = explode( ':', (string) get_option( 'woocommerce_default_country', '' ) );
		return isset( $base[1] ) && in_array( $base[1], self::EAST, true );
	}

	/**
	 * Does any zone already use Weight Based Shipping?
	 *
	 * @return bool
	 */
	protected static function method_in_use() {
		$zones   = WC_Shipping_Zones::get_zones();
		$zones[] = array( 'zone_id' => 0 );
		foreach ( $zones as $zone ) {
			foreach ( ( new WC_Shipping_Zone( $zone['zone_id'] ) )->get_shipping_methods() as $method ) {
				if ( WCWS_METHOD_ID === $method->id ) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * Notice on the shipping zones list.
	 */
	public static function notice() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( ! current_user_can( 'manage_woocommerce' ) || ! isset( $_GET['page'], $_GET['tab'] ) || 'wc-settings' !== $_GET['page'] || 'shipping' !== $_GET['tab'] || ! empty( $_GET['zone_id'] ) || ! empty( $_GET['section'] ) ) {
			return;
		}

		if ( isset( $_GET['wcws_setup_done'] ) ) {
			self::result_notice();
			return;
		}

		$forced = ! empty( $_GET['wcws_setup'] );
		// phpcs:enable

		if ( ! $forced ) {
			$country = explode( ':', (string) get_option( 'woocommerce_default_country', '' ) )[0];
			if ( 'MY' !== $country || 'yes' === get_option( self::DISMISS_OPTION ) || self::method_in_use() ) {
				return;
			}
		}

		$east = self::store_in_east();
		?>
		<div class="notice notice-info wcws-setup-notice">
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="wcws_setup_zones" />
				<?php wp_nonce_field( 'wcws_setup_zones' ); ?>
				<p><strong><?php esc_html_e( 'Weight Based Shipping: set up Malaysia zones', 'wc-weight-shipping' ); ?></strong></p>
				<p><?php esc_html_e( 'Creates "Peninsular Malaysia" and "East Malaysia" (Sabah, Sarawak, Labuan) shipping zones with J&T Express weight rates loaded. You can edit the rates and turn on free shipping afterwards.', 'wc-weight-shipping' ); ?></p>
				<p>
					<label for="wcws-origin"><?php esc_html_e( 'I ship from:', 'wc-weight-shipping' ); ?></label>
					<select name="origin" id="wcws-origin">
						<option value="peninsular" <?php selected( ! $east ); ?>><?php esc_html_e( 'Peninsular Malaysia', 'wc-weight-shipping' ); ?></option>
						<option value="east" <?php selected( $east ); ?>><?php esc_html_e( 'Sabah / Sarawak', 'wc-weight-shipping' ); ?></option>
					</select>
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Create zones', 'wc-weight-shipping' ); ?></button>
					<?php if ( ! $forced ) : ?>
						<a class="button-link" style="margin-left:8px" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wcws_dismiss_zone_setup' ), 'wcws_dismiss_zone_setup' ) ); ?>"><?php esc_html_e( 'No thanks', 'wc-weight-shipping' ); ?></a>
					<?php endif; ?>
				</p>
			</form>
		</div>
		<?php
	}

	/**
	 * Notice after the setup ran.
	 */
	protected static function result_notice() {
		$result = get_transient( 'wcws_setup_result_' . get_current_user_id() );
		if ( ! is_array( $result ) ) {
			return;
		}
		delete_transient( 'wcws_setup_result_' . get_current_user_id() );
		?>
		<div class="notice notice-success is-dismissible">
			<?php if ( $result['created'] ) : ?>
				<p><strong><?php esc_html_e( 'Shipping zones created:', 'wc-weight-shipping' ); ?></strong> <?php echo esc_html( implode( ', ', $result['created'] ) ); ?>.</p>
				<p><?php esc_html_e( 'Check the J&T rates in each zone (Edit on Weight Based Shipping) and turn on free shipping rules if you want them.', 'wc-weight-shipping' ); ?></p>
			<?php endif; ?>
			<?php if ( $result['skipped'] ) : ?>
				<p><?php esc_html_e( 'Skipped (a zone with this name already exists):', 'wc-weight-shipping' ); ?> <?php echo esc_html( implode( ', ', $result['skipped'] ) ); ?>.</p>
			<?php endif; ?>
		</div>
		<?php if ( $result['conflicts'] ) : ?>
			<div class="notice notice-warning">
				<p>
					<?php
					/* translators: %s zone names */
					echo esc_html( sprintf( __( 'These zones also cover Malaysia and are checked first: %s. Drag "Peninsular Malaysia" and "East Malaysia" above them, or customers will not see the new rates.', 'wc-weight-shipping' ), implode( ', ', $result['conflicts'] ) ) );
					?>
				</p>
			</div>
		<?php endif; ?>
		<?php
	}

	/**
	 * Create the zones.
	 *
	 * @param string $origin peninsular|east.
	 * @return array { created: string[], skipped: string[], conflicts: string[] }
	 */
	public static function create_zones( $origin ) {
		$east_origin = 'east' === $origin;
		$plan        = array(
			array(
				'name'   => __( 'Peninsular Malaysia', 'wc-weight-shipping' ),
				'states' => self::PENINSULAR,
				'preset' => $east_origin ? 'jnt_to_east' : 'jnt_peninsular',
			),
			array(
				'name'   => __( 'East Malaysia', 'wc-weight-shipping' ),
				'states' => self::EAST,
				'preset' => $east_origin ? 'jnt_within_east' : 'jnt_to_east',
			),
		);

		$existing = array();
		foreach ( WC_Shipping_Zones::get_zones() as $zone ) {
			$existing[ strtolower( $zone['zone_name'] ) ] = $zone;
		}

		$presets = WCWS_Registry::presets();
		$result  = array(
			'created'   => array(),
			'skipped'   => array(),
			'conflicts' => array(),
		);
		$min_order = null;

		foreach ( $plan as $item ) {
			if ( isset( $existing[ strtolower( $item['name'] ) ] ) ) {
				$result['skipped'][] = $item['name'];
				continue;
			}

			$zone = new WC_Shipping_Zone();
			$zone->set_zone_name( $item['name'] );
			foreach ( $item['states'] as $state ) {
				$zone->add_location( 'MY:' . $state, 'state' );
			}
			$zone->save();

			$instance_id = $zone->add_shipping_method( WCWS_METHOD_ID );
			if ( $instance_id ) {
				$method   = new WCWS_Shipping_Method( $instance_id );
				$settings = array();
				foreach ( $method->get_instance_form_fields() as $key => $field ) {
					if ( isset( $field['type'] ) && in_array( $field['type'], array( 'title', 'wcws_preset' ), true ) ) {
						continue;
					}
					$settings[ $key ] = isset( $field['default'] ) ? $field['default'] : '';
				}
				if ( isset( $presets[ $item['preset'] ] ) ) {
					$settings = array_merge( $settings, $presets[ $item['preset'] ]->get_settings() );
				}
				$settings['free_enabled'] = 'no';
				update_option( $method->get_instance_option_key(), $settings, 'yes' );
			}

			$order               = $zone->get_zone_order();
			$min_order           = null === $min_order ? $order : min( $min_order, $order );
			$result['created'][] = $item['name'];
		}

		// Zones checked before ours that also match Malaysian addresses.
		if ( $result['created'] ) {
			foreach ( WC_Shipping_Zones::get_zones() as $zone ) {
				if ( in_array( $zone['zone_name'], $result['created'], true ) || (int) $zone['zone_order'] > (int) $min_order ) {
					continue;
				}
				foreach ( $zone['zone_locations'] as $location ) {
					$code = is_object( $location ) ? $location->code : $location['code'];
					$type = is_object( $location ) ? $location->type : $location['type'];
					if ( ( 'country' === $type && 'MY' === $code ) || ( 'state' === $type && 0 === strpos( $code, 'MY:' ) ) || ( 'continent' === $type && 'AS' === $code ) ) {
						$result['conflicts'][] = $zone['zone_name'];
						break;
					}
				}
			}
		}

		WC_Cache_Helper::get_transient_version( 'shipping', true );
		return $result;
	}

	public static function handle_setup() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wc-weight-shipping' ) );
		}
		check_admin_referer( 'wcws_setup_zones' );

		$origin = isset( $_POST['origin'] ) && 'east' === $_POST['origin'] ? 'east' : 'peninsular';
		set_transient( 'wcws_setup_result_' . get_current_user_id(), self::create_zones( $origin ), 5 * MINUTE_IN_SECONDS );
		update_option( self::DISMISS_OPTION, 'yes' );

		wp_safe_redirect( self::shipping_url( array( 'wcws_setup_done' => 1 ) ) );
		exit;
	}

	public static function handle_dismiss() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wc-weight-shipping' ) );
		}
		check_admin_referer( 'wcws_dismiss_zone_setup' );
		update_option( self::DISMISS_OPTION, 'yes' );
		wp_safe_redirect( self::shipping_url() );
		exit;
	}
}
