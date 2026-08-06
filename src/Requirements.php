<?php
namespace Zoot\StockManagement;


final class Requirements
{
    const BUILDER_PLUGIN_FILE = 'zoot-scooter-builder/zoot-scooter-builder.php';

    /**
	 * Human-friendly names of the missing required plugins.
	 *
	 * @return string[]
	 */
	public static function missing() {
		$missing = array();

		if ( ! class_exists( '\\WooCommerce' ) ) {
			$missing[] = 'WooCommerce';
		}

		if ( ! self::builderActive() ) {
			$missing[] = 'Zoot Scooter Builder';
		}

		return $missing;
	}

    /**
	 * Is the Zoot Scooter Builder plugin active?
	 *
	 * The builder defines ZOOT_SB_FILE in its main file as soon as it loads, so
	 * a simple constant check covers normal and network (multisite) activation.
	 *
	 * @return bool
	 */
	public static function builderActive() {
		if ( defined( 'ZOOT_SB_FILE' ) ) {
			return true;
		}
		$active = (array) get_option( 'active_plugins', array() );
		return in_array( self::BUILDER_PLUGIN_FILE, $active, true );
	}
}
