<?php

namespace Zoot\StockManagement;

use Zoot\StockManagement\Users\Role as Role;
use Zoot\StockManagement\Admin\Admin as Admin;
use Zoot\StockManagement\Admin\Menu as AdminMenu;
use Zoot\StockManagement\Admin\Notices as AdminNotices;
use Zoot\StockManagement\PluginHelpers as Helpers;

// blocks
use Zoot\StockManagement\Blocks\StockManager as SMBlock;

// api
use Zoot\StockManagement\Api\Routes as ApiRoute;

final class Plugin
{
    public function __construct()
    {

    }

    public static function init(): void {
        $missing = Requirements::missing();
        if ( ! empty( $missing ) ) {
            (new AdminNotices())->registerHooks();
            return;
        }

        (new Admin())->registerHooks();
        (new AdminMenu())->registerHooks();
        (new Role())->registerHooks();

        // blocks
        (new SMBlock())->registerHooks();

        // api
        (new ApiRoute())->registerHooks();

    }
}
