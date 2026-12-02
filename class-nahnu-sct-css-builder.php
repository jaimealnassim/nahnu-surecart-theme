<?php
/**
 * CSS Builder — compiles plugin settings into SureCart overrides.
 *
 * Verified against SureCart 4.10.0 source (and confirmed unchanged from 4.2.2
 * for every selector and token used here). Three systems, three strategies:
 *
 *  1. MINI CART  — WordPress blocks (packages/blocks-next). Plain DOM.
 *     Strategy: set SureCart's own CSS custom properties, scoped to the cart
 *     wrapper so the checkout is unaffected. On a stock cart template this
 *     themes everything with zero !important. A second block of !important
 *     rules follows for carts customised in the Site Editor, where the block
 *     editor writes hard-coded inline colours onto the elements.
 *
 *  2. CHECKOUT   — Stencil web components (dist/components). Shadow DOM.
 *     Strategy: tokens on :root. Custom properties inherit through shadow
 *     roots; ordinary selectors cannot reach inside.
 *
 *  3. DASHBOARD  — PHP page template + Stencil components. Plain DOM shell.
 *     Strategy: scoped body selectors for the shell, tokens for the components.
 *
 * Every token below is read by a SureCart stylesheet; the reading file is
 * cited next to it.
 *
 * @package NahnuSureCartTheme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Turns sanitized settings into the CSS printed on the front end.
 *
 * Every selector and token is verified against the SureCart 4.10.0 source;
 * see ROADMAP.md › Conventions.
 */
class Nahnu_SCT_CSS_Builder {

	/**
	 * Sanitized settings.
	 *
	 * @var array
	 */
	private array $s;

	/**
	 * Constructor.
	 *
	 * @param array $settings Sanitized settings.
	 */
	public function __construct( array $settings ) {
		$this->s = $settings;
	}

	/**
	 * Concatenate every section into one stylesheet.
	 *
	 * @return string CSS.
	 */
	public function build(): string {
		$css  = '/* Nahnu Custom Theme for SureCart v' . NAHNU_SCT_VERSION . " — generated, do not edit */\n\n";
		$css .= $this->cart_tokens();
		$css .= $this->cart_overrides();
		$css .= $this->cart_quantity();
		$css .= $this->cart_checkout_button();
		$css .= $this->cart_bubble();
		$css .= $this->cart_conditionals();
		$css .= $this->checkout_page();
		$css .= $this->dashboard();
		$css .= $this->pay_button();
		$css .= $this->badges();
		$css .= $this->avatar();
		$css .= $this->integrations();
		$css .= $this->login_logo();
		$css .= $this->dashboard_layout();
		return $css;
	}

	// ── 1a. Mini cart — tokens (clean path) ──────────────────────────────────

	/**
	 * Mini cart: design tokens scoped to .sc-cart-wrapper (clean path).
	 */
	private function cart_tokens(): string {
		$s    = $this->s;
		$acc  = $s['accent_color'];
		$main = '' !== $s['color_text'] ? $s['color_text'] : '#1a1a1a'; // Title, amounts, subtotal, "Review My Order".
		$help = '' !== $s['color_muted'] ? $s['color_muted'] : '#8a8a8a'; // price name, variant, note, interval, scratch, remove, close, taxes line.
		$surf = '' !== $s['color_surface'] ? $s['color_surface'] : '#ffffff';

		// .sc-cart-wrapper is the outermost element rendered by
		// blocks-next/build/blocks/cart/view.php and wraps BOTH the drawer and
		// its backdrop, so tokens set here reach every cart element and nothing
		// else on the page.
		return "/* ── MINI CART: TOKENS
   Scoped to .sc-cart-wrapper (cart/view.php) so the checkout page keeps its
   own values. On the stock cart template every colour below flows through
   SureCart's own block CSS with no !important needed. ── */
.sc-cart-wrapper {
  /* Read by blocks/cart/style-index.css (drawer root), cart-line-item-title,
     cart-line-item-amount, cart-subtotal-amount. */
  --sc-cart-main-label-text-color: {$main};

  /* Read by cart-close-button, cart-line-item-price-name, -variant, -note,
     -interval, -scratch-amount, -remove, -fees, cart-subtotal-scratch-amount,
     and the \"Taxes & shipping\" paragraph in templates/parts/cart.html. */
  --sc-input-help-text-color:      {$help};

  /* Read by styles/drawer.css (.sc-drawer background) and
     blocks/cart-count/style-index.css. */
  --sc-panel-background-color:     {$surf};

  /* Read by styles/drawer.css and blocks/cart/style-index.css. */
  --sc-drawer-border:              1px solid {$s['cart_border_color']};
  --sc-drawer-backdrop-opacity:    {$s['cart_backdrop_opacity']};
  --sc-drawer-transition-speed:    {$s['cart_transition_speed']};

  /* Quantity stepper input text — read via cart-line-item-quantity
     { color: var(--sc-input-color) } with the control set to inherit. */
  --sc-input-color:                {$main};
}

/* Drawer width is rendered inline (cart/controller.php: block.json gives
   \"width\" a default of 525px, so the inline style is always present).
   This is the one place in the cart where !important is unavoidable. */
.sc-drawer.sc-cart-drawer {
  width: {$s['cart_width']} !important;
}

";
	}

