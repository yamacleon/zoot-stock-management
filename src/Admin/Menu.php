<?php

namespace Zoot\StockManagement\Admin;

use Zoot\StockManagement\PluginHooks as Hookable;
use Zoot\StockManagement\PluginHelpers as Helpers;
use Zoot\StockManagement\Users\Role as Role;

final class Menu implements Hookable {

    private const ZSM_MENU_MAIN = 'zoot-sm-stocks';
    private const ZSM_MENU_SETTINGS = 'zoot-sm-settings';

    public function __construct() {
    }

    public function registerHooks() : void {
        add_action('admin_menu', [$this, 'registerAdminMenu']);
    }

    public function registerAdminMenu(): void {

        add_menu_page( __('Zoot Stock Management', 'zoot-stock-management' ), 
					   __('Zoot Stock Management', 'zoot-stock-management' ), 
					   'read', 
					   self::ZSM_MENU_MAIN, 
					   [$this, 'renderStockManagerPage'], 
                       'data:image/svg+xml;base64,' . base64_encode(file_get_contents(ZOOT_SM_DIR_PATH . 'assets/images/icons/scooter-moped.svg')), 
                       57 );

        add_submenu_page( self::ZSM_MENU_MAIN,
                        __('Stock Manager', 'zoot-stock-management' ),
                        __('Stock Manager', 'zoot-stock-management' ),
                        'read',
                        self::ZSM_MENU_MAIN, 
                        [$this, 'renderStockManagerPage']
        );

        add_submenu_page( self::ZSM_MENU_MAIN,
                        __('Settings', 'zoot-stock-management' ),
                        __('Settings', 'zoot-stock-management' ),
                        'manage_options',
                        self::ZSM_MENU_SETTINGS, 
                        [$this, 'renderStockManagerSettings']
        );

    }

    public function renderStockManagerPage(): void {

        if ( ! Role::canView() ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'zoot-stock-management' ) );
		}

        $allowed_locations = Role::allowedLocations();

		if ( ! Role::isAdmin() && empty( $allowed_locations ) ) {
			echo '<div class="wrap"><h1>Scooter Stock</h1><p>No stock locations are assigned to your user. Ask an administrator to tick locations in the Zoot Stock box on your profile.</p></div>';
			return;
		}
        
        include ZOOT_SM_DIR_PATH . 'templates/stock-manager.php';
    }

    public function renderStockManagerSettings(): void {

        echo 'SETTINGS';
    }


}