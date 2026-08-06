<?php

namespace Zoot\StockManagement\Users;

use Zoot\StockManagement\PluginHooks as Hookable;
use Zoot\StockManagement\PluginHelpers as Helpers;

final class Role implements Hookable
{
    const ROLE_STAFF                 = 'zoot_staff';
	const CAP_MANAGE_WOOCOMMERCE     = 'manage_woocommerce';
	const LOCATION_META_KEY          = 'zoot_stock_locations';
	const PRODUCT_POST_TYPE          = 'product';

    const PRODUCT_CAPS = [
		'edit_products',
		'edit_others_products',
		'edit_private_products',
		'edit_published_products',
		'delete_products',
		'delete_others_products',
		'delete_private_products',
		'delete_published_products',
		'publish_products',
		'read_private_products',
		'edit_product',
		'read_product',
		'delete_product',
    ];

    public function registerHooks(): void
    {
        add_action( 'admin_init', [$this, 'maybeInstallRole'] );
        add_action( 'admin_init', [$this, 'blockStaffAdminAccess'] );
        add_filter( 'map_meta_cap', [$this, 'blockProductCaps'], 10, 4 );
        add_action( 'show_user_profile', [$this, 'registerLocationMetabox'] );
        add_action( 'edit_user_profile', [$this, 'registerLocationMetabox'] );
        add_action( 'personal_options_update', [$this, 'saveLocationMetabox'] );
        add_action( 'edit_user_profile_update', [$this, 'saveLocationMetabox'] );
        add_filter( 'login_redirect', [$this, 'staffLoginRedirect'], 10, 3 );
        add_filter( 'show_admin_bar', [$this, 'hideToolbarForStaff'] );
    }

	/**
	 * Activation: create the Staff role.
	 */
	public static function activate() {
		self::maybeInstallRole();
	}

	/**
	 * Create the Staff role if it does not exist, and backfill capabilities on
	 * an existing role. Runs on every admin load (cheap guard) so the role and
	 * its capabilities are present even when the plugin is updated over an
	 * already-active install, not only when it is activated.
	 */
	public static function maybeInstallRole() {
		$caps = self::roleCaps();

		if ( ! get_role( self::ROLE_STAFF ) ) {
			add_role( self::ROLE_STAFF, __( 'Staff', 'zoot-stock-management' ), $caps );
			return;
		}

		$role = get_role( self::ROLE_STAFF );
		foreach ( $caps as $cap => $granted ) {
			if ( $granted && ! $role->has_cap( $cap ) ) {
				$role->add_cap( $cap );
			}
		}
	}

	/**
	 * Capabilities granted to the Staff role.
	 *
	 * 'manage_woocommerce' gets Staff into wp-admin and past the builder's
	 * inventory endpoint permission check. No product capabilities are granted,
	 * so the Products admin screens stay locked (blockProductCaps is a
	 * defensive backstop on top of this).
	 *
	 * @return array
	 */
	private static function roleCaps() {
		return [
			'read'               => true,
			self::CAP_MANAGE_WOOCOMMERCE => true,
        ];
	}

	/**
	 * Deactivation: remove the Staff role.
	 */
	public static function deactivate() {
		remove_role( self::ROLE_STAFF );
	}

	/**
	 * Redirect Staff straight to their landing page after login instead of
	 * wp-admin. Administrators and everyone else keep the normal redirect.
	 *
	 * @param string   $redirect_to           Default redirect target.
	 * @param string   $requested_redirect_to Requested redirect target.
	 * @param WP_User $user                   Logged-in user.
	 * @return string
	 */
	public static function staffLoginRedirect( $redirect_to, $requested_redirect_to, $user ) {
		if ( self::isStaff( $user ) && ! self::isAdmin( $user ) ) {
			return Helpers::staffRedirectUrl();
		}
		return $redirect_to;
	}

	/**
	 * Should Staff be bounced away from this wp-admin request? Guards against
	 * the AJAX and cron contexts so background requests are never redirected.
	 *
	 * @return bool
	 */
	public static function shouldRedirectStaff() {
		if ( wp_doing_ajax() || wp_doing_cron() || ! is_user_logged_in() ) {
			return false;
		}
		return self::isStaff() && ! self::isAdmin();
	}

	/**
	 * Never let Staff into wp-admin: send them to the configured landing page.
	 * Runs on admin_init so it covers direct URL visits, not just login.
	 */
	public static function blockStaffAdminAccess() {
		if ( ! self::shouldRedirectStaff() ) {
			return;
		}
		wp_safe_redirect( Helpers::staffRedirectUrl() );
		exit;
	}

	/**
	 * Hide the WordPress admin toolbar for Staff (administrators keep it).
	 *
	 * @param bool $show Whether the toolbar should show.
	 * @return bool
	 */
	public static function hideToolbarForStaff( $show ) {
		// if ( is_user_logged_in() && self::isStaff() && ! self::isAdmin() ) {
		// 	return false;
		// }

		if ( is_user_logged_in() ) {

			if ( (is_singular() && has_block( 'zoot-stock-manager-blocks/stock-manager' )) || (self::isStaff() && ! self::isAdmin()) ) {
				return false;
			} else {
				return $show;
			}
			
		}
		return $show;
	}

