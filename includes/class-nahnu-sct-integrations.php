<?php
/**
 * Integrations with other plugins.
 *
 * WP Smart Consent (1.5.5 and newer) offers a public API for branding: the
 * `wpsc_brand_color` filter sets the colour of its opt-in checkbox at runtime
 * without saving anything. This class hands it the accent colour chosen here
 * when the switch on the Integrations tab is on.
 *
 * @package NahnuSureCartTheme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Hooks for supported third-party plugins.
 */
class Nahnu_SCT_Integrations {

	/**
	 * Hook the filters.
	 */
	public function __construct() {
		add_filter( 'wpsc_brand_color', array( $this, 'wpsc_brand_color' ), 20 );
	}

	/**
	 * Whether WP Smart Consent is active.
	 */
	public static function wpsc_active(): bool {
		return defined( 'WPSC_VERSION' );
	}

	/**
	 * Whether the active WP Smart Consent has the branding API (1.5.5 and newer).
	 */
	public static function wpsc_has_api(): bool {
		return function_exists( 'wpsc_get_brand_color' );
	}

	/**
	 * Version of WP Smart Consent, or an empty string.
	 */
	public static function wpsc_version(): string {
		return defined( 'WPSC_VERSION' ) ? (string) WPSC_VERSION : '';
	}

	/**
	 * Give WP Smart Consent the accent colour when the switch is on.
	 *
	 * @param mixed $color Colour WP Smart Consent would use.
	 * @return mixed
	 */
	public function wpsc_brand_color( $color ) {
		$settings = Nahnu_SCT_Settings::get();
		if ( empty( $settings['wpsc_use_brand'] ) ) {
			return $color;
		}
		return $settings['accent_color'];
	}
}
