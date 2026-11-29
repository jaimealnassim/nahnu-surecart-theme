<?php
/**
 * Dashboard side menu: rename, hide, reorder and add links.
 *
 * SureCart (4.10 and newer) passes the customer dashboard menu through the
 * `surecart/dashboard/navigation` filter. This class applies the list saved on
 * the Account tab. Items SureCart or another plugin adds that the list does not
 * mention are kept, after the listed ones.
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
		add_filter( 'surecart/dashboard/navigation', array( $this, 'filter' ), 99 );
	}

	/**
	 * Apply the saved list.
	 *
	 * @param mixed $navigation SureCart navigation items keyed by slug.
	 * @return mixed
	 */
	public function filter( $navigation ) {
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
}
