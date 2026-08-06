<?php

namespace Zoot\StockManagement;

final class PluginHelpers
{
    private const OPTION_NAME = 'zoot_sb_inventory_locations';
    /**
	 * Fixed list of store locations.
	 */
	public static function locations() {
        $locations = get_option(self::OPTION_NAME, []);
		// return array(
		// 	'adelaide' => 'Adelaide',
		// 	'brisbane' => 'Brisbane',
		// 	'perth'    => 'Perth',
		// );
        return $locations;
	}

	public static function isLocation( $location ) {
        $locations_arr = self::locations();
        $locations = wp_list_pluck( $locations_arr, 'name', 'id' );
		return isset( $locations[absint($location)] );
	}

	public static function locationLabel( $location ) {
		$locations = self::locations();
		return isset( $locations[ $location ] ) ? $locations[ $location ] : ucfirst( (string) $location );
	}

	/**
	 * Staff-facing statuses. The builder-facing status is derived from these
	 * together with the current/incoming/reserved quantities (see effectiveStatus).
	 */
	public static function statuses() {
		return array(
			'in_stock'    => 'In Stock',
			'coming_soon' => 'Coming Soon / Deposit Available',
			'unavailable' => 'Unavailable',
		);
	}

	public static function statusLabel( $status ) {
		$statuses = self::statuses();
		return isset( $statuses[ $status ] ) ? $statuses[ $status ] : 'Unavailable';
	}

	/**
	 * Placeholder model/colour combinations. Replace these in the plugin
	 * Settings screen once the real Zoot scooter range is confirmed.
	 */
	public static function defaultModels() {
		return array(
			'Scooter 1' => array( 'Black', 'White', 'Blue' ),
			'Scooter 2' => array( 'Black', 'Red', 'Silver' ),
			'Scooter 3' => array( 'Black', 'Green', 'Yellow' ),
		);
	}

	public static function getModels() {
		$models = get_option( ZOOT_STOCK_MODELS_OPTION, array() );
		if ( ! is_array( $models ) || empty( $models ) ) {
			$models = self::defaultModels();
		}
		return $models;
	}

	public static function setModels( $models ) {
		update_option( ZOOT_STOCK_MODELS_OPTION, self::sanitizeModels( $models ) );
	}

	public static function sanitizeModels( $models ) {
		$clean = array();
		if ( ! is_array( $models ) ) {
			return $clean;
		}
		foreach ( $models as $model => $colours ) {
			$model = sanitize_text_field( (string) $model );
			if ( '' === $model ) {
				continue;
			}
			$colours = array_values( array_filter( array_map( 'sanitize_text_field', (array) $colours ) ) );
			$colours = array_values( array_unique( $colours ) );
			if ( empty( $colours ) ) {
				continue;
			}
			$clean[ $model ] = $colours;
		}
		return $clean;
	}

	public static function seedModels() {
		if ( false === get_option( ZOOT_STOCK_MODELS_OPTION, false ) ) {
			update_option( ZOOT_STOCK_MODELS_OPTION, self::defaultModels() );
		}
	}

	public static function seedData() {
		if ( false === get_option( ZOOT_STOCK_DATA_OPTION, false ) ) {
			$data = array();
			foreach ( self::locations() as $location => $label ) {
				$data[ $location ] = array();
			}
			update_option( ZOOT_STOCK_DATA_OPTION, $data );
		}
	}

	public static function defaultRow( $model = '', $colour = '' ) {
		return array(
			'model'    => $model,
			'colour'   => $colour,
			'current'  => 0,
			'incoming' => 0,
			'status'   => 'unavailable',
			'eta'      => '',
			'reserved' => 0,
		);
	}

	public static function sanitizeRow( $data, $model = '', $colour = '' ) {
		$data   = (array) $data;
		$status = isset( $data['status'] ) ? $data['status'] : 'unavailable';
		if ( ! isset( self::statuses()[ $status ] ) ) {
			$status = 'unavailable';
		}
		$eta = isset( $data['eta'] ) ? sanitize_text_field( (string) $data['eta'] ) : '';
		$eta = function_exists( 'mb_substr' ) ? mb_substr( $eta, 0, 120 ) : substr( $eta, 0, 120 );
		$row = array(
			'model'    => '' !== $model ? sanitize_text_field( (string) $model ) : ( isset( $data['model'] ) ? sanitize_text_field( (string) $data['model'] ) : '' ),
			'colour'   => '' !== $colour ? sanitize_text_field( (string) $colour ) : ( isset( $data['colour'] ) ? sanitize_text_field( (string) $data['colour'] ) : '' ),
			'current'  => self::posInt( $data, 'current' ),
			'incoming' => self::posInt( $data, 'incoming' ),
			'status'   => $status,
			'eta'      => $eta,
			'reserved' => self::posInt( $data, 'reserved' ),
		);
		return $row;
	}

	private static function posInt( $data, $key ) {
		$val = isset( $data[ $key ] ) ? (int) $data[ $key ] : 0;
		return max( 0, $val );
	}

	public static function rowKey( $model, $colour ) {
		return $model . '|' . $colour;
	}

	/**
	 * Builder-facing availability derived from the stored status + quantities.
	 *
	 * - current stock available          -> in_stock      (Pay Now)
	 * - no current, incoming available   -> coming_soon   (Pay $500 Deposit)
	 * - nothing available                -> unavailable   (no payment)
	 *
	 * Staff can hard-block a model/colour by selecting the "Unavailable" status.
	 */
	public static function effectiveStatus( $row ) {
		$status   = isset( $row['status'] ) ? $row['status'] : 'unavailable';
		$current  = max( 0, (int) $row['current'] );
		$incoming = max( 0, (int) $row['incoming'] );
		$reserved = max( 0, (int) $row['reserved'] );

		if ( 'unavailable' === $status ) {
			return 'unavailable';
		}
		if ( $current > 0 ) {
			return 'in_stock';
		}
		if ( ( $incoming - $reserved ) > 0 ) {
			return 'coming_soon';
		}
		return 'unavailable';
	}

	public static function sourceOptions() {
		return array(
			'options' => 'Local (built-in) — stores stock on this site until the inventory API is connected',
			'api'     => 'Inventory API — connects to the provided WordPress inventory API (implementation pending spec)',
		);
	}

	public static function activeSource() {
		$source = get_option( ZOOT_STOCK_SOURCE_OPTION, 'options' );
		return in_array( $source, array( 'options', 'api' ), true ) ? $source : 'options';
	}

	public static function isLoggedIn(): bool {
        return is_user_logged_in();
    }

	/**
	 * Stored staff landing page setting, as entered in Settings.
	 *
	 * @return string URL path (e.g. '/stock-manager/') or full URL.
	 */
	public static function staffRedirectPath() {
		$path = (string) get_option( ZOOT_STOCK_STAFF_REDIRECT_OPTION, '' );
		return '' === trim( $path ) ? '/stock-manager/' : trim( $path );
	}

	/**
	 * Fully-qualified staff landing page URL used for redirects. Relative paths
	 * are resolved against the site home URL so wp_safe_redirect stays on-host.
	 *
	 * @return string
	 */
	public static function staffRedirectUrl() {
		$path = self::staffRedirectPath();
		if ( false === strpos( $path, '://' ) ) {
			$path = home_url( $path );
		}
		return $path;
	}
}