	// ── 1b. Mini cart — inline-style overrides (customised templates) ────────

	/**
	 * Mini cart: !important fallbacks for templates customised in the Site Editor.
	 */
	private function cart_overrides(): string {
		$s    = $this->s;
		$acc  = $s['accent_color'];
		$r    = '' !== $s['cart_img_radius'] ? $s['cart_img_radius'] : $s['input_radius'];
		$main = '' !== $s['color_text'] ? $s['color_text'] : '#1a1a1a';
		$help = '' !== $s['color_muted'] ? $s['color_muted'] : '#8a8a8a';
		$mute = '' !== $s['color_muted'] ? $s['color_muted'] : '#c0c0c0';
		$hov  = $this->row_hover();

		// When a store owner edits the cart in the Site Editor, the block editor
		// serialises colours/typography as inline style="" on each element
		// (has-text-color + wp-elements-* classes). Inline styles beat any
		// stylesheet rule, so these need !important. They are harmless on a
		// stock template where the tokens above already did the job.
		return "/* ── MINI CART: INLINE-STYLE OVERRIDES
   Only needed when the cart was customised in the Site Editor, which writes
   inline colours. Same values as the tokens above. ── */

.sc-cart-wrapper .wp-block-surecart-cart-close-button {
  color: {$acc} !important;
  opacity: 0.7;
  transition: opacity 150ms;
}
.sc-cart-wrapper .wp-block-surecart-cart-close-button:hover {
  opacity: 1;
}

/* Count pill in the header. Stock template writes border-radius:4px and
   padding inline (templates/parts/cart.html). */
.sc-cart-wrapper .wp-block-surecart-cart-count {
  background: {$acc} !important;
  color: {$this->foreground( $acc )} !important;
  border: none !important;
  border-radius: 999px !important;
  padding: 3px 10px !important;
  font-size: 12px !important;
  font-weight: 700 !important;
  line-height: 1.4 !important;
}

.sc-cart-wrapper .sc-product-line-item {
  border-bottom: 1px solid {$s['cart_border_color']};
  transition: background 120ms;
}
.sc-cart-wrapper .sc-product-line-item:last-child {
  border-bottom: none;
}
.sc-cart-wrapper .sc-product-line-item:hover {
  background: {$hov};
}

/* Stock template writes border-width/radius inline. */
.sc-cart-wrapper .wp-block-surecart-cart-line-item-image {
  border-radius: {$r} !important;
  border-color: {$s['input_border_color']} !important;
}

.sc-cart-wrapper .wp-block-surecart-cart-line-item-title {
  color: {$main} !important;
  font-weight: 500 !important;
  text-decoration: none !important;
}
.sc-cart-wrapper .wp-block-surecart-cart-line-item-title:hover {
  color: {$acc} !important;
}

.sc-cart-wrapper .wp-block-surecart-cart-line-item-price-name,
.sc-cart-wrapper .wp-block-surecart-cart-line-item-variant,
.sc-cart-wrapper .wp-block-surecart-cart-line-item-note,
.sc-cart-wrapper .wp-block-surecart-cart-line-item-fees {
  color: {$help} !important;
  font-size: 13px !important;
}

.sc-cart-wrapper .wp-block-surecart-cart-line-item-amount {
  color: {$main} !important;
  font-weight: 600 !important;
}

.sc-cart-wrapper .wp-block-surecart-cart-line-item-scratch-amount,
.sc-cart-wrapper .wp-block-surecart-cart-subtotal-scratch-amount {
  color: {$mute} !important;
  text-decoration: line-through;
}

.sc-cart-wrapper .wp-block-surecart-cart-line-item-interval {
  color: {$help} !important;
  font-size: 12px !important;
}

.sc-cart-wrapper .wp-block-surecart-cart-line-item-remove {
  color: {$mute} !important;
  font-size: 13px !important;
  transition: color 150ms;
}
.sc-cart-wrapper .wp-block-surecart-cart-line-item-remove:hover {
  color: #e05252 !important;
}

/* Subtotal block. Stock template writes border-top inline on the wrapping
   group and font-size/weight inline on the amount. */
.sc-cart-wrapper .wp-block-surecart-slide-out-cart-items-subtotal {
  border-top: 1px solid {$s['cart_border_color']} !important;
}
.sc-cart-wrapper .wp-block-surecart-slide-out-cart-items-subtotal .wp-block-paragraph:first-child {
  color: {$main} !important;
  font-size: 0.9375rem !important;
  font-weight: 600 !important;
}
.sc-cart-wrapper .wp-block-surecart-slide-out-cart-items-subtotal .wp-block-paragraph + .wp-block-paragraph {
  color: {$help} !important;
  font-size: 12px !important;
}
.sc-cart-wrapper .wp-block-surecart-cart-subtotal-amount {
  color: {$main} !important;
  font-size: 1.125rem !important;
  font-weight: 700 !important;
}
.sc-cart-wrapper .wp-block-surecart-cart-subtotal-scratch-amount {
  font-size: 1rem !important;
}

";
	}

