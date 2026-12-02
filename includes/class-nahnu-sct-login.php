<?php
/**
 * Email-only wording on the SureCart login screen.
 *
 * SureCart's login form labels its field "Username or Email Address" from
 * inside a script, so CSS cannot change it. This class changes the wording
 * through the translation layer instead (nothing is edited or hidden) and
 * does the same for the matching "no account" message. The field still
 * accepts whatever SureCart accepts; only the wording changes.
 *
 * It also adds the optional logo above the login card. SureCart prints the
 * form as <sc-login-form> when a logged-out visitor opens the dashboard; the
 * logo is placed just before it, in the page itself (not in SureCart's code).
 * On SureCart's own dashboard template the logo goes into its existing home
 * links instead (see Nahnu_SCT_CSS_Builder::login_logo()).
 *
 * @package NahnuSureCartTheme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Login screen wording.
 */
class Nahnu_SCT_Login {

	/**
	 * Whether the logo was already added on this page.
	 *
	 * @var bool
	 */
	private $logo_done = false;

	/**
	 * Hook the wording changes and the logo.
	 */
	public function __construct() {
		add_action( 'wp_print_footer_scripts', array( $this, 'print_label' ), 1 );
		add_filter( 'gettext', array( $this, 'server_text' ), 20, 3 );
		add_filter( 'render_block', array( $this, 'add_logo' ), 20 );
		add_filter( 'do_shortcode_tag', array( $this, 'add_logo' ), 20 );
	}

	/**
	 * Whether the page uses SureCart's own dashboard template. That template
	 * already has a home link above the login form, which gets the logo by CSS,
	 * so the logo is not added a second time.
	 */
	private static function is_dashboard_template(): bool {
		$slug = is_singular() ? (string) get_page_template_slug( get_queried_object_id() ) : '';
		return false !== strpos( $slug, 'template-surecart-dashboard' );
	}

	/**
	 * Put the logo before SureCart's login form, once per page.
	 *
	 * @param mixed $html Block or shortcode output.
	 * @return mixed
	 */
	public function add_logo( $html ) {
		if ( $this->logo_done || is_admin() || ! is_string( $html ) || false === strpos( $html, '<sc-login-form' ) ) {
			return $html;
		}
		$settings = Nahnu_SCT_Settings::get();
		$id       = (int) $settings['login_logo_id'];
		if ( ! $id || self::is_dashboard_template() ) {
			return $html;
		}
		if ( ! Nahnu_SCT_Settings::logo_image( $id ) ) {
			return $html;
		}
		$this->logo_done = true;
		// The image is the link's background (see Nahnu_SCT_CSS_Builder::login_logo()), so only its visible part shows.
		$logo = '<div class="nahnu-sct-login-logo"><a href="' . esc_url( home_url( '/' ) ) . '" aria-label="' . esc_attr( get_bloginfo( 'name' ) ) . '"></a></div>';
		$pos  = strpos( $html, '<sc-login-form' );
		return substr( $html, 0, $pos ) . $logo . substr( $html, $pos );
	}

	/**
	 * Whether the email-only wording is switched on.
	 */
	private function enabled(): bool {
		$settings = Nahnu_SCT_Settings::get();
		return ! empty( $settings['login_email_only'] );
	}

	/**
	 * Add the new label to SureCart's script translations, once, before they run.
	 */
	public function print_label(): void {
		if ( ! $this->enabled() ) {
			return;
		}
		$data = array(
			'Username or Email Address' => array( __( 'Email address', 'nahnu-surecart-theme' ) ),
		);
		$js   = 'if ( window.wp && wp.i18n && wp.i18n.setLocaleData ) { wp.i18n.setLocaleData( ' . wp_json_encode( $data ) . ', "surecart" ); }';
		foreach ( array( 'surecart-components', 'surecart-i18n' ) as $handle ) {
			if ( wp_script_is( $handle, 'enqueued' ) && ! wp_script_is( $handle, 'done' ) ) {
				wp_add_inline_script( $handle, $js, 'after' );
			}
		}
	}

	/**
	 * Match the "no account" message from SureCart's own server code.
	 *
	 * @param string $translation Translated text.
	 * @param string $text        Original text.
	 * @param string $domain      Text domain.
	 * @return string
	 */
	public function server_text( $translation, $text, $domain ) {
		if ( 'surecart' !== $domain || 'There is no account with that username or email address.' !== $text || ! $this->enabled() ) {
			return $translation;
		}
		return __( 'There is no account with that email address.', 'nahnu-surecart-theme' );
	}
}
