<?php

namespace Zoot\StockManagement\Blocks;

use Zoot\StockManagement\PluginHelpers as Helpers;
use Zoot\StockManagement\PluginHooks as Hookable;
use Zoot\StockManagement\Users\Role as Role;

final class StockManager implements Hookable
{
    public function registerHooks(): void {

        add_action( 'init', [$this, 'registerStockManagementBlock'] );
        add_action( 'wp_enqueue_scripts', [$this, 'blockFrontStyles'], 11 );
        add_action( 'wp_footer', [$this, 'blockJs'], 11 );
        add_action( 'wp_ajax_nopriv_zoot_sm_login', [$this, 'handleAjaxLogin'] );

        add_filter( 'template_include', [$this, 'stockManagerPageTemplate'], 11, 1 );
    }

    public function registerStockManagementBlock() {

        register_block_type( ZOOT_SM_DIR_PATH . 'blocks/build/stockmanager',
			array(
				'render_callback' => [$this, 'renderStockManagementBlock']
			) 
		);
    }

    public function renderStockManagementBlock($attributes) {
        $bhtml = '';
        
        if (Helpers::isLoggedIn()) {
            if ( ! Role::canView() ) {
                wp_die( esc_html__( 'You do not have permission to view this page.', 'zoot-stock-management' ) );
            }

            $allowed_locations = Role::allowedLocations();

            if ( ! Role::isAdmin() && empty( $allowed_locations ) ) {
                echo '<div class="wrap"><h1>Scooter Stock</h1><p>No stock locations are assigned to your user. Ask an administrator to tick locations in the Zoot Stock box on your profile.</p></div>';
                return;
            }
            
            ob_start();
                include ZOOT_SM_DIR_PATH . 'templates/front-end/block-stock-manager.php';
            $bhtml = ob_get_clean();
        } else {
            ob_start();
                include ZOOT_SM_DIR_PATH . 'templates/front-end/block-stock-manager-login.php';
            $bhtml = ob_get_clean();
        }

        return $bhtml;
    }

    public function blockFrontStyles() {
        wp_enqueue_style(
			'zoot-stock-admin',
			ZOOT_SM_PLUGIN_DIR_URL . 'assets/css/zoot-stock-admin.min.css',
			[],
			ZOOT_SM_VERSION
		);
        
        wp_enqueue_style(
			'zoot-stock-front',
			ZOOT_SM_PLUGIN_DIR_URL . 'assets/css/zoot-stock-front.min.css',
			[],
			ZOOT_SM_VERSION
		);
    }

    public function blockJs() {

        $is_logged_in = Helpers::isLoggedIn();

        if ( $is_logged_in ) {
            $allowed_locations = [];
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

            wp_enqueue_script(
                'zoot-stock-front',
                ZOOT_SM_PLUGIN_DIR_URL . 'assets/js/zoot-stock-admin.min.js',
                [],
                ZOOT_SM_VERSION,
                true
            );

            wp_localize_script(
                'zoot-stock-front',
                'ZootStockAdmin', //'ZootStockAdminFront'
                array(
                    'restUrl' => rest_url( 'zoot-scooter-builder/v1/inventory' ),
                    'restStocksUrl' => rest_url( 'zoot-stock-management/v1/update-stocks' ),
                    'nonce'   => wp_create_nonce( 'wp_rest' ),
                    'allowedLocations' => array_values($allowed_locations),
                    'userId' => get_current_user_id()
                )
            );
        } else {
            wp_enqueue_script(
                'zoot-stock-login',
                ZOOT_SM_PLUGIN_DIR_URL . 'assets/js/zoot-stock-login.min.js',
                [],
                ZOOT_SM_VERSION,
                true
            );

            wp_localize_script(
                'zoot-stock-login',
                'ZootStockLogin',
                array(
                    'loginUrl'   => admin_url( 'admin-ajax.php' ),
                    'loginNonce' => wp_create_nonce( 'zoot_sm_login' )
                )
            );
        }
    }

    /**
     * AJAX staff login handler. Logs the user in with wp_signon() and returns
     * the page to redirect to so the block can re-render with the manager.
     */
    public function handleAjaxLogin() {
        check_ajax_referer( 'zoot_sm_login', 'nonce' );

        $username = isset( $_POST['username'] ) ? sanitize_user( wp_unslash( $_POST['username'] ), true ) : '';
        $password = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : '';

        if ( '' === $username || '' === $password ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Please enter your username and password.', 'zoot-stock-management' ) ) );
        }

        $user = wp_signon(
            array(
                'user_login'    => $username,
                'user_password' => $password,
                'remember'      => true,
            ),
            is_ssl()
        );

        if ( is_wp_error( $user ) ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Login failed. Please check your credentials.', 'zoot-stock-management' ) ) );
        }

        $redirect = isset( $_POST['redirect'] ) ? esc_url_raw( wp_unslash( $_POST['redirect'] ) ) : '';
        wp_send_json_success( array( 'redirect' => $redirect ) );
    }

    public function stockManagerPageTemplate($template) {

        if ( is_singular() && has_block( 'zoot-stock-manager-blocks/stock-manager' ) ) {
            return ZOOT_SM_DIR_PATH . 'templates/front-end/page-stock-manager.php';
        }

        return $template;
    }
}