	// ── 1c. Mini cart — quantity stepper ─────────────────────────────────────

	/**
	 * Mini cart: quantity stepper.
	 *
	 * SureCart's own stepper styles use two- and three-class selectors, so
	 * every selector here is prefixed with the cart wrapper class to be one
	 * class more specific than SureCart's, without !important.
	 */
	private function cart_quantity(): string {
		$s    = $this->s;
		$r    = $s['input_radius'];
		$qhov = '' !== $s['color_text'] ? $this->row_hover() : '#f4f4f4';
		$qcol = '' !== $s['color_text'] ? $s['color_text'] : '#1a1a1a';
		$qdim = '' !== $s['color_muted'] ? $s['color_muted'] : '#6b6b6b';

		return "/* ── MINI CART: QUANTITY STEPPER
   Selectors match SureCart's specificity +1 (quantity-selector.css,
   input-group.css, cart-line-item-quantity/style-index.css). ── */

/* SureCart strips the border on the cart stepper; put it back. */
.sc-cart-wrapper .wp-block-surecart-cart-line-item-quantity.sc-input-group {
  border: 1px solid {$s['input_border_color']};
  border-radius: {$r};
  box-shadow: none;
}
.sc-cart-wrapper .wp-block-surecart-cart-line-item-quantity.sc-input-group:focus-within {
  border-color: {$s['accent_color']};
}

/* +/- buttons. input-group.css gives .sc-input-group-text opacity:.5. */
.sc-cart-wrapper .sc-input-group.sc-quantity-selector .sc-quantity-selector__decrease,
.sc-cart-wrapper .sc-input-group.sc-quantity-selector .sc-quantity-selector__increase {
  color: {$qdim};
  opacity: 1;
  transition: background 120ms, color 120ms;
}
.sc-cart-wrapper .sc-input-group.sc-quantity-selector .sc-quantity-selector__decrease:hover,
.sc-cart-wrapper .sc-input-group.sc-quantity-selector .sc-quantity-selector__increase:hover {
  background: {$qhov};
  color: {$qcol};
}
.sc-cart-wrapper .sc-input-group.sc-quantity-selector .sc-quantity-selector__decrease.button--disabled,
.sc-cart-wrapper .sc-input-group.sc-quantity-selector .sc-quantity-selector__increase.button--disabled {
  opacity: 0.35;
  background: transparent;
}

.sc-cart-wrapper .sc-input-group.sc-quantity-selector input[type=number].sc-quantity-selector__control {
  font-weight: 600;
}

";
	}

	// ── 1d. Mini cart — checkout button ──────────────────────────────────────

	/**
	 * Mini cart: checkout button.
	 */
	private function cart_checkout_button(): string {
		$s   = $this->s;
		$acc = $s['accent_color'];
		$fg  = $this->foreground( $acc );

		$weight    = '' !== $s['btn_weight'] ? $s['btn_weight'] : '600';
		$hover_bg  = '' !== $s['btn_hover'] ? $s['btn_hover'] : $acc;
		$hover_fg  = '' !== $s['btn_hover'] ? $this->foreground( $s['btn_hover'] ) : $fg;
		$hover_opa = '' !== $s['btn_hover'] ? '1' : '0.88';
		$transform = 'none' !== $s['btn_transform'] ? "\n  text-transform: {$s['btn_transform']};" : '';

		// blocks/cart-items-submit/style-index.css sets background from
		// --sc-color-primary-500 (which we set on :root) but hard-codes
		// color:#fff and the stock template writes border-radius:4px inline.
		return "/* ── MINI CART: CHECKOUT BUTTON
   Stock template writes border-radius inline; SureCart hard-codes color:#fff. ── */
.sc-cart-items-submit__wrapper .wp-block-button__link,
.sc-cart-items-submit__wrapper .wp-block-button__link:visited {
  background: {$acc} !important;
  border-radius: {$s['cart_btn_radius']} !important;
  color: {$fg} !important;
  font-weight: {$weight};
  letter-spacing: 0.02em;{$transform}
  transition: opacity 150ms, background 150ms;
}
.sc-cart-items-submit__wrapper .wp-block-button__link:hover {
  opacity: {$hover_opa};
  background: {$hover_bg} !important;
  color: {$hover_fg} !important;
}

";
	}

	// ── 1e. Floating bubble ──────────────────────────────────────────────────

	/**
	 * Floating cart bubble tokens.
	 */
	private function cart_bubble(): string {
		$s   = $this->s;
		$acc = $s['accent_color'];
		$fg  = $this->foreground( $acc );
		$cbg = '' !== $s['bubble_badge_bg'] ? $s['bubble_badge_bg'] : $fg;
		$cfg = '' !== $s['bubble_badge_text'] ? $s['bubble_badge_text'] : ( '' !== $s['bubble_badge_bg'] ? $this->foreground( $s['bubble_badge_bg'] ) : $acc );
		$cbd = '' !== $s['bubble_badge_bg'] ? $acc : $fg;

		// blocks/cart-icon/view.php renders with get_block_wrapper_attributes()
		// and NO inline styles. blocks/cart-icon/style-index.css reads every
		// visual property from a --sc-cart-icon-* / --sc-cart-counter-* token,
		// so setting the tokens on the element is all that is needed.
		return "/* ── FLOATING CART BUBBLE
   No inline styles on this block; cart-icon/style-index.css reads tokens. ── */
.wp-block-surecart-cart-icon {
  --sc-cart-icon-background:       {$acc};
  --sc-cart-icon-color:            {$fg};
  --sc-cart-icon-width:            {$s['bubble_width']};
  --sc-cart-icon-height:           {$s['bubble_height']};
  --sc-cart-icon-border-radius:    {$s['bubble_radius']};
  --sc-cart-icon-bottom:           {$s['bubble_bottom']};
  --sc-cart-icon-right:            {$s['bubble_right']};
  --sc-cart-icon-box-shadow:       none;

  --sc-cart-counter-background:    {$cbg};
  --sc-cart-counter-color:         {$cfg};
  --sc-cart-counter-border-radius: 999px;

  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.18), 0 1px 4px rgba(0, 0, 0, 0.12);
  transition: transform 180ms ease, box-shadow 180ms ease, opacity 150ms ease;
}
/* style-index.css hard-codes the SVG to --sc-color-white; follow the accent. */
.wp-block-surecart-cart-icon .wp-block-surecart-cart-icon__icon svg {
  color: {$fg};
}
.wp-block-surecart-cart-icon:hover {
  transform: scale(1.06);
  box-shadow: 0 8px 28px rgba(0, 0, 0, 0.22);
}
.wp-block-surecart-cart-icon .wp-block-surecart-cart-icon__count {
  font-weight: 800;
  font-size: 10px;
  line-height: 18px;
  padding: 0 6px;
  border: 2px solid {$cbd};
}

