<?php
/**
 * Admin — settings page under Settings > Custom Theme for SureCart.
 *
 * Layout: top bar (title + save/reset, always visible), left section nav,
 * inspector-style field rows in the middle, sticky live preview on the right.
 *
 * @package NahnuSureCartTheme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings page.
 */
class Nahnu_SCT_Admin {

	/**
	 * Current settings, set in render_page().
	 *
	 * @var array
	 */
	private array $s = array();

	/**
	 * Section currently shown (from ?tab=, validated in render_page()).
	 *
	 * @var string
	 */
	private string $tab = 'brand';

	/** Hook into admin. */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'handle_save' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/** Register the Settings submenu page. */
	public function add_menu(): void {
		add_options_page(
			__( 'Nahnu Custom Theme for SureCart', 'nahnu-surecart-theme' ),
			__( 'Custom Theme for SureCart', 'nahnu-surecart-theme' ),
			'manage_options',
			'nahnu-sct-settings',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Load admin assets on our page only.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue( string $hook ): void {
		if ( 'settings_page_nahnu-sct-settings' !== $hook ) {
			return;
		}
		$css_ver = file_exists( NAHNU_SCT_DIR . 'assets/css/admin.css' ) ? filemtime( NAHNU_SCT_DIR . 'assets/css/admin.css' ) : NAHNU_SCT_VERSION;
		$js_ver  = file_exists( NAHNU_SCT_DIR . 'assets/js/admin.js' ) ? filemtime( NAHNU_SCT_DIR . 'assets/js/admin.js' ) : NAHNU_SCT_VERSION;

		wp_enqueue_style( 'nahnu-sct-admin', NAHNU_SCT_URL . 'assets/css/admin.css', array(), $css_ver );
		wp_enqueue_script( 'nahnu-sct-admin', NAHNU_SCT_URL . 'assets/js/admin.js', array( 'media-editor' ), $js_ver, true );
		wp_localize_script( 'nahnu-sct-admin', 'nahnuSctTools', Nahnu_SCT_Tools::js_data() );
	}

	/** Handle the Save / Reset submit, then redirect back. */
	public function handle_save(): void {
		if ( ! isset( $_POST['nst_save'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'nahnu-surecart-theme' ) );
		}
		check_admin_referer( 'nahnu_sct_save_settings' );

		$tab = isset( $_POST['nst_tab'] ) ? sanitize_key( wp_unslash( $_POST['nst_tab'] ) ) : 'brand';

		if ( isset( $_POST['nst_reset'] ) ) {
			Nahnu_SCT_Settings::reset();
			$this->redirect(
				array(
					'reset' => '1',
					'tab'   => $tab,
				)
			);
		}

		// Every value is re-validated against its own rule in Nahnu_SCT_Settings::sanitize().
		Nahnu_SCT_Settings::save( map_deep( wp_unslash( $_POST ), 'sanitize_text_field' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- map_deep() sanitizes every leaf.
		$this->redirect(
			array(
				'saved' => '1',
				'tab'   => $tab,
			)
		);
	}

	/**
	 * Redirect back to the settings page.
	 *
	 * @param array $args Extra query args.
	 */
	private function redirect( array $args ): void {
		wp_safe_redirect( add_query_arg( array_merge( array( 'page' => 'nahnu-sct-settings' ), $args ), admin_url( 'options-general.php' ) ) );
		exit;
	}

	// ── Field helpers ────────────────────────────────────────────────────────
	// Every setting renders as one row: label + hint on the left, control right.

	/**
	 * Output one settings row.
	 *
	 * @param string $label    Row label.
	 * @param string $control  Control markup from one of the helpers below (already escaped).
	 * @param string $hint     Optional helper text under the label.
	 * @param string $input_id Optional id of the control the label points at.
	 */
	private function row( string $label, string $control, string $hint = '', string $input_id = '' ): void {
		echo '<div class="nst-row">';
		echo '<div class="nst-row-label"><label' . ( '' !== $input_id ? ' for="' . esc_attr( $input_id ) . '"' : '' ) . '>' . esc_html( $label ) . '</label>';
		if ( '' !== $hint ) {
			echo '<span class="nst-hint">' . esc_html( $hint ) . '</span>';
		}
		echo '</div>';
		echo '<div class="nst-row-control">' . $control . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built by color()/text()/select()/toggle()/range(), which escape every value.
		echo '</div>';
	}

	/**
	 * Colour picker with a hex readout.
	 *
	 * @param string $name Setting key.
	 */
	private function color( string $name ): string {
		$v = esc_attr( $this->s[ $name ] );
		return '<label class="nst-color">'
			. '<input type="color" name="' . esc_attr( $name ) . '" id="' . esc_attr( $name ) . '" value="' . $v . '">'
			. '<span class="nst-color-hex" data-for="' . esc_attr( $name ) . '">' . $v . '</span>'
			. '</label>';
	}

	/**
	 * Text input.
	 *
	 * @param string $name        Setting key.
	 * @param string $placeholder Placeholder text.
	 * @param string $size        'sm' or 'lg'.
	 */
	private function text( string $name, string $placeholder = '', string $size = 'sm' ): string {
		return '<input type="text" class="nst-input nst-input--' . esc_attr( $size ) . '" name="' . esc_attr( $name ) . '" id="' . esc_attr( $name ) . '"'
			. ' value="' . esc_attr( $this->s[ $name ] ) . '" placeholder="' . esc_attr( $placeholder ) . '">';
	}

	/**
	 * Select box.
	 *
	 * @param string $name    Setting key.
	 * @param array  $options value => label.
	 */
	private function select( string $name, array $options ): string {
		$h = '<select class="nst-select" name="' . esc_attr( $name ) . '" id="' . esc_attr( $name ) . '">';
		foreach ( $options as $val => $label ) {
			$h .= '<option value="' . esc_attr( $val ) . '"' . selected( (string) $this->s[ $name ], (string) $val, false ) . '>' . esc_html( $label ) . '</option>';
		}
		return $h . '</select>';
	}

	/**
	 * On/off switch.
	 *
	 * @param string $name Setting key.
	 */
	private function toggle( string $name ): string {
		return '<label class="nst-toggle"><input type="checkbox" name="' . esc_attr( $name ) . '" id="' . esc_attr( $name ) . '" value="1"'
			. checked( ! empty( $this->s[ $name ] ), true, false ) . '><span class="nst-toggle-track"></span></label>';
	}

	/**
	 * Optional colour: a picker plus a hex box that may be left empty, which
	 * means "use SureCart's own colour". The hex box is the field that is saved.
	 *
	 * @param string $name Setting key.
	 */
	private function optional_color( string $name ): string {
		$v    = (string) $this->s[ $name ];
		$pick = '' !== $v ? $v : '#888888';
		return '<span class="nst-opt-color">'
			. '<input type="color" class="nst-opt-pick" value="' . esc_attr( $pick ) . '" aria-label="' . esc_attr__( 'Pick a colour', 'nahnu-surecart-theme' ) . '">'
			. '<input type="text" class="nst-input nst-input--hex" name="' . esc_attr( $name ) . '" id="' . esc_attr( $name ) . '" value="' . esc_attr( $v ) . '" maxlength="7" placeholder="' . esc_attr__( 'Default', 'nahnu-surecart-theme' ) . '">'
			. '<button type="button" class="nst-opt-clear" aria-label="' . esc_attr__( 'Use the SureCart default', 'nahnu-surecart-theme' ) . '"' . ( '' === $v ? ' hidden' : '' ) . '>&times;</button>'
			. '</span>';
	}

	/**
	 * Range slider with a live value readout.
	 *
	 * @param string $name Setting key.
	 * @param string $min  Minimum.
	 * @param string $max  Maximum.
	 * @param string $step Step.
	 */
	private function range( string $name, string $min, string $max, string $step ): string {
		$v = esc_attr( $this->s[ $name ] );
		return '<span class="nst-range-wrap"><input type="range" class="nst-range" name="' . esc_attr( $name ) . '" id="' . esc_attr( $name ) . '"'
			. ' min="' . esc_attr( $min ) . '" max="' . esc_attr( $max ) . '" step="' . esc_attr( $step ) . '" value="' . $v . '">'
			. '<output class="nst-range-val">' . $v . '</output></span>';
	}

	/**
	 * Open a titled card of rows.
	 *
	 * @param string $title Card title.
	 * @param string $desc  Optional description.
	 */
	private function section_open( string $title, string $desc = '' ): void {
		echo '<section class="nst-section"><header class="nst-section-head"><h2>' . esc_html( $title ) . '</h2>';
		if ( $desc ) {
			echo '<p>' . esc_html( $desc ) . '</p>';
		}
		echo '</header><div class="nst-rows">';
	}

	/**
	 * Media Library picker for the login logo: a hidden ID field plus preview.
	 */
	private function logo_picker(): string {
		$id   = (int) $this->s['login_logo_id'];
		$logo = $id ? Nahnu_SCT_Settings::logo_image( $id ) : null;
		$full = $logo ? $logo['url'] : '';
		$url  = $id ? wp_get_attachment_image_url( $id, 'medium' ) : '';
		if ( $id && ! $url ) {
			$url = $full; // SVG has no resized copy.
		}
		return '<div class="nst-logo-pick" data-full="' . esc_url( $full ) . '" data-svg="' . ( $logo && $logo['svg'] ? '1' : '' ) . '">'
			. '<input type="hidden" name="login_logo_id" id="login_logo_id" value="' . esc_attr( (string) $id ) . '">'
			. '<input type="hidden" name="login_logo_trim" id="login_logo_trim" value="' . esc_attr( $this->s['login_logo_trim'] ) . '">'
			. '<span class="nst-logo-thumb"' . ( $url ? '' : ' hidden' ) . '><img src="' . esc_url( (string) $url ) . '" alt=""></span>'
			. '<button type="button" class="nst-btn" id="nst-logo-choose">' . esc_html__( 'Choose logo', 'nahnu-surecart-theme' ) . '</button>'
			. '<button type="button" class="nst-btn nst-btn--ghost" id="nst-logo-remove"' . ( $id ? '' : ' hidden' ) . '>' . esc_html__( 'Remove', 'nahnu-surecart-theme' ) . '</button>'
			. '</div>';
	}

	/** Close a card opened with section_open(). */
	private function section_close(): void {
		echo '</div></section>';
	}

	// ── Page ─────────────────────────────────────────────────────────────────

	/** Render the settings page. */
	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$this->s = Nahnu_SCT_Settings::get();
		$s       = $this->s;

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only display state from the redirect after save; nothing is written here.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'brand';
		if ( ! in_array( $tab, array( 'brand', 'cart', 'checkout', 'account', 'integrations', 'tools', 'about' ), true ) ) {
			$tab = 'brand';
		}
		$notice = '';
		if ( isset( $_GET['saved'] ) ) {
			$notice = 'saved';
		} elseif ( isset( $_GET['reset'] ) ) {
			$notice = 'reset';
		}
		// phpcs:enable
		$this->tab = $tab;

		$nav = array(
			'brand'        => array( __( 'Brand', 'nahnu-surecart-theme' ), 'M12 2 2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5' ),
			'cart'         => array( __( 'Mini Cart', 'nahnu-surecart-theme' ), 'M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4zM3 6h18M16 10a4 4 0 0 1-8 0' ),
			'checkout'     => array( __( 'Checkout', 'nahnu-surecart-theme' ), 'M1 4h22v16H1zM1 10h22' ),
			'account'      => array( __( 'Account', 'nahnu-surecart-theme' ), 'M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M12 3a4 4 0 1 0 0 8 4 4 0 0 0 0-8z' ),
			'tools'        => array( __( 'Presets & Tools', 'nahnu-surecart-theme' ), 'M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z' ),
			'integrations' => array( __( 'Integrations', 'nahnu-surecart-theme' ), 'M12 22v-5M9 8V2M15 8V2M18 8v5a4 4 0 0 1-4 4h-4a4 4 0 0 1-4-4V8z' ),
			'about'        => array( __( 'About', 'nahnu-surecart-theme' ), 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20zM12 16v-4M12 8h.01' ),
		);
		?>
		<div class="nst-app" data-tab="<?php echo esc_attr( $tab ); ?>">

			<!-- ── Top bar ──────────────────────────────────────── -->
			<header class="nst-topbar">
				<div class="nst-brand">
					<span class="nst-brand-mark"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg></span>
					<div>
						<h1><?php esc_html_e( 'Nahnu Custom Theme for SureCart', 'nahnu-surecart-theme' ); ?></h1>
						<p><?php esc_html_e( 'Unofficial. Styles the cart, checkout and account dashboard.', 'nahnu-surecart-theme' ); ?></p>
					</div>
				</div>
				<div class="nst-topbar-actions">
					<span class="nst-save-state" id="nst-save-state" data-state="<?php echo esc_attr( '' !== $notice ? $notice : 'clean' ); ?>">
						<span class="nst-save-state-dot"></span>
						<span class="nst-save-state-text">
						<?php
						if ( 'saved' === $notice ) {
							esc_html_e( 'Saved — live on your site', 'nahnu-surecart-theme' ); } elseif ( 'reset' === $notice ) {
							esc_html_e( 'Reset to defaults', 'nahnu-surecart-theme' ); } else {
								esc_html_e( 'No unsaved changes', 'nahnu-surecart-theme' ); }
							?>
						</span>
					</span>
					<button type="submit" form="nst-form" name="nst_reset" value="1" class="nst-btn nst-btn--ghost"
						onclick="return confirm('<?php echo esc_js( __( 'Reset every setting to its default?', 'nahnu-surecart-theme' ) ); ?>')">
						<?php esc_html_e( 'Reset', 'nahnu-surecart-theme' ); ?>
					</button>
					<button type="submit" form="nst-form" class="nst-btn nst-btn--primary" id="nst-save-btn">
						<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
						<?php esc_html_e( 'Save changes', 'nahnu-surecart-theme' ); ?>
					</button>
				</div>
			</header>

			<div class="nst-body">

				<!-- ── Section rail ─────────────────────────────── -->
				<aside class="nst-rail">
					<nav class="nst-nav" aria-label="<?php esc_attr_e( 'Settings sections', 'nahnu-surecart-theme' ); ?>">
						<?php
						$nst_groups = array(
							__( 'Style', 'nahnu-surecart-theme' ) => array( 'brand', 'cart', 'checkout', 'account' ),
							__( 'More', 'nahnu-surecart-theme' )  => array( 'tools', 'integrations', 'about' ),
						);
						foreach ( $nst_groups as $group_label => $group_keys ) :
							?>
							<p class="nst-rail-group"><?php echo esc_html( $group_label ); ?></p>
							<?php foreach ( $group_keys as $key ) : ?>
								<?php list( $label, $icon ) = $nav[ $key ]; ?>
								<button type="button" class="nst-tab<?php echo $key === $tab ? ' active' : ''; ?>" data-tab="<?php echo esc_attr( $key ); ?>">
									<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?php echo esc_attr( $icon ); ?>"/></svg>
									<span class="nst-tab-text"><?php echo esc_html( $label ); ?></span>
								</button>
								<ul class="nst-rail-index" data-for="<?php echo esc_attr( $key ); ?>"></ul>
							<?php endforeach; ?>
						<?php endforeach; ?>
					</nav>
				</aside>

				<!-- ── Settings ─────────────────────────────────── -->
				<main class="nst-main">
					<form method="post" action="" id="nst-form" class="nst-form">
						<?php wp_nonce_field( 'nahnu_sct_save_settings' ); ?>
						<input type="hidden" name="nst_save" value="1">
						<input type="hidden" name="nst_tab" id="nst_tab" value="<?php echo esc_attr( $tab ); ?>">

						<?php $this->panel_brand(); ?>
						<?php $this->panel_cart(); ?>
						<?php $this->panel_checkout(); ?>
						<?php $this->panel_account(); ?>
						<?php $this->panel_integrations(); ?>

						<div class="nst-panel<?php echo 'tools' === $tab ? ' active' : ''; ?>" id="nst-tab-tools">
							<?php Nahnu_SCT_Tools::render_tools_tab(); ?>
						</div>
					</form>

					<div class="nst-panel<?php echo 'tools' === $tab ? ' active' : ''; ?>" id="nst-tab-tools-import">
						<?php Nahnu_SCT_Tools::render_import_form(); ?>
					</div>

					<div class="nst-panel<?php echo 'about' === $tab ? ' active' : ''; ?>" id="nst-tab-about">
						<?php $this->panel_about(); ?>
					</div>
				</main>

				<!-- ── Preview ──────────────────────────────────── -->
				<aside class="nst-preview">
					<div class="nst-preview-bar">
						<div class="nst-preview-views">
							<button type="button" class="nst-pv-btn active" data-view="cart"><?php esc_html_e( 'Cart', 'nahnu-surecart-theme' ); ?></button>
							<button type="button" class="nst-pv-btn" data-view="checkout"><?php esc_html_e( 'Checkout', 'nahnu-surecart-theme' ); ?></button>
							<button type="button" class="nst-pv-btn" data-view="dashboard"><?php esc_html_e( 'Dashboard', 'nahnu-surecart-theme' ); ?></button>
						</div>
						<button type="button" class="nst-pv-device" id="nst-pv-rtl" aria-pressed="false" title="<?php esc_attr_e( 'Preview right-to-left (Arabic, Hebrew)', 'nahnu-surecart-theme' ); ?>">
							<span>RTL</span>
						</button>
						<button type="button" class="nst-pv-device" id="nst-pv-device" aria-pressed="false" title="<?php esc_attr_e( 'Show the preview at phone width', 'nahnu-surecart-theme' ); ?>">
							<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="7" y="2" width="10" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>
							<span><?php esc_html_e( 'Phone', 'nahnu-surecart-theme' ); ?></span>
						</button>
						<span class="nst-preview-status" id="nst-preview-status"><?php esc_html_e( 'Live preview', 'nahnu-surecart-theme' ); ?></span>
					</div>
					<iframe id="nst-preview" class="nst-preview-frame" title="<?php esc_attr_e( 'Theme preview', 'nahnu-surecart-theme' ); ?>"
						srcdoc="<?php echo esc_attr( Nahnu_SCT_Tools::preview_doc( $s ) ); ?>"></iframe>
					<p class="nst-preview-note"><?php esc_html_e( 'Built from SureCart 4.14 class names and stylesheet rules. A cart customised in the Site Editor may differ slightly.', 'nahnu-surecart-theme' ); ?></p>
				</aside>

			</div>
		</div>
		<?php
	}

	// ── Panels ───────────────────────────────────────────────────────────────

	/**
	 * Open a tab panel.
	 *
	 * @param string $key   Tab key.
	 * @param string $title Panel heading.
	 * @param string $lede  One-line intro.
	 */
	private function panel_open( string $key, string $title, string $lede ): void {
		echo '<div class="nst-panel' . ( $this->tab === $key ? ' active' : '' ) . '" id="nst-tab-' . esc_attr( $key ) . '">';
		echo '<div class="nst-panel-head"><h2>' . esc_html( $title ) . '</h2><p>' . esc_html( $lede ) . '</p></div>';
	}

	/** Close a panel opened with panel_open(). */
	private function panel_close(): void {
		echo '</div>';
	}

	/** Brand tab: accent, font, avatar. */
	private function panel_brand(): void {
		$s = $this->s;
		$this->panel_open( 'brand', __( 'Brand', 'nahnu-surecart-theme' ), __( 'The accent colour is used on every button, badge, focus ring and selected state across all three areas.', 'nahnu-surecart-theme' ) );

		$this->section_open( __( 'Accent colour', 'nahnu-surecart-theme' ) );
		$swatches = array(
			'#1a1a1a' => 'Obsidian',
			'#2563eb' => 'Blue',
			'#7c3aed' => 'Violet',
			'#db2777' => 'Pink',
			'#dc2626' => 'Red',
			'#ea580c' => 'Orange',
			'#ca8a04' => 'Amber',
			'#16a34a' => 'Green',
			'#0891b2' => 'Cyan',
			'#475569' => 'Slate',
		);
		$sw       = '<div class="nst-swatches">';
		foreach ( $swatches as $hex => $label ) {
			$on  = strtolower( $s['accent_color'] ) === $hex ? ' active' : '';
			$sw .= '<span class="nst-swatch' . $on . '" style="background:' . esc_attr( $hex ) . '" data-color="' . esc_attr( $hex ) . '" title="' . esc_attr( $label ) . '"></span>';
		}
		$sw .= '</div>';
		$this->row( __( 'Accent', 'nahnu-surecart-theme' ), $this->color( 'accent_color' ) . '<input type="text" class="nst-input nst-input--hex" id="accent_color_hex" value="' . esc_attr( $s['accent_color'] ) . '" maxlength="7" aria-label="Hex">', __( 'Buttons, selected states, focus rings. Text colour on it is chosen automatically for contrast.', 'nahnu-surecart-theme' ), 'accent_color' );
		$this->row( __( 'Quick picks', 'nahnu-surecart-theme' ), $sw );
		/* translators: %s: the contrast ratio, for example 3.6 */
		$contrast_msg = __( 'Button text on this accent colour is hard to read (contrast %s:1, 4.5:1 or more is recommended). Try a darker or a lighter accent.', 'nahnu-surecart-theme' );
		echo '<p class="nst-warn" id="nst-contrast" role="status" hidden data-template="' . esc_attr( $contrast_msg ) . '"></p>';
		$this->section_close();

		$this->section_open( __( 'Text & surface colours', 'nahnu-surecart-theme' ), __( 'For a dark theme or a custom palette. Empty keeps SureCart\'s own colours. The checkout page background comes from your WordPress theme, not from this plugin.', 'nahnu-surecart-theme' ) );
		$this->row( __( 'Surface', 'nahnu-surecart-theme' ), $this->optional_color( 'color_surface' ), __( 'Cart drawer, plan cards and dashboard cards.', 'nahnu-surecart-theme' ), 'color_surface' );
		$this->row( __( 'Body text', 'nahnu-surecart-theme' ), $this->optional_color( 'color_text' ), __( 'Cart, checkout and dashboard rows.', 'nahnu-surecart-theme' ), 'color_text' );
		$this->row( __( 'Muted text', 'nahnu-surecart-theme' ), $this->optional_color( 'color_muted' ), __( 'Descriptions, plan names and helper text.', 'nahnu-surecart-theme' ), 'color_muted' );
		$this->section_close();

		$this->section_open( __( 'Typography', 'nahnu-surecart-theme' ) );
		$this->row( __( 'Font family', 'nahnu-surecart-theme' ), $this->text( 'font_family', "'Inter', sans-serif", 'lg' ), __( 'Blank inherits your theme font. Any CSS font stack works.', 'nahnu-surecart-theme' ), 'font_family' );
		$this->row( __( 'Heading font', 'nahnu-surecart-theme' ), $this->text( 'heading_font', "'Playfair Display', serif", 'lg' ), __( 'Checkout and cart headings. Blank uses the font above.', 'nahnu-surecart-theme' ), 'heading_font' );
		$this->row( __( 'Base font size', 'nahnu-surecart-theme' ), $this->text( 'base_font_size', '16px' ), __( 'Checkout text size (SureCart uses 16px). Blank keeps it.', 'nahnu-surecart-theme' ), 'base_font_size' );
		$this->section_close();

		( new Nahnu_SCT_Avatar() )->render_ui( $s );

		$this->panel_close();
	}

	/**
	 * Plugins listed on the About tab.
	 *
	 * Static, informational links only: this plugin makes no request to any of these sites.
	 *
	 * @return array<int, array{name: string, tag: string, url: string, text: string, steps?: string[], note?: string}>
	 */
	private function about_plugins(): array {
		return array(
			array(
				'name'  => 'WP Smart Consent',
				'tag'   => __( 'Works with SureCart', 'nahnu-surecart-theme' ),
				'url'   => 'https://www.wpsmartconsent.com/',
				'text'  => __( 'Marketing consent, not a cookie banner. It adds one opt-in checkbox to your SureCart checkout, sends each opt-in to your email tools and keeps a tamper-evident consent log. It works alongside your existing cookie plugin.', 'nahnu-surecart-theme' ),
				'steps' => array(
					__( 'Turn on SureCart in the plugin\'s Checkouts settings and choose where the checkbox appears.', 'nahnu-surecart-theme' ),
					__( 'Connect your email tools by pasting an API key. Your lists and tags load automatically.', 'nahnu-surecart-theme' ),
					__( 'Opt-ins are forwarded to your tools and logged as they happen. If a tool is down, checkout carries on, so customers never wait on your CRM.', 'nahnu-surecart-theme' ),
				),
			),
			array(
				'name' => 'WP Bunny Connector',
				'tag'  => __( 'Free', 'nahnu-surecart-theme' ),
				'url'  => 'https://www.wpbunnyconnector.com/',
				'text' => __( 'This is how we run SureCart behind Bunny. It caches your HTML at Bunny.net\'s edge, deploys edge rules, syncs cache purges, and builds bypass rules from SureCart\'s own pages automatically, with no URLs to enter by hand.', 'nahnu-surecart-theme' ),
				'note' => __( 'An independent tool, not affiliated with or endorsed by Bunny.net.', 'nahnu-surecart-theme' ),
			),
			array(
				'name' => 'WP LinkCanvas',
				'tag'  => __( 'Link in bio', 'nahnu-surecart-theme' ),
				'url'  => 'https://www.wplinkcanvas.com/',
				'text' => __( 'Our link-in-bio plugin: self-hosted bio pages on your own site, sold as a single payment. Multilingual pages, country targeting, built-in themes and video support.', 'nahnu-surecart-theme' ),
			),
			array(
				'name' => 'WP WAF Manager',
				'tag'  => __( 'Cloudflare', 'nahnu-surecart-theme' ),
				'url'  => 'https://www.wpwafmanager.com/',
				'text' => __( 'One-click Cloudflare rules for your WordPress site.', 'nahnu-surecart-theme' ),
			),
			array(
				'name' => 'Nahnu Login Shield',
				'tag'  => __( 'Free', 'nahnu-surecart-theme' ),
				'url'  => 'https://www.nahnuloginshield.com/',
				'text' => __( 'Our free login protection plugin: lockouts, CAPTCHA, two-factor authentication, passkeys and geo-blocking, with its logs kept in your own database.', 'nahnu-surecart-theme' ),
			),
		);
	}

	/** About tab: who we are and the plugins we make. */
	private function panel_about(): void {
		?>
		<div class="nst-panel-head">
			<h2><?php esc_html_e( 'About Nahnu Plugins', 'nahnu-surecart-theme' ); ?></h2>
			<p><?php esc_html_e( 'We build WordPress plugins and sell them on our own sites with SureCart.', 'nahnu-surecart-theme' ); ?></p>
		</div>

		<section class="nst-section">
			<div class="nst-section-body nst-prose">
				<p><?php esc_html_e( 'This plugin started as the styling layer we needed for our own plugin sites. Every store we run on SureCart needs a cart, checkout and account area that match its brand, and we did not want to maintain custom CSS on each one. So we put the settings in one place, with a live preview, and now we are sharing it with anyone else selling with SureCart.', 'nahnu-surecart-theme' ); ?></p>
				<p><?php esc_html_e( 'It is an unofficial proof of concept, not affiliated with or endorsed by SureCart. Feedback and ideas are welcome.', 'nahnu-surecart-theme' ); ?></p>
			</div>
		</section>

		<h3 class="nst-subhead"><?php esc_html_e( 'Our plugins', 'nahnu-surecart-theme' ); ?></h3>

		<div class="nst-plugins">
			<?php foreach ( $this->about_plugins() as $plugin ) : ?>
				<article class="nst-plugin">
					<header class="nst-plugin-head">
						<h4><?php echo esc_html( $plugin['name'] ); ?></h4>
						<span class="nst-chip"><?php echo esc_html( $plugin['tag'] ); ?></span>
					</header>
					<p><?php echo esc_html( $plugin['text'] ); ?></p>
					<?php if ( ! empty( $plugin['steps'] ) ) : ?>
						<ol class="nst-steps">
							<?php foreach ( $plugin['steps'] as $step ) : ?>
								<li><?php echo esc_html( $step ); ?></li>
							<?php endforeach; ?>
						</ol>
					<?php endif; ?>
					<?php if ( ! empty( $plugin['note'] ) ) : ?>
						<p class="nst-plugin-note"><?php echo esc_html( $plugin['note'] ); ?></p>
					<?php endif; ?>
					<a class="nst-av-btn" href="<?php echo esc_url( $plugin['url'] ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Visit site', 'nahnu-surecart-theme' ); ?>
						<svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg>
					</a>
				</article>
			<?php endforeach; ?>
		</div>

		<p class="nst-fineprint"><?php esc_html_e( 'These are plain links. This plugin does not connect to any of these sites or send them any data.', 'nahnu-surecart-theme' ); ?></p>

		<h3 class="nst-subhead"><?php esc_html_e( 'Disclaimer', 'nahnu-surecart-theme' ); ?></h3>
		<div class="nst-prose nst-disclaimer">
			<p><strong><?php esc_html_e( 'This is NOT an official SureCart plugin.', 'nahnu-surecart-theme' ); ?></strong> <?php esc_html_e( 'Nahnu Custom Theme for SureCart is an independent, unofficial plugin.', 'nahnu-surecart-theme' ); ?> <?php esc_html_e( 'It is not made, reviewed, endorsed, sponsored or supported by SureCart or its owners, and it is not affiliated with them in any way.', 'nahnu-surecart-theme' ); ?></p>
			<p><?php esc_html_e( 'The name "SureCart" is used only to describe which plugin this one works with. All SureCart names, logos and trademarks belong to their respective owners.', 'nahnu-surecart-theme' ); ?></p>
			<p><?php esc_html_e( 'Please do not contact SureCart for help with this plugin. If something looks wrong in your cart, checkout or account area, turn this plugin off to check, and send questions or bug reports to us instead.', 'nahnu-surecart-theme' ); ?></p>
		</div>
		<?php
	}

	/** Mini Cart tab. */
	private function panel_cart(): void {
		$this->panel_open( 'cart', __( 'Mini Cart', 'nahnu-surecart-theme' ), __( 'The slide-out cart drawer and the floating cart bubble.', 'nahnu-surecart-theme' ) );

		$this->section_open( __( 'Drawer', 'nahnu-surecart-theme' ) );
		$this->row(
			__( 'Width', 'nahnu-surecart-theme' ),
			$this->select(
				'cart_width',
				array(
					'360px' => __( 'Narrow · 360px', 'nahnu-surecart-theme' ),
					'420px' => __( 'Default · 420px', 'nahnu-surecart-theme' ),
					'480px' => __( 'Wide · 480px', 'nahnu-surecart-theme' ),
					'540px' => __( 'Extra wide · 540px', 'nahnu-surecart-theme' ),
				)
			),
			'',
			'cart_width'
		);
		$this->row( __( 'Divider colour', 'nahnu-surecart-theme' ), $this->color( 'cart_border_color' ), __( 'Lines between items and above the subtotal.', 'nahnu-surecart-theme' ), 'cart_border_color' );
		$this->row( __( 'Backdrop opacity', 'nahnu-surecart-theme' ), $this->range( 'cart_backdrop_opacity', '0', '1', '0.05' ), __( 'How much the page dims behind the open cart.', 'nahnu-surecart-theme' ), 'cart_backdrop_opacity' );
		$this->row( __( 'Checkout button radius', 'nahnu-surecart-theme' ), $this->text( 'cart_btn_radius', '9px' ), '', 'cart_btn_radius' );
		$this->row( __( 'Item image radius', 'nahnu-surecart-theme' ), $this->text( 'cart_img_radius', '8px' ), __( 'Blank matches the input field radius.', 'nahnu-surecart-theme' ), 'cart_img_radius' );
		$this->section_close();

		$this->section_open( __( 'Floating bubble', 'nahnu-surecart-theme' ), __( 'The fixed cart button shown while the cart has items. On right-to-left sites SureCart moves it to the left corner by itself.', 'nahnu-surecart-theme' ) );
		$this->row( __( 'Show bubble', 'nahnu-surecart-theme' ), $this->toggle( 'bubble_enabled' ), '', 'bubble_enabled' );
		$this->row( __( 'Size', 'nahnu-surecart-theme' ), '<span class="nst-pair">' . $this->text( 'bubble_width', '56px' ) . '<span class="nst-pair-x">×</span>' . $this->text( 'bubble_height', '56px' ) . '</span>', __( 'Width × height.', 'nahnu-surecart-theme' ), 'bubble_width' );
		$this->row( __( 'Corner radius', 'nahnu-surecart-theme' ), $this->text( 'bubble_radius', '999px' ), __( '999px for a circle, 0 for square.', 'nahnu-surecart-theme' ), 'bubble_radius' );
		$this->row( __( 'Count badge', 'nahnu-surecart-theme' ), '<span class="nst-pair">' . $this->optional_color( 'bubble_badge_bg' ) . $this->optional_color( 'bubble_badge_text' ) . '</span>', __( 'Background and number colour. Empty uses the accent.', 'nahnu-surecart-theme' ), 'bubble_badge_bg' );
		$this->row( __( 'Offset from edge', 'nahnu-surecart-theme' ), '<span class="nst-pair">' . $this->text( 'bubble_bottom', '28px' ) . '<span class="nst-pair-x">·</span>' . $this->text( 'bubble_right', '28px' ) . '</span>', __( 'Bottom · side (the right, or the left on right-to-left sites).', 'nahnu-surecart-theme' ), 'bubble_bottom' );
		$this->section_close();

		$this->section_open( __( 'Features', 'nahnu-surecart-theme' ) );
		$this->row( __( 'Quantity controls', 'nahnu-surecart-theme' ), $this->toggle( 'show_qty_controls' ), __( '+ / − stepper on each line item.', 'nahnu-surecart-theme' ), 'show_qty_controls' );
		$this->row( __( 'Save for later', 'nahnu-surecart-theme' ), $this->toggle( 'show_save_later' ), __( 'The link on each line item (SureCart 4.12 and newer).', 'nahnu-surecart-theme' ), 'show_save_later' );
		$this->row( __( 'Coupon field', 'nahnu-surecart-theme' ), $this->toggle( 'show_coupon' ), __( 'Promo-code entry inside the cart.', 'nahnu-surecart-theme' ), 'show_coupon' );
		$this->section_close();

		$this->panel_close();
	}

	/** Checkout tab. */
	private function panel_checkout(): void {
		$this->panel_open( 'checkout', __( 'Checkout', 'nahnu-surecart-theme' ), __( 'Form fields and plan selectors on the checkout page. These are applied through SureCart\'s own design tokens.', 'nahnu-surecart-theme' ) );

		$this->section_open( __( 'Input fields', 'nahnu-surecart-theme' ) );
		$this->row( __( 'Border', 'nahnu-surecart-theme' ), $this->color( 'input_border_color' ), '', 'input_border_color' );
		$this->row( __( 'Border on hover', 'nahnu-surecart-theme' ), $this->color( 'input_border_hover' ), __( 'Focus uses the accent colour.', 'nahnu-surecart-theme' ), 'input_border_hover' );
		$this->row( __( 'Background', 'nahnu-surecart-theme' ), $this->color( 'input_bg' ), '', 'input_bg' );
		$this->row( __( 'Text', 'nahnu-surecart-theme' ), $this->color( 'input_color' ), '', 'input_color' );
		$this->row( __( 'Placeholder', 'nahnu-surecart-theme' ), $this->color( 'input_placeholder' ), '', 'input_placeholder' );
		$this->row( __( 'Corner radius', 'nahnu-surecart-theme' ), $this->text( 'input_radius', '8px' ), '', 'input_radius' );
		$this->row(
			__( 'Shadow', 'nahnu-surecart-theme' ),
			$this->select(
				'input_shadow',
				array(
					'none'                            => __( 'None · flat', 'nahnu-surecart-theme' ),
					'rgba(0,0,0,.05) 0px 1px 2px 0px' => __( 'Subtle · SureCart default', 'nahnu-surecart-theme' ),
				)
			),
			'',
			'input_shadow'
		);
		$this->section_close();

		$this->section_open( __( 'Buttons', 'nahnu-surecart-theme' ), __( 'The main Pay button on the checkout and the Checkout button in the mini cart.', 'nahnu-surecart-theme' ) );
		$this->row( __( 'Corner radius', 'nahnu-surecart-theme' ), $this->text( 'btn_radius', '8px' ), __( 'Pay button. Empty matches the input fields. The cart button has its own radius on the Mini Cart tab.', 'nahnu-surecart-theme' ), 'btn_radius' );
		$this->row( __( 'Hover colour', 'nahnu-surecart-theme' ), $this->optional_color( 'btn_hover' ), __( 'Empty keeps SureCart\'s own hover effect.', 'nahnu-surecart-theme' ), 'btn_hover' );
		$this->row(
			__( 'Text weight', 'nahnu-surecart-theme' ),
			$this->select(
				'btn_weight',
				array(
					''    => __( 'SureCart default', 'nahnu-surecart-theme' ),
					'500' => __( 'Medium', 'nahnu-surecart-theme' ),
					'600' => __( 'Semibold', 'nahnu-surecart-theme' ),
					'700' => __( 'Bold', 'nahnu-surecart-theme' ),
					'800' => __( 'Extra bold', 'nahnu-surecart-theme' ),
				)
			),
			'',
			'btn_weight'
		);
		$this->row(
			__( 'Text case', 'nahnu-surecart-theme' ),
			$this->select(
				'btn_transform',
				array(
					'none'       => __( 'As written', 'nahnu-surecart-theme' ),
					'uppercase'  => __( 'UPPERCASE', 'nahnu-surecart-theme' ),
					'capitalize' => __( 'Capitalise Each Word', 'nahnu-surecart-theme' ),
				)
			),
			'',
			'btn_transform'
		);
		$this->section_close();

		$this->section_open( __( 'Order summary & layout', 'nahnu-surecart-theme' ), __( 'Summary styling applies to the sticky Order Summary column of two-column checkouts. Empty keeps SureCart\'s own look.', 'nahnu-surecart-theme' ) );
		$this->row( __( 'Summary background', 'nahnu-surecart-theme' ), $this->optional_color( 'summary_bg' ), '', 'summary_bg' );
		$this->row( __( 'Summary corner radius', 'nahnu-surecart-theme' ), $this->text( 'summary_radius', '12px' ), '', 'summary_radius' );
		$this->row(
			__( 'Form width', 'nahnu-surecart-theme' ),
			$this->select(
				'form_width',
				array(
					''      => __( 'SureCart default · 500px', 'nahnu-surecart-theme' ),
					'480px' => '480px',
					'600px' => '600px',
					'720px' => '720px',
					'960px' => '960px',
				)
			),
			__( 'Width of the centred checkout form.', 'nahnu-surecart-theme' ),
			'form_width'
		);
		$this->row( __( 'Column gap', 'nahnu-surecart-theme' ), $this->text( 'column_gap', '4.5em' ), __( 'Space between the summary and the form columns.', 'nahnu-surecart-theme' ), 'column_gap' );
		$this->section_close();

		$this->section_open( __( 'Labels & layout', 'nahnu-surecart-theme' ) );
		$this->row( __( 'Label colour', 'nahnu-surecart-theme' ), $this->color( 'input_label_color' ), '', 'input_label_color' );
		$this->row(
			__( 'Label weight', 'nahnu-surecart-theme' ),
			$this->select(
				'input_label_weight',
				array(
					'400' => __( 'Normal', 'nahnu-surecart-theme' ),
					'500' => __( 'Medium', 'nahnu-surecart-theme' ),
					'600' => __( 'Semibold', 'nahnu-surecart-theme' ),
					'700' => __( 'Bold', 'nahnu-surecart-theme' ),
				)
			),
			'',
			'input_label_weight'
		);
		$this->row( __( 'Row spacing', 'nahnu-surecart-theme' ), $this->text( 'form_row_spacing', '1.125rem' ), __( 'Gap between form rows.', 'nahnu-surecart-theme' ), 'form_row_spacing' );
		$this->row( __( 'Plan card radius', 'nahnu-surecart-theme' ), $this->text( 'choice_radius', '8px' ), __( 'Price / plan selector cards.', 'nahnu-surecart-theme' ), 'choice_radius' );
		$this->section_close();

		$this->panel_close();
	}

	/**
	 * Rows to show in the side-menu editor: the saved list, then any SureCart item it does not mention yet.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	private function menu_editor_rows(): array {
		$defaults = Nahnu_SCT_Settings::menu_builtin_items();
		$extras   = Nahnu_SCT_Settings::menu_extra_items();
		$rows     = array();
		$seen     = array();
		foreach ( (array) $this->s['dash_menu'] as $row ) {
			$rows[]              = $row;
			$seen[ $row['key'] ] = true;
		}
		foreach ( $defaults as $key => $label ) {
			if ( ! isset( $seen[ $key ] ) ) {
				$rows[] = array(
					'key'   => $key,
					'label' => '',
					'show'  => ! isset( $extras[ $key ] ), // Extra pages start switched off.
				);
			}
		}
		return $rows;
	}

	/**
	 * One row of the side-menu editor.
	 *
	 * @param string $index Row index, or a placeholder for the template.
	 * @param array  $row   Row values.
	 */
	private function menu_editor_row( string $index, array $row ): void {
		$defaults  = Nahnu_SCT_Settings::menu_builtin_items();
		$extras    = Nahnu_SCT_Settings::menu_extra_items();
		$key       = (string) $row['key'];
		$is_custom = 0 === strpos( $key, 'custom_' );
		$name      = 'dash_menu[' . $index . ']';
		$show      = ! empty( $row['show'] );
		?>
		<div class="nst-menu-row<?php echo $is_custom ? ' is-custom' : ''; ?>" data-key="<?php echo esc_attr( $key ); ?>"<?php echo isset( $extras[ $key ] ) ? ' data-extra="' . esc_attr( $extras[ $key ][0] ) . '"' : ''; ?>>
			<input type="hidden" name="<?php echo esc_attr( $name ); ?>[key]" value="<?php echo esc_attr( $key ); ?>">
			<span class="nst-menu-move">
				<button type="button" class="nst-menu-up" aria-label="<?php esc_attr_e( 'Move up', 'nahnu-surecart-theme' ); ?>">&#8593;</button>
				<button type="button" class="nst-menu-down" aria-label="<?php esc_attr_e( 'Move down', 'nahnu-surecart-theme' ); ?>">&#8595;</button>
			</span>
			<span class="nst-menu-fields">
				<input type="text" class="nst-input nst-menu-label" name="<?php echo esc_attr( $name ); ?>[label]" maxlength="40"
					value="<?php echo esc_attr( $row['label'] ); ?>"
					placeholder="<?php echo esc_attr( $is_custom ? __( 'Link text', 'nahnu-surecart-theme' ) : $defaults[ $key ] ); ?>"
					aria-label="<?php esc_attr_e( 'Menu label', 'nahnu-surecart-theme' ); ?>">
				<?php if ( $is_custom ) : ?>
					<input type="text" class="nst-input nst-menu-url" name="<?php echo esc_attr( $name ); ?>[url]" maxlength="300"
						value="<?php echo esc_attr( $row['url'] ?? '' ); ?>" placeholder="https://"
						aria-label="<?php esc_attr_e( 'Link address', 'nahnu-surecart-theme' ); ?>">
					<select class="nst-select nst-menu-icon" name="<?php echo esc_attr( $name ); ?>[icon]" aria-label="<?php esc_attr_e( 'Icon', 'nahnu-surecart-theme' ); ?>">
						<?php foreach ( Nahnu_SCT_Settings::menu_icons() as $icon ) : ?>
							<option value="<?php echo esc_attr( $icon ); ?>"<?php selected( $row['icon'] ?? 'link', $icon ); ?>><?php echo esc_html( $icon ); ?></option>
						<?php endforeach; ?>
					</select>
				<?php endif; ?>
			</span>
			<?php if ( 'dashboard' === $key ) : ?>
				<input type="hidden" name="<?php echo esc_attr( $name ); ?>[show]" value="1">
				<span class="nst-menu-fixed"><?php esc_html_e( 'Always shown', 'nahnu-surecart-theme' ); ?></span>
			<?php else : ?>
				<label class="nst-menu-show">
					<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[show]" value="1"<?php checked( $show ); ?>>
					<?php esc_html_e( 'Show', 'nahnu-surecart-theme' ); ?>
				</label>
			<?php endif; ?>
			<?php if ( $is_custom ) : ?>
				<button type="button" class="nst-menu-del"><?php esc_html_e( 'Remove', 'nahnu-surecart-theme' ); ?></button>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Account tab: rename, hide, reorder and add dashboard side-menu links.
	 */
	private function menu_editor(): void {
		$this->section_open(
			__( 'Side menu', 'nahnu-surecart-theme' ),
			__( 'Rename, hide and reorder the customer dashboard menu, or add your own links. Licenses, Payment history, Account details and Billing details are other SureCart pages: tick Show to add them. Leave a label blank to keep SureCart\'s text. Needs SureCart 4.10 or newer.', 'nahnu-surecart-theme' )
		);
		?>
		<div class="nst-menu" id="nst-menu">
			<?php
			foreach ( $this->menu_editor_rows() as $i => $row ) {
				$this->menu_editor_row( (string) $i, $row );
			}
			?>
		</div>
		<template id="nst-menu-tpl">
			<?php
			$this->menu_editor_row(
				'__I__',
				array(
					'key'   => 'custom___K__',
					'label' => '',
					'show'  => true,
					'url'   => '',
					'icon'  => 'link',
				)
			);
			?>
		</template>
		<div class="nst-menu-foot">
			<button type="button" class="nst-av-btn" id="nst-menu-add"><?php esc_html_e( 'Add a link', 'nahnu-surecart-theme' ); ?></button>
			<span class="nst-menu-note"><?php esc_html_e( 'Items added by other plugins keep their place at the end. SureCart\'s own Account and Billing links in its separate account menu are not changed here.', 'nahnu-surecart-theme' ); ?></span>
		</div>
		<?php
		$this->section_close();
	}


	/**
	 * Integrations tab: make other plugins match the brand.
	 */
	private function panel_integrations(): void {
		$this->panel_open( 'integrations', __( 'Integrations', 'nahnu-surecart-theme' ), __( 'Make other plugins match your brand colour.', 'nahnu-surecart-theme' ) );

		$this->section_open(
			__( 'WP Smart Consent', 'nahnu-surecart-theme' ),
			__( 'The marketing opt-in checkbox it adds to your SureCart checkout.', 'nahnu-surecart-theme' )
		);
		if ( Nahnu_SCT_Integrations::wpsc_active() ) {
			$version = Nahnu_SCT_Integrations::wpsc_version();
			if ( Nahnu_SCT_Integrations::wpsc_has_api() ) {
				/* translators: %s: plugin version number */
				$status = sprintf( __( 'Active, version %s', 'nahnu-surecart-theme' ), $version );
				$hint   = '';
			} else {
				/* translators: %s: plugin version number */
				$status = sprintf( __( 'Active, version %s', 'nahnu-surecart-theme' ), $version );
				$hint   = __( 'Update to 1.5.5 or newer for the full integration. The checkout checkbox colour still works.', 'nahnu-surecart-theme' );
			}
			$chip = '<span class="nst-status nst-status--on">' . esc_html( $status ) . '</span>';
		} else {
			$hint = __( 'The switch is kept and takes effect once the plugin is active.', 'nahnu-surecart-theme' );
			$chip = '<span class="nst-status">' . esc_html__( 'Not active on this site', 'nahnu-surecart-theme' ) . '</span>';
		}
		$this->row( __( 'Status', 'nahnu-surecart-theme' ), $chip, $hint );
		$this->row(
			__( 'Use the brand colour for the checkmark', 'nahnu-surecart-theme' ),
			$this->toggle( 'wpsc_use_brand' ),
			__( 'Uses the accent colour from the Brand tab. Nothing is saved in WP Smart Consent: switch it off to go back to its own colour.', 'nahnu-surecart-theme' ),
			'wpsc_use_brand'
		);
		$this->section_close();

		$this->panel_close();
	}

	/** Account dashboard tab. */
	private function panel_account(): void {
		$this->panel_open( 'account', __( 'Account', 'nahnu-surecart-theme' ), __( 'The customer dashboard: sidebar, cards, rows and navigation.', 'nahnu-surecart-theme' ) );

		$this->section_open( __( 'Page & sidebar', 'nahnu-surecart-theme' ) );
		$this->row( __( 'Page background', 'nahnu-surecart-theme' ), $this->color( 'dashboard_bg' ), '', 'dashboard_bg' );
		$this->row( __( 'Sidebar background', 'nahnu-surecart-theme' ), $this->color( 'dashboard_sidebar_bg' ), '', 'dashboard_sidebar_bg' );
		$this->row(
			__( 'Sidebar width', 'nahnu-surecart-theme' ),
			$this->select(
				'dashboard_sidebar_w',
				array(
					'260px' => __( 'Narrow · 260px', 'nahnu-surecart-theme' ),
					'300px' => '300px',
					'325px' => __( 'SureCart default · 325px', 'nahnu-surecart-theme' ),
					'360px' => __( 'Wide · 360px', 'nahnu-surecart-theme' ),
				)
			),
			'',
			'dashboard_sidebar_w'
		);
		$this->row(
			__( 'Hide Back Home on phones', 'nahnu-surecart-theme' ),
			$this->toggle( 'mobile_hide_back' ),
			__( 'On phones the top of the account page shows just your logo on the left and the menu button on the right.', 'nahnu-surecart-theme' ),
			'mobile_hide_back'
		);
		$this->section_close();

		$this->section_open( __( 'Login screen', 'nahnu-surecart-theme' ) );
		$this->row(
			__( 'Email only', 'nahnu-surecart-theme' ),
			$this->toggle( 'login_email_only' ),
			__( 'The login field says "Email address" instead of "Username or Email Address", like a store. Only the wording changes.', 'nahnu-surecart-theme' ),
			'login_email_only'
		);
		$this->row(
			__( 'Sign-in near the top', 'nahnu-surecart-theme' ),
			$this->toggle( 'login_compact' ),
			__( 'SureCart centres the sign-in box in the whole window, which leaves a lot of space above it. This places it near the top instead.', 'nahnu-surecart-theme' ),
			'login_compact'
		);
		$this->row(
			__( 'Logo', 'nahnu-surecart-theme' ),
			$this->logo_picker(),
			__( 'Shown on the login page and at the top of the account sidebar, linked to your home page. Choose an image from the Media Library: PNG, JPG, WebP or SVG (SVG needs a plugin that allows SVG uploads). A transparent background works best.', 'nahnu-surecart-theme' )
		);
		$this->row(
			__( 'Logo width', 'nahnu-surecart-theme' ),
			$this->text( 'login_logo_width', '160px' ),
			__( 'From 40px to 400px. Empty uses 160px.', 'nahnu-surecart-theme' ),
			'login_logo_width'
		);
		$this->section_close();

		$this->menu_editor();

		$this->section_open( __( 'Cards & rows', 'nahnu-surecart-theme' ) );
		$this->row( __( 'Card border', 'nahnu-surecart-theme' ), $this->color( 'dashboard_card_border' ), '', 'dashboard_card_border' );
		$this->row( __( 'Card radius', 'nahnu-surecart-theme' ), $this->text( 'dashboard_card_radius', '10px' ), '', 'dashboard_card_radius' );
		$this->row(
			__( 'Card shadow', 'nahnu-surecart-theme' ),
			$this->select(
				'dashboard_card_shadow',
				array(
					'none'                        => __( 'None', 'nahnu-surecart-theme' ),
					'0 1px 2px rgba(0,0,0,0.06)'  => __( 'Subtle', 'nahnu-surecart-theme' ),
					'0 4px 16px rgba(0,0,0,0.08)' => __( 'Elevated', 'nahnu-surecart-theme' ),
				)
			),
			'',
			'dashboard_card_shadow'
		);
		$this->row( __( 'Row divider', 'nahnu-surecart-theme' ), $this->color( 'dashboard_row_border' ), '', 'dashboard_row_border' );
		$this->row( __( 'Row hover', 'nahnu-surecart-theme' ), $this->color( 'dashboard_row_hover' ), '', 'dashboard_row_hover' );
		$this->section_close();

		$this->section_open( __( 'Status badges', 'nahnu-surecart-theme' ), __( 'The small labels on orders and subscriptions. Empty keeps SureCart\'s own colours.', 'nahnu-surecart-theme' ) );
		$this->row( __( 'Paid or active · background', 'nahnu-surecart-theme' ), $this->optional_color( 'badge_paid_bg' ), '', 'badge_paid_bg' );
		$this->row( __( 'Paid or active · text', 'nahnu-surecart-theme' ), $this->optional_color( 'badge_paid_text' ), '', 'badge_paid_text' );
		$this->row( __( 'Pending · background', 'nahnu-surecart-theme' ), $this->optional_color( 'badge_pending_bg' ), __( 'Processing orders and past-due subscriptions. Also recolours other warning messages on the account pages.', 'nahnu-surecart-theme' ), 'badge_pending_bg' );
		$this->row( __( 'Pending · text', 'nahnu-surecart-theme' ), $this->optional_color( 'badge_pending_text' ), '', 'badge_pending_text' );
		$this->row( __( 'Refunded or failed · background', 'nahnu-surecart-theme' ), $this->optional_color( 'badge_refunded_bg' ), __( 'Refunded, failed and canceled labels share one style in SureCart. Also recolours error messages on the account pages.', 'nahnu-surecart-theme' ), 'badge_refunded_bg' );
		$this->row( __( 'Refunded or failed · text', 'nahnu-surecart-theme' ), $this->optional_color( 'badge_refunded_text' ), '', 'badge_refunded_text' );
		$this->section_close();

		$this->section_open( __( 'Navigation', 'nahnu-surecart-theme' ) );
		$this->row( __( 'Active item background', 'nahnu-surecart-theme' ), $this->color( 'tab_active_bg' ), '', 'tab_active_bg' );
		$this->row( __( 'Active item text', 'nahnu-surecart-theme' ), $this->color( 'tab_active_color' ), '', 'tab_active_color' );
		$this->section_close();

		$this->panel_close();
	}
}
