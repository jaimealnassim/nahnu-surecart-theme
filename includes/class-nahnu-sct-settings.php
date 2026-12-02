<?php
/**
 * Settings schema — defaults and sanitisation.
 *
 * @package NahnuSureCartTheme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings schema, storage and sanitisation.
 */
class Nahnu_SCT_Settings {

	/**
	 * Default values for every setting.
	 * These mirror exactly what the configurator exports.
	 */
	public static function defaults(): array {
		return array(
			// ── Accent color ───────────────────────────────────────
			'accent_color'          => '#1a1a1a',

			// ── Mini cart drawer ───────────────────────────────────
			'cart_width'            => '420px',
			'cart_border_color'     => '#f0f0f0',
			'cart_header_spacing'   => '1.5rem',
			'cart_footer_spacing'   => '1.5rem',
			'cart_backdrop_opacity' => '0.25',
			'cart_transition_speed' => '320ms',

			// ── Floating cart bubble ───────────────────────────────
			'bubble_enabled'        => true,
			'bubble_width'          => '56px',
			'bubble_height'         => '56px',
			'bubble_radius'         => '999px',
			'bubble_bottom'         => '28px',
			'bubble_right'          => '28px',

			// ── Checkout button (cart) ─────────────────────────────
			'cart_btn_radius'       => '9px',

			// ── Mini cart features ─────────────────────────────────
			'show_qty_controls'     => false,
			'show_coupon'           => true,

			// ── Checkout page inputs ───────────────────────────────
			'input_border_color'    => '#e5e5e5',
			'input_border_hover'    => '#d0d0d0',
			'input_radius'          => '8px',
			'input_bg'              => '#ffffff',
			'input_shadow'          => 'none',
			'input_font_size'       => '0.9375rem',
			'input_color'           => '#1a1a1a',
			'input_placeholder'     => '#c0c0c0',
			'input_label_color'     => '#4a4a4a',
			'input_label_weight'    => '600',
			'form_row_spacing'      => '1.125rem',
			'choice_radius'         => '8px',

			// ── Account dashboard ──────────────────────────────────
			'dashboard_bg'          => '#f7f7f5',
			'dashboard_sidebar_bg'  => '#ffffff',
			'dashboard_sidebar_w'   => '300px',
			'dashboard_card_radius' => '10px',
			'dashboard_card_border' => '#f0f0f0',
			'dashboard_card_shadow' => 'none',
			'dashboard_row_hover'   => '#fafafa',
			'dashboard_row_border'  => '#f0f0f0',
			'tab_active_bg'         => '#f4f4f4',
			'tab_active_color'      => '#1a1a1a',

			// ── Focus ring ─────────────────────────────────────────
			'focus_ring_width'      => '2px',

			// ── Typography ─────────────────────────────────────────
			'font_family'           => '',   // Empty = inherit theme font.

			// ── Default avatar ────────────────────────────────────────────────────────
			'default_avatar_id'     => 0,    // WP media attachment ID.
			'default_avatar_preset' => '',   // Preset key, e.g. 'blue'.
			'avatar_mode'           => 'always', // Either always or no_gravatar.
			'avatar_shape'          => 'circle', // Circle, rounded or square.
			'avatar_size'           => '',   // Empty = SureCart's own size.

			// ── Buttons (checkout Pay button and cart Checkout button) ─
			'btn_radius'            => '',   // Empty = match the field radius.
			'btn_hover'             => '',   // Empty = SureCart's own hover.
			'btn_weight'            => '',   // Empty = SureCart's own weight.
			'btn_transform'         => 'none',

			// ── Dashboard status badges (empty = SureCart's own colours) ─
			'badge_paid_bg'         => '',
			'badge_paid_text'       => '',
			'badge_pending_bg'      => '',
			'badge_pending_text'    => '',
			'badge_refunded_bg'     => '',
			'badge_refunded_text'   => '',

			// ── Text and surface colours (empty = SureCart's own) ─────
			'color_surface'         => '',
			'color_text'            => '',
			'color_muted'           => '',

			// ── Fonts (empty = inherit / SureCart's own) ──────────────
			'heading_font'          => '',
			'base_font_size'        => '',

			// ── Checkout layout (empty = SureCart's own) ──────────────
			'summary_bg'            => '',
			'summary_radius'        => '',
			'form_width'            => '',
			'column_gap'            => '',

			// ── Cart details ──────────────────────────────────────────
			'cart_img_radius'       => '',
			'bubble_badge_bg'       => '',
			'bubble_badge_text'     => '',
			'show_save_later'       => true,
			'dash_menu'             => array(),
			'wpsc_use_brand'        => false,
			'login_email_only'      => true,
			'login_compact'         => true,
			'mobile_hide_back'      => true,
			'login_logo_id'         => 0,    // Media Library image above the login form; 0 = none.
			'login_logo_width'      => '',   // Empty = 160px.
			'login_logo_trim'       => '',   // Visible part of the logo, measured in the admin: "x y w h ratio".
		);
	}