	/**
	 * Deny WooCommerce product capabilities to Staff.
	 *
	 * Runs through WP's map_meta_cap filter, so it guards every capability
	 * check (primitives as well as mapped singular caps). Administrators and
	 * non-staff users are never restricted. Uses direct role inspection
	 * instead of user_can() to avoid recursive capability checks.
	 *
	 * @param array $caps    Mapped capabilities (by reference style, array).
	 * @param string $cap    Original capability being checked.
	 * @param int   $user_id User being checked.
	 * @param array $args    Extra args, e.g. the post id.
	 * @return array
	 */
	public static function blockProductCaps( $caps, $cap, $user_id, $args ) {
		$user = get_userdata( (int) $user_id );
		if ( ! $user ) {
			return $caps;
		}

		$roles = (array) $user->roles;

		// Administrators keep full access.
		if ( in_array( 'administrator', $roles, true ) ) {
			return $caps;
		}
		if ( ! in_array( self::ROLE_STAFF, $roles, true ) ) {
			return $caps;
		}

		// Block every product post-type capability outright.
		if ( in_array( $cap, self::PRODUCT_CAPS, true ) ) {
			return ['do_not_allow'];
		}

		// Block generic singular edit/read/delete when the post is a product.
		if ( in_array( $cap, array( 'edit_post', 'read_post', 'delete_post' ), true ) ) {
			$post_id = isset( $args[0] ) ? (int) $args[0] : 0;
			if ( $post_id ) {
				$post = get_post( $post_id );
				if ( $post && self::PRODUCT_POST_TYPE === $post->post_type ) {
					return ['do_not_allow'];
				}
			}
		}

		return $caps;
	}

	/**
	 * Is the user stock staff?
	 */
	public static function isStaff( $user = null ) {
		$user = self::resolveUser( $user );
		if ( ! $user ) {
			return false;
		}
		return in_array( self::ROLE_STAFF, (array) $user->roles, true );
	}

	/**
	 * Is the user an administrator (full access to every location)?
	 */
	public static function isAdmin( $user = null ) {
		$user = self::resolveUser( $user );
		if ( ! $user ) {
			return false;
		}
		return user_can( $user, 'manage_options' );
	}

	/**
	 * Can the user view the stock manager at all? Administrators always can.
	 */
	public static function canView( $user = null ) {
		$user = self::resolveUser( $user );
		if ( ! $user ) {
			return false;
		}
		return self::isAdmin( $user ) || self::isStaff( $user );
	}

	/**
	 * Location slugs the user may manage. Administrators return an empty
	 * array, which the stock manager treats as "every location".
	 */
	public static function allowedLocations( $user = null ) {
		$user = self::resolveUser( $user );
		if ( ! $user || ! self::isStaff( $user ) || self::isAdmin( $user ) ) {
			return [];
		}
		return self::parseLocations( get_user_meta( $user->ID, self::LOCATION_META_KEY, true ) );
	}

	/**
	 * Normalise stored location slugs, keeping only known locations.
	 */
	public static function parseLocations( $value ) {
		$parts = is_array( $value ) ? $value : explode( ',', (string) $value );
		$location_ids = [];
		foreach ( $parts as $part ) {
			$location_id = absint($part);
			if ( Helpers::isLocation( $location_id ) ) {
				$location_ids[] = $location_id;
			}
		}
		return array_values( array_unique( $location_ids ) );
	}

	/**
	 * Render the "Zoot Stock locations" metabox on the user profile (admins only).
	 *
	 * @param WP_User $user User being edited.
	 */
	public static function registerLocationMetabox( $user ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$selected = self::parseLocations( get_user_meta( $user->ID, self::LOCATION_META_KEY, true ) );
		?>
		<div class="postbox" id="zoot-stock-locations-metabox" style="max-width: 600px;">
			<h2 class="hndle"><?php esc_html_e( 'Zoot Stock locations', 'zoot-stock-management' ); ?></h2>
			<div class="inside">
				<p class="description"><?php esc_html_e( 'Choose the locations this staff user may view. Administrators always see every location.', 'zoot-stock-management' ); ?></p>
				<ul style="margin: 0;">
					<?php foreach ( Helpers::locations() as $key => $location ) : ?>
						<li>
							<label>
								<input type="checkbox" name="zoot_stock_locations[]" value="<?php echo absint($location['id']); ?>" <?php checked( in_array( absint($location['id']), $selected, true ) ); ?>>
								<?php echo esc_html( $location['name'] ); ?>
							</label>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</div>
		<?php
	}

	/**
	 * Save the location metabox (admins only).
	 *
	 * @param int $userId User being saved.
	 */
	public static function saveLocationMetabox( $userId ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$userId = (int) $userId;
		if ( ! $userId || ! get_userdata( $userId ) ) {
			return;
		}
		$raw  = isset( $_POST['zoot_stock_locations'] ) && is_array( $_POST['zoot_stock_locations'] ) ? $_POST['zoot_stock_locations'] : [];
		$locations = [];
		foreach ( $raw as $value ) {
			$location_id = absint(sanitize_text_field($value));
			if ( Helpers::isLocation( $location_id ) ) {
				$locations[] = $location_id;
			}
		}
		update_user_meta( $userId, self::LOCATION_META_KEY, implode( ',', array_unique( $locations ) ) );
	}

	private static function resolveUser( $user = null ) {
		if ( $user instanceof WP_User ) {
			return $user;
		}
		if ( is_numeric( $user ) ) {
			return get_userdata( (int) $user );
		}
		return wp_get_current_user();
	}
}
