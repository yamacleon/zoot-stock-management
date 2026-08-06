<?php

namespace Zoot\StockManagement\Admin;

use Zoot\StockManagement\PluginHooks as Hookable;
use Zoot\StockManagement\PluginHelpers as Helpers;
use Zoot\StockManagement\Users\Role as Role;

final class Admin implements Hookable
{
    private const ZSM_MENU_MAIN = 'zoot-sm-stocks';
    private const ZSM_MENU_SETTINGS = 'zoot-sm-settings';

    public function __construct() {
    }

    public function registerHooks() : void {
        add_action( 'admin_enqueue_scripts', [$this, 'enqueueAssets'] );
    }

    public function enqueueAssets($hook) {

		$allowed_locations = [];
		$user_locations = [];
		$locations = [];
        
        if ( false === strpos( $hook, self::ZSM_MENU_MAIN ) && false === strpos( $hook, self::ZSM_MENU_SETTINGS ) ) {
			return;
		}
		wp_enqueue_style(
			'zoot-stock-admin',
			ZOOT_SM_PLUGIN_DIR_URL . 'assets/css/zoot-stock-admin.min.css',
			[],
			ZOOT_SM_VERSION
		);
		if ( false !== strpos( $hook, self::ZSM_MENU_MAIN ) ) {
			wp_enqueue_script(
				'zoot-stock-admin',
				ZOOT_SM_PLUGIN_DIR_URL . 'assets/js/zoot-stock-admin.min.js',
				[],
				ZOOT_SM_VERSION,
				true
			);

            
            if ( Role::isAdmin() ) {
				$allowed_locations = array_values(Helpers::locations());
            } else {
                $user_locations = Role::allowedLocations();
                if ($user_locations) {
					$locations = Helpers::locations();
					$allowed_locations = array_filter($locations, function($larr) use($user_locations){
						return in_array(absint($larr['id']), $user_locations);
					});
                }
            }

            wp_localize_script(
				'zoot-stock-admin',
				'ZootStockAdmin',
				array(
					'restUrl' => rest_url( 'zoot-scooter-builder/v1/inventory' ),
					'restStocksUrl' => rest_url( 'zoot-stock-management/v1/update-stocks' ),
					'nonce'   => wp_create_nonce( 'wp_rest' ),
					'allowedLocations' => array_values($allowed_locations),
					'userId' => get_current_user_id()
				)
			);
		}
    }
}