	/**
	 * Get all settings, merged with defaults so new keys always exist.
	 */
	public static function get(): array {
		$saved = get_option( NAHNU_SCT_OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();
		// Validate again on every read ("escape late"): the stored option is
		// never trusted, so nothing unvalidated can reach the generated CSS.
		return self::sanitize( wp_parse_args( $saved, self::defaults() ), $saved );
	}

	/**
	 * Validate a font-family list and return it normalised, or '' if invalid.
	 *
	 * Accepts a comma-separated list of up to eight families. Each family is a
	 * quoted or bare name made of letters, digits, spaces, hyphens and
	 * underscores, or one of the CSS generic keywords. Anything else (braces,
	 * semicolons, parentheses, slashes, colons, angle brackets, backslashes…)
	 * rejects the whole value. Names are re-emitted in single quotes, so the
	 * result is always a plain, inert font-family value.
	 *
	 * @param string $value Raw value.
	 * @return string Safe value, or an empty string.
	 */
	public static function sanitize_font_family( string $value ): string {
		$value = trim( $value );
		if ( '' === $value || strlen( $value ) > 200 ) {
			return '';
		}
		$generic = array( 'serif', 'sans-serif', 'monospace', 'cursive', 'fantasy', 'system-ui', 'ui-serif', 'ui-sans-serif', 'ui-monospace', 'ui-rounded', 'inherit' );
		$parts   = explode( ',', $value );
		if ( count( $parts ) > 8 ) {
			return '';
		}
		$out = array();
		foreach ( $parts as $part ) {
			$part = trim( $part );
			if ( preg_match( '/^([\'"])(.*)\1$/u', $part, $m ) ) {
				$part = trim( $m[2] );
			}
			if ( '' === $part || ! preg_match( '/^[\p{L}\p{N} _-]+$/u', $part ) ) {
				return '';
			}
			$out[] = in_array( strtolower( $part ), $generic, true ) ? strtolower( $part ) : "'" . $part . "'";
		}
		return implode( ', ', $out );
	}

	/**
	 * Sanitise and save POSTed settings.
	 *
	 * @param array $raw Unsanitised key => value pairs.
	 */
	public static function save( array $raw ): bool {
		return update_option( NAHNU_SCT_OPTION, self::sanitize( $raw ) );
	}

	/**
	 * Sanitise a raw settings array (form POST, imported JSON, preview request)
	 * into a complete, safe settings array. Pure — nothing is written.
	 *
	 * @param array      $raw      Untrusted key => value pairs.
	 * @param array|null $existing Stored settings to carry AJAX-managed keys
	 *                             (avatar) from. Defaults to the saved option.
	 */
	public static function sanitize( array $raw, ?array $existing = null ): array {
		$clean = array();
		$defs  = self::defaults();

		// Hex color fields.
		$hex_fields = array(
			'accent_color',
			'cart_border_color',
			'input_border_color',
			'input_border_hover',
			'input_bg',
			'input_color',
			'input_placeholder',
			'input_label_color',
			'dashboard_bg',
			'dashboard_sidebar_bg',
			'dashboard_card_border',
			'dashboard_row_hover',
			'dashboard_row_border',
			'tab_active_color',
		);

		foreach ( $hex_fields as $key ) {
			$val           = isset( $raw[ $key ] ) ? sanitize_hex_color( $raw[ $key ] ) : null;
			$clean[ $key ] = ( is_string( $val ) && '' !== $val ) ? $val : $defs[ $key ];
		}

		// CSS dimension fields (px / rem / em / %).
		$dim_fields = array(
			'cart_width',
			'cart_header_spacing',
			'cart_footer_spacing',
			'cart_transition_speed',
			'cart_btn_radius',
			'bubble_width',
			'bubble_height',
			'bubble_radius',
			'bubble_bottom',
			'bubble_right',
			'input_radius',
			'input_font_size',
			'form_row_spacing',
			'choice_radius',
			'dashboard_sidebar_w',
			'dashboard_card_radius',
			'focus_ring_width',
		);

		foreach ( $dim_fields as $key ) {
			$val = isset( $raw[ $key ] ) ? sanitize_text_field( $raw[ $key ] ) : '';
			// Allow only safe CSS dimension values.
			$clean[ $key ] = preg_match( '/^[\d.]+(px|rem|em|%|ms|s|vh|vw)$/', $val )
				? $val
				: $defs[ $key ];
		}

		// Numeric/decimal fields stored as text.
		$decimal_fields = array( 'cart_backdrop_opacity' );
		foreach ( $decimal_fields as $key ) {
			$val           = isset( $raw[ $key ] ) ? (float) $raw[ $key ] : (float) $defs[ $key ];
			$clean[ $key ] = (string) max( 0, min( 1, $val ) );
		}

		// Font weight (numeric).
		$clean['input_label_weight'] = in_array( (string) ( $raw['input_label_weight'] ?? '' ), array( '400', '500', '600', '700' ), true )
			? (string) $raw['input_label_weight']
			: $defs['input_label_weight'];

		// Box-shadow fields — only allow 'none' or a safe value.
		foreach ( array( 'input_shadow', 'dashboard_card_shadow' ) as $key ) {
			$val           = sanitize_text_field( $raw[ $key ] ?? '' );
			$clean[ $key ] = ( 'none' === $val || ( preg_match( '/^[\d\s\-\(\),\.#a-zA-Z%]+$/', $val ) && ! preg_match( '/url|expression|import|var\(/i', $val ) ) )
				? $val
				: $defs[ $key ];
		}

		// Optional hex colours: empty means "use SureCart's own".
		foreach ( self::optional_hex_fields() as $key ) {
			$val           = isset( $raw[ $key ] ) ? sanitize_hex_color( (string) $raw[ $key ] ) : '';
			$clean[ $key ] = is_string( $val ) ? $val : '';
		}

		// Optional lengths: empty means "use SureCart's own".
		$val                 = isset( $raw['btn_radius'] ) ? sanitize_text_field( (string) $raw['btn_radius'] ) : '';
		$clean['btn_radius'] = preg_match( '/^[\d.]+(px|rem|em|%)$/', $val ) ? $val : '';
		foreach ( array( 'summary_radius', 'cart_img_radius', 'column_gap' ) as $key ) {
			$val           = isset( $raw[ $key ] ) ? sanitize_text_field( (string) $raw[ $key ] ) : '';
			$clean[ $key ] = preg_match( '/^[\d.]+(px|rem|em|%)$/', $val ) ? $val : '';
		}
		$val                     = isset( $raw['base_font_size'] ) ? sanitize_text_field( (string) $raw['base_font_size'] ) : '';
		$clean['base_font_size'] = preg_match( '/^\d{1,2}(\.\d+)?(px|rem)$/', $val ) ? $val : '';
		$clean['form_width']     = in_array( (string) ( $raw['form_width'] ?? '' ), array( '480px', '600px', '720px', '960px' ), true ) ? (string) $raw['form_width'] : '';
		$clean['heading_font']   = self::sanitize_font_family( sanitize_text_field( (string) ( $raw['heading_font'] ?? '' ) ) );

		$val                  = isset( $raw['avatar_size'] ) ? sanitize_text_field( (string) $raw['avatar_size'] ) : '';
		$clean['avatar_size'] = preg_match( '/^\d{1,3}(\.\d+)?(px|rem|em)$/', $val ) ? $val : '';

		// Allow-listed choices.
		$clean['btn_weight']    = in_array( (string) ( $raw['btn_weight'] ?? '' ), array( '500', '600', '700', '800' ), true ) ? (string) $raw['btn_weight'] : '';
		$clean['btn_transform'] = in_array( (string) ( $raw['btn_transform'] ?? '' ), array( 'none', 'uppercase', 'capitalize' ), true ) ? (string) $raw['btn_transform'] : 'none';
		$clean['avatar_shape']  = in_array( (string) ( $raw['avatar_shape'] ?? '' ), array( 'circle', 'rounded', 'square' ), true ) ? (string) $raw['avatar_shape'] : 'circle';
		$clean['avatar_mode']   = 'no_gravatar' === ( $raw['avatar_mode'] ?? '' ) ? 'no_gravatar' : 'always';

		// Bool toggles.
		foreach ( array( 'bubble_enabled', 'show_qty_controls', 'show_coupon', 'show_save_later', 'wpsc_use_brand', 'login_email_only', 'login_compact', 'mobile_hide_back' ) as $key ) {
			$clean[ $key ] = ! empty( $raw[ $key ] );
		}

		// Avatar — managed via AJAX, not the main form POST, so carry the stored
		// values forward. An import may legitimately supply a preset key.
		if ( null === $existing ) {
			$existing = (array) get_option( NAHNU_SCT_OPTION, array() );
		}
		$clean['default_avatar_id']     = isset( $existing['default_avatar_id'] ) ? (int) $existing['default_avatar_id'] : 0;
		$preset                         = $raw['default_avatar_preset'] ?? $existing['default_avatar_preset'] ?? '';
		$clean['default_avatar_preset'] = sanitize_key( (string) $preset );

		// Font family — strict allow-list (see sanitize_font_family()); empty inherits the theme font.
		$clean['font_family'] = self::sanitize_font_family( sanitize_text_field( (string) ( $raw['font_family'] ?? '' ) ) );

		// Tab active background — hex only.
		$tab_bg                 = sanitize_text_field( $raw['tab_active_bg'] ?? '' );
		$tab_bg                 = sanitize_hex_color( $tab_bg );
		$clean['tab_active_bg'] = ( is_string( $tab_bg ) && '' !== $tab_bg ) ? $tab_bg : $defs['tab_active_bg'];

		// Dashboard side menu: an ordered list. Absent from the input (an older import, say) keeps what is stored.
		if ( array_key_exists( 'dash_menu', $raw ) ) {
			$clean['dash_menu'] = self::sanitize_menu( $raw['dash_menu'] );
		} else {
			$clean['dash_menu'] = self::sanitize_menu( $existing['dash_menu'] ?? array() );
		}

		// Login logo: an image from the Media Library. Absent from the input (a preset or an import) keeps what is stored.
		$logo_id                   = array_key_exists( 'login_logo_id', $raw ) ? absint( $raw['login_logo_id'] ) : absint( $existing['login_logo_id'] ?? 0 );
		$clean['login_logo_id']    = ( $logo_id && self::is_logo_file( $logo_id ) ) ? $logo_id : 0;
		$val                       = sanitize_text_field( (string) ( $raw['login_logo_width'] ?? '' ) );
		$val                       = preg_match( '/^\d{2,3}$/', $val ) ? $val . 'px' : $val;
		$clean['login_logo_width'] = ( preg_match( '/^(\d{2,3})px$/', $val, $m ) && (int) $m[1] >= 40 && (int) $m[1] <= 400 ) ? $val : '';
		$trim                      = array_key_exists( 'login_logo_trim', $raw ) ? (string) $raw['login_logo_trim'] : (string) ( $existing['login_logo_trim'] ?? '' );
		$clean['login_logo_trim']  = $clean['login_logo_id'] ? self::sanitize_trim( sanitize_text_field( $trim ) ) : '';

		return $clean;
	}

	/**
	 * Validate the measured visible part of the logo: "x y w h ratio".
	 *
	 * X, y, w and h are fractions of the image (0 to 1); ratio is the image's
	 * width divided by its height. Anything else gives '' (show the whole image).
	 *
	 * @param string $trim Raw value.
	 */
	public static function sanitize_trim( string $trim ): string {
		$parts = preg_split( '/\s+/', trim( $trim ) );
		if ( ! is_array( $parts ) || 5 !== count( $parts ) ) {
			return '';
		}
		foreach ( $parts as $part ) {
			if ( ! is_numeric( $part ) ) {
				return '';
			}
		}
		list( $x, $y, $w, $h, $r ) = array_map( 'floatval', $parts );
		if ( $x < 0 || $y < 0 || $w <= 0.01 || $h <= 0.01 || $x + $w > 1.0001 || $y + $h > 1.0001 || $r < 0.02 || $r > 50 ) {
			return '';
		}
		return implode( ' ', array_map( fn( $n ) => rtrim( rtrim( number_format( $n, 4, '.', '' ), '0' ), '.' ), array( $x, $y, $w, $h, $r ) ) );
	}

	/**
	 * Whether an attachment can be the logo: any Media Library image, SVG included.
	 *
	 * WordPress does not count SVG as an image (and only accepts SVG uploads when
	 * a plugin allows them), so SVG is checked by its file type.
	 *
	 * @param int $id Attachment ID.
	 */
	public static function is_logo_file( int $id ): bool {
		return wp_attachment_is_image( $id ) || 'image/svg+xml' === get_post_mime_type( $id );
	}

	/**
	 * The logo's address and size, or null.
	 *
	 * SVG files have no stored size in WordPress unless an SVG plugin adds one,
	 * so the size is read from the file's own width, height or viewBox.
	 *
	 * @param int $id Attachment ID.
	 * @return array{url:string,width:int,height:int,svg:bool}|null
	 */
	public static function logo_image( int $id ): ?array {
		if ( ! $id || ! self::is_logo_file( $id ) ) {
			return null;
		}
		if ( 'image/svg+xml' !== get_post_mime_type( $id ) ) {
			$src = wp_get_attachment_image_src( $id, 'full' );
			if ( ! $src || empty( $src[1] ) || empty( $src[2] ) ) {
				return null;
			}
			return array(
				'url'    => (string) $src[0],
				'width'  => (int) $src[1],
				'height' => (int) $src[2],
				'svg'    => false,
			);
		}

		$url = (string) wp_get_attachment_url( $id );
		if ( '' === $url ) {
			return null;
		}
		$meta = wp_get_attachment_metadata( $id );
		$w    = is_array( $meta ) && ! empty( $meta['width'] ) ? (float) $meta['width'] : 0;
		$h    = is_array( $meta ) && ! empty( $meta['height'] ) ? (float) $meta['height'] : 0;
		if ( ! $w || ! $h ) {
			list( $w, $h ) = self::svg_size( (string) get_attached_file( $id ) );
		}
		if ( ! $w || ! $h ) {
			// Size unknown: assume a square so the logo still shows.
			$w = 1;
			$h = 1;
		}
		// Whole numbers that keep the shape (for aspect-ratio and the img tag).
		$scale = 1000 / max( $w, $h );
		return array(
			'url'    => $url,
			'width'  => max( 1, (int) round( $w * $scale ) ),
			'height' => max( 1, (int) round( $h * $scale ) ),
			'svg'    => true,
		);
	}

	/**
	 * Read the width and height of an SVG file from its root tag.
	 *
	 * @param string $file Path to the file.
	 * @return array{0:float,1:float}
	 */
	private static function svg_size( string $file ): array {
		if ( '' === $file || ! is_readable( $file ) ) {
			return array( 0, 0 );
		}
		$head = (string) file_get_contents( $file, false, null, 0, 4096 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads the start of a local Media Library file.
		if ( ! preg_match( '/<svg\b[^>]*>/i', $head, $tag ) ) {
			return array( 0, 0 );
		}
		if ( preg_match( '/\sviewBox\s*=\s*["\']\s*[-\d.]+[\s,]+[-\d.]+[\s,]+([\d.]+)[\s,]+([\d.]+)/i', $tag[0], $vb ) ) {
			return array( (float) $vb[1], (float) $vb[2] );
		}
		$w = preg_match( '/\swidth\s*=\s*["\']\s*([\d.]+)(px)?\s*["\']/i', $tag[0], $mw ) ? (float) $mw[1] : 0;
		$h = preg_match( '/\sheight\s*=\s*["\']\s*([\d.]+)(px)?\s*["\']/i', $tag[0], $mh ) ? (float) $mh[1] : 0;
		return array( $w, $h );
	}

	/**
	 * Hex colour settings where an empty value means "use SureCart's own".
	 *
	 * @return string[]
	 */
	public static function optional_hex_fields(): array {
		return array(
			'btn_hover',
			'badge_paid_bg',
			'badge_paid_text',
			'badge_pending_bg',
			'badge_pending_text',
			'badge_refunded_bg',
			'badge_refunded_text',
			'color_surface',
			'color_text',
			'color_muted',
			'summary_bg',
			'bubble_badge_bg',
			'bubble_badge_text',
		);
	}

	/**
	 * The side-menu items SureCart ships, keyed by the slug it uses, with the label it shows.
	 *
	 * @return array<string,string>
	 */
	public static function menu_default_items(): array {
		return array(
			'dashboard'     => __( 'Dashboard', 'nahnu-surecart-theme' ),
			'orders'        => __( 'Orders', 'nahnu-surecart-theme' ),
			'invoices'      => __( 'Invoices', 'nahnu-surecart-theme' ),
			'subscriptions' => __( 'Plans', 'nahnu-surecart-theme' ),
			'downloads'     => __( 'Downloads', 'nahnu-surecart-theme' ),
			'saved'         => __( 'Saved', 'nahnu-surecart-theme' ),
		);
	}

	/**
	 * Other SureCart dashboard pages that SureCart can show but does not put in
	 * the side menu itself. Off until switched on in the side-menu editor.
	 *
	 * Key => array( default label, icon, SureCart model, SureCart action ).
	 *
	 * @return array<string,array{0:string,1:string,2:string,3:string}>
	 */
	public static function menu_extra_items(): array {
		return array(
			'licenses'     => array( __( 'Licenses', 'nahnu-surecart-theme' ), 'key', 'license', 'index' ),
			'payments'     => array( __( 'Payment history', 'nahnu-surecart-theme' ), 'dollar-sign', 'charge', 'index' ),
			'account_info' => array( __( 'Account details', 'nahnu-surecart-theme' ), 'user', 'user', 'edit' ),
			'billing_info' => array( __( 'Billing details', 'nahnu-surecart-theme' ), 'credit-card', 'customer', 'show' ),
		);
	}

	/**
	 * Every built-in menu item, SureCart's own then the extra pages: key => default label.
	 *
	 * @return array<string,string>
	 */
	public static function menu_builtin_items(): array {
		$items = self::menu_default_items();
		foreach ( self::menu_extra_items() as $key => $extra ) {
			$items[ $key ] = $extra[0];
		}
		return $items;
	}

	/**
	 * Icons a custom menu link may use (all exist in SureCart's own icon set).
	 *
	 * @return string[]
	 */
	public static function menu_icons(): array {
		return array( 'link', 'external-link', 'star', 'heart', 'gift', 'book-open', 'help-circle', 'life-buoy', 'mail', 'file-text', 'key', 'shield', 'home', 'package', 'users', 'user', 'download', 'server', 'shopping-bag', 'credit-card' );
	}

	/**
	 * Validate the dashboard side-menu list.
	 *
	 * Each item is a SureCart slug or a custom link ("custom_" plus letters and digits). Labels are
	 * plain text, link URLs are http(s) or a site-relative path, icons come from a fixed list.
	 *
	 * @param mixed $raw Unsanitised list.
	 * @return array<int,array<string,mixed>>
	 */
	public static function sanitize_menu( $raw ): array {
		if ( ! is_array( $raw ) ) {
			return array();
		}
		$defaults = self::menu_builtin_items();
		$icons    = self::menu_icons();
		$out      = array();
		$seen     = array();

		foreach ( $raw as $item ) {
			if ( ! is_array( $item ) || count( $out ) >= 16 ) {
				continue;
			}
			$key = isset( $item['key'] ) ? sanitize_key( (string) $item['key'] ) : '';
			if ( '' === $key || isset( $seen[ $key ] ) ) {
				continue;
			}
			$is_custom = (bool) preg_match( '/^custom_[a-z0-9]{4,12}$/', $key );
			if ( ! $is_custom && ! isset( $defaults[ $key ] ) ) {
				continue;
			}

			$label = sanitize_text_field( (string) ( $item['label'] ?? '' ) );
			$label = function_exists( 'mb_substr' ) ? mb_substr( $label, 0, 40 ) : substr( $label, 0, 40 );
			$row   = array(
				'key'   => $key,
				'label' => $label,
				'show'  => ! empty( $item['show'] ) || 'dashboard' === $key,
			);

			if ( $is_custom ) {
				$url = trim( sanitize_text_field( (string) ( $item['url'] ?? '' ) ) );
				if ( '' === $label || '' === $url || strlen( $url ) > 300 || 0 === strpos( $url, '//' ) ) {
					continue;
				}
				$url = esc_url_raw( $url, array( 'http', 'https' ) );
				if ( '' === $url ) {
					continue;
				}
				$icon        = isset( $item['icon'] ) ? (string) $item['icon'] : 'link';
				$row['url']  = $url;
				$row['icon'] = in_array( $icon, $icons, true ) ? $icon : 'link';
			}

			$seen[ $key ] = true;
			$out[]        = $row;
		}
		return $out;
	}

	/**
	 * Keys that are safe to export/import between sites.
	 * The media attachment ID is site-specific and is excluded.
	 */
	public static function portable_keys(): array {
		return array_values( array_diff( array_keys( self::defaults() ), array( 'default_avatar_id' ) ) );
	}

	/**
	 * Reset to factory defaults.
	 */
	public static function reset(): void {
		update_option( NAHNU_SCT_OPTION, self::defaults() );
	}
}
