<?php
/**
 * Dashboard side menu: rename, hide, reorder and add links.
 *
 * SureCart (4.10 and newer) passes the customer dashboard menu through the
 * `surecart/dashboard/navigation` filter. This class applies the list saved on
 * the Account tab. Items SureCart or another plugin adds that the list does not
 * mention are kept, after the listed ones.
 *
 * It can also add SureCart dashboard pages that SureCart supports but leaves
 * out of the menu (Licenses, Payment history, Account details, Billing
 * details). Their links use SureCart's own dashboard addresses.
 *
 * @package NahnuSureCartTheme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Applies the saved side-menu list to SureCart's dashboard navigation.
 */
class Nahnu_SCT_Dashboard_Menu {

	/**
	 * Hook the filter.
	 */
	public function __construct() {
		add_filter( 'surecart/dashboard/navigation', array( $this, 'filter' ), 99, 2 );
	}

	/**
	 * Apply the saved list.
	 *
	 * @param mixed $navigation    SureCart navigation items keyed by slug.
	 * @param mixed $dashboard_url Address of the dashboard page.
	 * @return mixed
	 */
	public function filter( $navigation, $dashboard_url = '' ) {
		if ( ! is_array( $navigation ) ) {
			return $navigation;
		}
		$settings = Nahnu_SCT_Settings::get();
		$menu     = $settings['dash_menu'] ?? array();
		if ( empty( $menu ) ) {
			return $navigation;
		}

		$out = array();
		foreach ( $menu as $row ) {
			$key = $row['key'];

			if ( 0 === strpos( $key, 'custom_' ) ) {
				if ( ! empty( $row['show'] ) ) {
					$out[ $key ] = array(
						'icon_name' => $row['icon'],
						'name'      => $row['label'],
						'active'    => false,
						'href'      => $row['url'],
					);
				}
				continue;
			}

			if ( ! isset( $navigation[ $key ] ) || ! is_array( $navigation[ $key ] ) ) {
				if ( ! empty( $row['show'] ) ) {
					$extra = $this->extra_item( $key, $row['label'], (string) $dashboard_url );
					if ( $extra ) {
						$out[ $key ] = $extra;
					}
				}
				continue;
			}
			if ( empty( $row['show'] ) && 'dashboard' !== $key ) {
				unset( $navigation[ $key ] );
				continue;
			}
			$item = $navigation[ $key ];
			if ( '' !== $row['label'] ) {
				$item['name'] = $row['label'];
			}
			$out[ $key ] = $item;
			unset( $navigation[ $key ] );
		}

		// Anything not mentioned (new SureCart tabs, items from other plugins) stays, after the listed ones.
		return $out + $navigation;
	}

	/**
	 * Build a menu item for one of the extra SureCart pages.
	 *
	 * @param string $key           Extra page key.
	 * @param string $label         Saved label ('' = default).
	 * @param string $dashboard_url Address of the dashboard page.
	 * @return array|null
	 */
	private function extra_item( string $key, string $label, string $dashboard_url ): ?array {
		$extras = Nahnu_SCT_Settings::menu_extra_items();
		if ( ! isset( $extras[ $key ] ) ) {
			return null;
		}
		list( $name, $icon, $model, $action ) = $extras[ $key ];

		$base = '' !== $dashboard_url ? $dashboard_url : (string) get_permalink();
		$args = array(
			'action' => $action,
			'model'  => $model,
		);
		if ( 'customer' === $model ) {
			// Billing details live on the customer record: skip when there is none.
			$id = self::customer_id();
			if ( '' === $id ) {
				return null;
			}
			$args['id'] = $id;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read only, to mark the current page.
		$current = isset( $_GET['model'] ) ? sanitize_key( wp_unslash( $_GET['model'] ) ) : '';

		return array(
			'icon_name' => $icon,
			'name'      => '' !== $label ? $label : $name,
			'active'    => $current === $model,
			'href'      => add_query_arg( $args, $base ),
		);
	}

	/**
	 * The signed-in user's SureCart customer ID (live first, then test), or ''.
	 */
	private static function customer_id(): string {
		if ( ! class_exists( '\\SureCart\\Models\\User' ) ) {
			return '';
		}
		$user = \SureCart\Models\User::current();
		if ( ! $user || ! method_exists( $user, 'customerId' ) ) {
			return '';
		}
		$id = $user->customerId( 'live' );
		if ( empty( $id ) ) {
			$id = $user->customerId( 'test' );
		}
		return is_string( $id ) ? $id : '';
	}
}
