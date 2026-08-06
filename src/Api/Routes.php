<?php

namespace Zoot\StockManagement\Api;

use Zoot\StockManagement\PluginHooks as Hookable;
use Zoot\StockManagement\Stocks\StocksRest as Stocks;

final class Routes implements Hookable
{
    const NAMESPACE = 'zoot-stock-management/v1';
    private $stocks;

    public function __construct() {
        $this->stocks = new Stocks;
    }

    public function registerHooks(): void {

        add_action( 'rest_api_init', [$this, 'registerRoutes'] );
    }

    public function registerRoutes(): void {

        register_rest_route(
			self::NAMESPACE,
			'/update-stocks',
			[
				'methods'             => 'POST',
				'callback'            => [$this->stocks, 'updateStocks'],
				'permission_callback' => [$this->stocks, 'canSaveStocks'],
			]
		);
    }
}
