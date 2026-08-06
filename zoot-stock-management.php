<?php
/**
 * Plugin Name: Zoot Stock Management
 * Description: Staff Stock Management UI for Zoot Scooter Stock Plugin.
 * Version: 1.0
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * WC requires at least: 8.0
 * Author: Acuiti
 * Text Domain: zoot-stock-management
 * Domain Path: /languages
 *
 */

defined( 'ABSPATH' ) || exit;

define( 'ZOOT_SM_PLUGIN_DIR_URL', plugin_dir_url( __FILE__ ) );
define( 'ZOOT_SM_DIR_PATH', plugin_dir_path( __FILE__ ) );
define( 'ZOOT_SM_VERSION', '1.0' );

define( 'ZOOT_STOCK_STAFF_REDIRECT_OPTION', 'zoot_stock_staff_redirect' );

define( 'ZOOT_STOCK_MODELS_OPTION', 'zoot_stock_models' );
define( 'ZOOT_STOCK_DATA_OPTION', 'zoot_stock_data' );
define( 'ZOOT_STOCK_SOURCE_OPTION', 'zoot_stock_source' );

require( ZOOT_SM_DIR_PATH . "vendor/autoload.php" );

use Zoot\StockManagement\Plugin;
use Zoot\StockManagement\Users\Role;

register_activation_hook(
    __FILE__,
    [Role::class, 'activate']
);

register_deactivation_hook(
    __FILE__,
    [Role::class, 'deactivate']
);

add_action(
    'plugins_loaded',
    [Plugin::class, 'init']
);