";
	}

	// ── 1f. Conditionals ─────────────────────────────────────────────────────

	/**
	 * Mini cart: hide quantity controls / coupon field when switched off.
	 */
	private function cart_conditionals(): string {
		$s   = $this->s;
		$css = '';

		if ( empty( $s['bubble_enabled'] ) ) {
			$css .= '/* Hide floating bubble */
.wp-block-surecart-cart-icon {
  display: none !important;
}

';
		}

		if ( empty( $s['show_qty_controls'] ) ) {
			// The stepper element carries both classes:
			// .sc-input-group.sc-quantity-selector.wp-block-surecart-cart-line-item-quantity
			// Visibility is toggled by WP Interactivity via the [hidden] attribute,
			// never an inline display, so !important here wins cleanly.
			$css .= '/* Hide quantity stepper (cart-line-item-quantity/static.php) */
.sc-cart-wrapper .wp-block-surecart-cart-line-item-quantity,
.sc-cart-wrapper .sc-input-group.sc-quantity-selector {
  display: none !important;
}

';
		}

		if ( empty( $s['show_save_later'] ) ) {
			// Block cart-line-item-save (SureCart 4.12+); wrapper class from get_block_wrapper_attributes().
			$css .= '/* Hide "Save for later" (cart-line-item-save) */
.sc-cart-wrapper .wp-block-surecart-cart-line-item-save {
  display: none !important;
}

';
		}

		if ( empty( $s['show_coupon'] ) ) {
			$css .= '/* Hide coupon block (cart-coupon/style-index.css) */
.sc-cart-wrapper .wp-block-surecart-slide-out-cart-coupon {
  display: none !important;
}

';
		}

		return $css;
	}

	// ── 2. Checkout page ─────────────────────────────────────────────────────

	/**
	 * Checkout page tokens on :root (Shadow DOM components read them there).
	 */
	private function checkout_page(): string {
		$s   = $this->s;
		$acc = $s['accent_color'];
		$fg  = $this->foreground( $acc );

		$focus_ring = $this->hex_to_rgba( $acc, 0.22 );

		$extra = '';
		if ( '' !== $s['color_muted'] ) {
			$extra .= "\n  --sc-input-help-text-color:      {$s['color_muted']};\n  --sc-order-summary-color:        {$s['color_muted']};";
		}
		if ( '' !== $s['color_surface'] ) {
			$extra .= "\n  --sc-choice-background-color:    {$s['color_surface']};";
		}
		if ( '' !== $s['color_text'] ) {
			$extra .= "\n  --sc-choice-text-color:          {$s['color_text']};\n  --sc-line-item-title-color:      {$s['color_text']};\n  --sc-price-label-color:          {$s['color_text']};";
		}
		if ( '' !== $s['base_font_size'] ) {
			$extra .= "\n  --sc-checkout-font-size:         {$s['base_font_size']};";
		}
		if ( '' !== $s['column_gap'] ) {
			$extra .= "\n  --sc-column-spacing:             {$s['column_gap']};";
		}

		$font_line = '';
		if ( ! empty( $s['font_family'] ) ) {
			// Already reduced to an inert, quoted font list by Nahnu_SCT_Settings::sanitize_font_family(). Note that esc_attr() would be the wrong escaping here, because it turns the quotes into HTML entities.
			$font_line = "\n  --sc-font-sans: " . $s['font_family'] . ', -apple-system, BlinkMacSystemFont, sans-serif;';
		}

		// SureCart's own StylesService::register() writes --sc-color-primary-500,
		// --sc-focus-ring-color-primary, --sc-input-border-color-focus and
		// --sc-color-primary-text on :root as an inline style attached to its
		// 'surecart-theme-base' handle. Ours is enqueued at priority 999 and so
		// prints later in <head>, winning at equal specificity.
		return "/* ── CHECKOUT PAGE (Shadow DOM — tokens only)
   Read by sc-button.css, sc-input.css, sc-choice-container.css, sc-radio.css,
   sc-checkbox.css via inheritance through the shadow root. ── */
:root {
  --sc-color-primary-500:          {$acc};
  --sc-color-primary-text:         {$fg};

  --sc-focus-ring-color-primary:   {$focus_ring};
  --sc-focus-ring-width:           {$s['focus_ring_width']};{$font_line}

  --sc-input-border-color:         {$s['input_border_color']};
  --sc-input-border-color-hover:   {$s['input_border_hover']};
  --sc-input-border-color-focus:   {$acc};
  --sc-input-border-radius-medium: {$s['input_radius']};
  --sc-input-border-radius-large:  {$s['input_radius']};
  --sc-input-background-color:     {$s['input_bg']};
  --sc-input-box-shadow:           {$s['input_shadow']};
  --sc-input-color:                {$s['input_color']};
  --sc-input-placeholder-color:    {$s['input_placeholder']};
  --sc-input-label-color:          {$s['input_label_color']};
  --sc-input-label-font-weight:    {$s['input_label_weight']};

  /* sc-choice-container.css / styles/choice.css */
  --sc-choice-border-radius:       {$s['choice_radius']};

  /* theme-base.css; gap between form rows */
  --sc-form-row-spacing:           {$s['form_row_spacing']};{$extra}
}

" . $this->checkout_extras();
	}

	/**
	 * Checkout rules that are not tokens: text colour, headings, summary column, form width.
	 */
	private function checkout_extras(): string {
		$s   = $this->s;
		$css = '';

		if ( '' !== $s['color_text'] ) {
			// sc-checkout is a light-DOM element (sc-checkout.css); colour inherits into the components.
			$css .= "/* Body text colour: inherited into the checkout components. */\nsc-checkout {\n  color: {$s['color_text']};\n}\n\n";
		}

		if ( '' !== $s['heading_font'] ) {
			// sc-heading.css sets font-family: var(--sc-font-sans) inside its shadow root.
			$css .= "/* Heading font: sc-heading reads --sc-font-sans, so set it on the element. */\nsc-heading {\n  --sc-font-sans: {$s['heading_font']}, -apple-system, BlinkMacSystemFont, sans-serif;\n}\n.sc-cart-wrapper .wp-block-heading,\n.sc-cart-wrapper h1,\n.sc-cart-wrapper h2,\n.sc-cart-wrapper h3 {\n  font-family: {$s['heading_font']}, -apple-system, BlinkMacSystemFont, sans-serif;\n}\n\n";
		}

		if ( '' !== $s['summary_bg'] || '' !== $s['summary_radius'] ) {
			$rules = array();
			if ( '' !== $s['summary_bg'] ) {
				$rules[] = '  background: ' . $s['summary_bg'] . ';';
			}
			if ( '' !== $s['summary_radius'] ) {
				$rules[] = '  border-radius: ' . $s['summary_radius'] . ';';
			}
			// The two-column checkout template makes the Order Summary column the sticky one (templates/forms/two-column.php).
			$css .= "/* Order summary: the sticky column of the two-column checkout. */\nsc-column.is-sticky {\n" . implode( "\n", $rules ) . "\n}\n\n";
		}

		if ( '' !== $s['form_width'] ) {
			// sc-checkout.css gives the centred checkout container max-width: 500px.
			$css .= "/* Form width: centred checkout container (sc-checkout.css). */\n.sc-checkout-container.sc-align-center {\n  max-width: {$s['form_width']};\n}\n\n";
		}

		return $css;
	}

	// ── 3. Account dashboard ─────────────────────────────────────────────────

	/**
	 * Customer account dashboard.
	 */
	private function dashboard(): string {
		$s       = $this->s;
		$side_w  = $s['dashboard_sidebar_w'];
		$card_bg = '' !== $s['color_surface'] ? $s['color_surface'] : '#ffffff';
		$rows    = '';
		if ( '' !== $s['color_surface'] ) {
			$rows .= "\n  --sc-list-row-background-color:      {$s['color_surface']};";
		}
		if ( '' !== $s['color_text'] ) {
			$rows .= "\n  --sc-list-row-color:                 {$s['color_text']};";
		}

		// dist/templates/customer-dashboard.css. SureCart 4.10 switched the
		// sidebar ::before to logical properties (inset-inline-start) and added
		// an RTL rule, so the border here uses the logical side too.
		return "/* ── ACCOUNT DASHBOARD
   Plain DOM page template: body.page-template-template-surecart-dashboard
   (dist/templates/customer-dashboard.css) ── */
body.page-template-template-surecart-dashboard {
  background: {$s['dashboard_bg']};
}

/* The sidebar panel is a ::before on <body>, fixed at 325px with a shadow. */
body.page-template-template-surecart-dashboard.has-columns::before {
  background: {$s['dashboard_sidebar_bg']} !important;
  width: {$side_w} !important;
  box-shadow: none !important;
  border-inline-end: 1px solid {$s['dashboard_card_border']};
}

/* .dashboard-left is flex: 0 0 325px — must match the ::before width. */
@media screen and (min-width: 782px) {
  body.page-template-template-surecart-dashboard .dashboard-left {
    flex: 0 0 {$side_w} !important;
    max-width: {$side_w} !important;
  }
}

/* Replace the hard-coded #1e40af focus ring on the home link. */
body.page-template-template-surecart-dashboard .sc-link-home:focus {
  box-shadow: 0 0 0 var(--sc-focus-ring-width) var(--sc-focus-ring-color-primary);
}

/* Read by sc-card.css, sc-stacked-list-row.css, sc-tab.css, sc-dashboard-module.css */
:root {
  --sc-card-background-color:          {$card_bg};
  --sc-card-border-color:              {$s['dashboard_card_border']};
  --sc-card-border-radius:             {$s['dashboard_card_radius']};
  --sc-card-padding:                   1.5rem;
  --sc-shadow-small:                   {$s['dashboard_card_shadow']};
  --sc-stacked-list-border-color:      {$s['dashboard_row_border']};
  --sc-stacked-list-row-hover-color:   {$s['dashboard_row_hover']};
  --sc-tab-active-background:          {$s['tab_active_bg']};
  --sc-tab-active-color:               {$s['tab_active_color']};
  --sc-dashbaord-module-heading-size:  1.125rem; /* sic — SureCart's spelling */
  --sc-dashbaord-module-heading-weight: 700;{$rows}
}

";
	}

	// ── 4. Checkout pay button ───────────────────────────────────────────────

	/**
	 * Checkout "Pay" button (sc-order-submit).
	 *
	 * The sc-order-submit element renders an sc-button inside its own shadow root, so only
	 * inherited properties and custom properties set on the sc-order-submit
	 * element can reach it. sc-button.css reads --button-border-radius for its
	 * corners, --sc-font-weight-semibold for its weight and
	 * --sc-color-primary-500 / -text (through --primary-background /
	 * --primary-color) for its colours; text-transform is inherited.
	 * Output only what the owner has changed from the defaults.
	 */
	private function pay_button(): string {
		$s     = $this->s;
		$rules = array();
		if ( '' !== $s['btn_radius'] ) {
			$rules[] = '  --button-border-radius: ' . $s['btn_radius'] . ';';
		}
		if ( '' !== $s['btn_weight'] ) {
			$rules[] = '  --sc-font-weight-semibold: ' . $s['btn_weight'] . ';';
		}
		if ( 'none' !== $s['btn_transform'] ) {
			$rules[] = '  text-transform: ' . $s['btn_transform'] . ';';
		}

		$css = '';
		if ( $rules ) {
			$css .= "/* ── CHECKOUT: PAY BUTTON (sc-order-submit > sc-button, Shadow DOM) ── */\nsc-order-submit {\n" . implode( "\n", $rules ) . "\n}\n\n";
		}
		if ( '' !== $s['btn_hover'] ) {
			$css .= "/* Hover colour: the inherited tokens change while the pointer is over the button. */\nsc-order-submit:hover {\n  --sc-color-primary-500: {$s['btn_hover']};\n  --sc-color-primary-text: {$this->foreground( $s['btn_hover'] )};\n}\n\n";
		}
		return $css;
	}

	// ── 5. Dashboard status badges ───────────────────────────────────────────

	/**
	 * Status badges (sc-tag). Only the colours the owner has set are output.
	 *
	 * The sc-tag stylesheet reads --sc-tag-success-* for the success type. The warning and
	 * danger types have no tag-specific tokens and read the shared
	 * --sc-color-warning-* / --sc-color-danger-* palette, so those are set on
	 * the dashboard page only, to leave the rest of the site alone.
	 */
	private function badges(): string {
		$s   = $this->s;
		$css = '';

		if ( '' !== $s['badge_paid_bg'] || '' !== $s['badge_paid_text'] ) {
			$rules = array();
			if ( '' !== $s['badge_paid_bg'] ) {
				$rules[] = '  --sc-tag-success-background-color: ' . $s['badge_paid_bg'] . ';';
				$rules[] = '  --sc-tag-success-border-color: ' . $s['badge_paid_bg'] . ';';
			}
			if ( '' !== $s['badge_paid_text'] ) {
				$rules[] = '  --sc-tag-success-color: ' . $s['badge_paid_text'] . ';';
			}
			$css .= "/* ── STATUS BADGES: paid / active (sc-tag.css --sc-tag-success-*) ── */\n:root {\n" . implode( "\n", $rules ) . "\n}\n\n";
		}

		$shared = array();
		foreach ( array(
			'pending'  => 'warning',
			'refunded' => 'danger',
		) as $key => $type ) {
			if ( '' !== $s[ "badge_{$key}_bg" ] ) {
				$shared[] = "  --sc-color-{$type}-100: " . $s[ "badge_{$key}_bg" ] . ';';
				$shared[] = "  --sc-color-{$type}-200: " . $s[ "badge_{$key}_bg" ] . ';';
			}
			if ( '' !== $s[ "badge_{$key}_text" ] ) {
				$shared[] = "  --sc-color-{$type}-700: " . $s[ "badge_{$key}_text" ] . ';';
			}
		}
		if ( $shared ) {
			$css .= "/* ── STATUS BADGES: pending (warning) and refunded or failed (danger).\n   sc-tag.css reads the shared palette for these, so they are set on the\n   dashboard page only. ── */\n.page-template-template-surecart-dashboard {\n" . implode( "\n", $shared ) . "\n}\n\n";
		}
		return $css;
	}

	// ── 6. Avatar shape and size ─────────────────────────────────────────────

	/**
	 * Avatar shape and size (sc-avatar).
	 *
	 * The sc-avatar stylesheet sizes the avatar with --sc-avatar-size (the dashboard sets
	 * 34px inline, so !important is needed) and draws the circle shape with
	 * --sc-border-radius-circle. Both inherit into the shadow root, so setting
	 * them on the sc-avatar element is enough.
	 */
	private function avatar(): string {
		$s     = $this->s;
		$rules = array();
		if ( 'rounded' === $s['avatar_shape'] ) {
			$rules[] = '  --sc-border-radius-circle: 22%;';
		} elseif ( 'square' === $s['avatar_shape'] ) {
			$rules[] = '  --sc-border-radius-circle: 0;';
		}
		if ( '' !== $s['avatar_size'] ) {
			$rules[] = '  --sc-avatar-size: ' . $s['avatar_size'] . ' !important;';
		}
		if ( ! $rules ) {
			return '';
		}
		return "/* ── AVATAR SHAPE AND SIZE (sc-avatar.css) ── */\nsc-avatar {\n" . implode( "\n", $rules ) . "\n}\n\n";
	}

	/**
	 * Integrations: the WP Smart Consent opt-in checkbox follows the accent colour.
	 *
	 * The plugin is also handed the colour through its own filter (see
	 * Nahnu_SCT_Integrations); this rule covers versions without that filter.
	 * The checkbox is plain markup inside the SureCart checkout, so accent-color
	 * colours the tick box and the browser picks a readable tick.
	 */
	private function integrations(): string {
		if ( empty( $this->s['wpsc_use_brand'] ) ) {
			return '';
		}
		return "/* ── WP SMART CONSENT OPT-IN ── */\n.wpsc-surecart-optin input[type=\"checkbox\"] {\n  accent-color: " . $this->s['accent_color'] . ";\n}\n\n";
	}

	/**
	 * Login logo: centred above SureCart's login card. The markup is added by
	 * Nahnu_SCT_Login only when a logo is chosen.
	 */
	private function login_logo(): string {
		if ( empty( $this->s['login_logo_id'] ) ) {
			return '';
		}
		$logo = Nahnu_SCT_Settings::logo_image( (int) $this->s['login_logo_id'] );
		if ( ! $logo ) {
			return '';
		}
		$w   = '' !== $this->s['login_logo_width'] ? $this->s['login_logo_width'] : '160px';
		$url = str_replace( array( '"', '\\', "\n", "\r" ), '', esc_url_raw( $logo['url'] ) );

		// The logo is drawn as the background of a home link: SureCart's own links in its
		// dashboard template (sidebar, logged-out header), the mobile header, and the link
		// this plugin adds above the login form on other pages.
		// When the admin measured where the visible artwork is, only that part is shown, so
		// empty space inside the file (common in SVG exports) does not take up room.
		$trim = '' !== $this->s['login_logo_trim'] ? array_map( 'floatval', explode( ' ', $this->s['login_logo_trim'] ) ) : null;
		if ( $trim && 5 === count( $trim ) ) {
			list( $tx, $ty, $tw, $th, $tr ) = $trim;

			$ratio  = round( $tw * $tr * 1000 ) . ' / ' . round( $th * 1000 );
			$size   = round( 100 / $tw, 3 ) . '% ' . round( 100 / $th, 3 ) . '%';
			$pos    = ( $tw < 0.9999 ? round( $tx / ( 1 - $tw ) * 100, 3 ) : 0 ) . '% ' . ( $th < 0.9999 ? round( $ty / ( 1 - $th ) * 100, 3 ) : 0 ) . '%';
			$bg     = 'background: url("' . $url . '") ' . $pos . ' / ' . $size . ' no-repeat;';
			$center = '';
		} else {
			$ratio  = $logo['width'] . ' / ' . $logo['height'];
			$bg     = 'background: url("' . $url . '") left center / contain no-repeat;';
			$center = ' background-position: center;';
		}
		$box = 'display: block; width: ' . $w . '; max-width: 100%; height: auto; aspect-ratio: ' . $ratio . '; ' . $bg;

		$css  = "/* ── STORE LOGO ── */\n";
		$css .= '.nahnu-sct-login-logo a, .sc-dashboard__logo a, .sc-dashboard__logged-out-header a { ' . $box . " color: transparent; font-size: 0; }\n";
		$css .= ".sc-dashboard__logo a > img, .sc-dashboard__logged-out-header a > img, .sc-dashboard__header-mobile .sc-dashboard__logo > img { display: none; }\n";
		$css .= '.sc-dashboard__header-mobile .sc-dashboard__logo::before { content: ""; ' . $box . " }\n";
		// Login page: the logo centred over the login card, close to it.
		$css .= ".nahnu-sct-login-logo { max-width: 400px; margin: var(--sc-spacing-xx-large, 3rem) auto 0; }\n";
		$css .= ".sc-dashboard__logged-out-header { display: flex; justify-content: center; margin-bottom: calc(-1 * var(--sc-spacing-large, 1.5rem)); }\n";
		$css .= '.nahnu-sct-login-logo a, .sc-dashboard__logged-out-header a { margin-left: auto; margin-right: auto;' . $center . " }\n\n";
		return $css;
	}

	/**
	 * Layout tweaks for SureCart's dashboard template: sign-in near the top, and
	 * no Back Home link on phones (logo left, menu button right, as SureCart has them).
	 * SureCart scopes its rules to the template's body class; "html body" makes
	 * these win without !important.
	 */
	private function dashboard_layout(): string {
		$p   = 'html body.page-template-template-surecart-dashboard';
		$css = '';
		if ( ! empty( $this->s['login_compact'] ) ) {
			$css .= "/* ── SIGN-IN NEAR THE TOP ── */\n";
			$css .= $p . " .sc-dashboard__logged-out {\n  min-height: 0;\n  align-items: start;\n  margin-top: clamp(24px, 8vh, 72px);\n}\n\n";
		}
		if ( ! empty( $this->s['mobile_hide_back'] ) ) {
			$css .= "/* ── PHONE HEADER: NO BACK HOME ── */\n@media screen and (max-width: 781px) {\n";
			$css .= '  ' . $p . " .sc-dashboard__back { display: none; }\n";
			$css .= "}\n\n";
		}
		return $css;
	}

	// ── Helpers ──

	/**
	 * Hover colour for cart rows: a faint tint of the text colour over the
	 * surface, so it works on light and dark themes. Falls back to the
	 * original fixed value when no custom colours are set.
	 */
	private function row_hover(): string {
		$s = $this->s;
		if ( '' === $s['color_text'] && '' === $s['color_surface'] ) {
			return '#fafafa';
		}
		$text = '' !== $s['color_text'] ? $s['color_text'] : '#1a1a1a';
		$surf = '' !== $s['color_surface'] ? $s['color_surface'] : '#ffffff';
		return "color-mix(in srgb, {$text} 6%, {$surf})";
	}

	/**
	 * Black or white foreground for a given background, using the same YIQ
	 * brightness test as SureCart's ColorService::calculateForegroundColor()
	 * (threshold 180) so our buttons agree with SureCart's own.
	 *
	 * @param string $hex Background colour.
	 */
	private function foreground( string $hex ): string {
		[ $r, $g, $b ] = $this->hex_to_rgb( $hex );
		$brightness    = ( $r * 0.299 ) + ( $g * 0.587 ) + ( $b * 0.114 );
		return $brightness > 180 ? '#000000' : '#ffffff';
	}

	/**
	 * #rrggbb → rgba() string.
	 *
	 * @param string $hex   Hex colour.
	 * @param float  $alpha Alpha 0–1.
	 */
	private function hex_to_rgba( string $hex, float $alpha ): string {
		[ $r, $g, $b ] = $this->hex_to_rgb( $hex );
		return "rgba({$r}, {$g}, {$b}, {$alpha})";
	}

	/**
	 * #rrggbb → [r, g, b].
	 *
	 * @param string $hex Hex colour.
	 * @return int[]
	 */
	private function hex_to_rgb( string $hex ): array {
		$hex = ltrim( $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		return array(
			hexdec( substr( $hex, 0, 2 ) ),
			hexdec( substr( $hex, 2, 2 ) ),
			hexdec( substr( $hex, 4, 2 ) ),
		);
	}
}
