<?php

namespace Zoot\StockManagement\Stocks;

use WP_REST_Controller;
use WP_REST_Server;
use WP_REST_Response;
use WP_Rest_Request;
use WP_Error;

// zoot scooter builder
use Zoot\ScooterBuilder\Inventory\WordPressScooterInventoryRepository;
use Zoot\ScooterBuilder\Inventory\ScooterInventory;
use Zoot\ScooterBuilder\Inventory\StockStatus;

final class StocksRest
{
    private $wp_inventory_repository;
    private $inventory_repository;

    public function __construct() {

        $this->wp_inventory_repository = new WordPressScooterInventoryRepository();
        //$this->inventory_repository = new ScooterInventory;
    }

    public function updateStocks(WP_Rest_Request $request) {
        $code = 400;
        $response = ['error' => 1, 'code' => $code, 'message' => __('Unable to update inventory.', 'zoot-stock-management')];
        $requests = $request->get_params();
        $records = $request->get_param('records') ? array_values($request->get_param('records')) : [];
        $scooter_inventory = [];
        $total_stocks = 0;

        if ($records) {
            $updated_records = $this->updateRecords($records);
            
            if ($updated_records) {
                
                foreach ($updated_records as $key => $urecord) {
                    
                    $variation_id = absint($urecord->variationId());
                    $variation_stocks = $this->getVariationCurrentTotalStocks( $variation_id );
                    $variation = wc_get_product($variation_id);
                    
                    if ( $variation && $variation->get_parent_id() === absint( $urecord->productId() ) ) {
                        $variation->set_manage_stock(true);
                        $variation->set_stock_quantity($variation_stocks);
                        $variation->save();
                    }
                }
                $code = 200;
                $response = ['error' => 0, 'code' => $code, 'message' => __('Records updated.', 'zoot-stock-management')];
            }
        } 
            

        return new WP_REST_Response( $response, $code );
    }

    public function canManageStocks(): bool {
		return current_user_can('manage_woocommerce');
	}

	public function canSaveStocks(): bool {
		$nonce = isset($_SERVER['HTTP_X_WP_NONCE']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_X_WP_NONCE'])) : '';

		return $this->canManageStocks() && '' !== $nonce && (bool) wp_verify_nonce($nonce, 'wp_rest');
	}

    private function getVariationCurrentTotalStocks($variation_id) {
        $total_stocks = 0;
        if (! $variation_id)
            return 0;

        $variations = $this->wp_inventory_repository->findByVariation( $variation_id );

        if ( !$variations )
            return 0;

        foreach ($variations as $key => $variation) {
            $total_stocks += $variation->availableQuantity();
        }

        return absint($total_stocks);

    }

    private function updateRecords($records) {
        $updated_records = [];
        if (!$records) 
            return $updated_records;

        foreach ($records as $key => $record) {
                $scooter_inventory[] = new ScooterInventory(
                    absint($record['productId']),
                    absint($record['variationId']),
                    absint($record['locationId']),
                    StockStatus::tryFrom($record['stockStatus']),
                    absint($record['availableQuantity']),
                    $record['expectedArrivalDate'],
                    $record['expectedArrivalDescription'],
                    $record['lastUpdatedAt'],
                    absint(get_current_user_id()),
                );
            }
        $updated_records = $this->wp_inventory_repository->saveMany($scooter_inventory);

        return $updated_records;
    }
}
