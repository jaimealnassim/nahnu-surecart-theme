# Nahnu Custom Theme for SureCart

[![GitHub](https://img.shields.io/badge/GitHub-nahnu--surecart--theme-181717?logo=github)](https://github.com/jaimealnassim/nahnu-surecart-theme)

> **This is NOT an official SureCart plugin.** It is an independent plugin by Nahnu Plugins, not made, endorsed, sponsored or supported by SureCart.

Style the SureCart **mini cart**, **checkout** and **customer account dashboard** from one settings page, with a **live preview**. Pick an accent colour, adjust the details, watch the preview update, save. No CSS needed.

## Highlights

- **Live preview.** A cart, checkout and dashboard preview updates as you change a field. Nothing is saved until you click Save changes.
- **Five presets.** Obsidian, Soft, Sharp, Sage and Midnight (dark) fill every setting in one click.
- **Export and import.** Move your settings between sites as a JSON file.
- **Default profile photo.** Upload an image, choose one from your Media Library, or pick a preset. Set its shape and size, and use it for every customer or only those without a Gravatar.
- **Buttons and badges.** Style the Pay and Checkout buttons (radius, hover colour, weight, case) and the paid, pending and refunded status badges.
- **Dark theme and palette.** Surface, body text and muted text colours, plus a Midnight preset.
- **Your own presets.** Save the current settings under a name, then apply, rename or delete them.
- **Email-only login.** The SureCart login field says "Email address" instead of "Username or Email Address" (on by default, Account tab).
- **Store logo.** Show your logo on the SureCart login page and at the top of the account sidebar, linked to your home page.
- **WP Smart Consent.** An Integrations tab makes the opt-in checkmark at checkout use your brand colour (WP Smart Consent 1.5.5 and newer).
- **Dashboard side menu.** Rename, hide and reorder the menu items, add Licenses, Payment history, Account details and Billing details, or add your own links (SureCart 4.10 and newer).
- **Contrast check.** A notice appears if the accent colour makes button text hard to read.
- **Phone and RTL preview.** Switch the live preview to phone width, or to right-to-left.
- **Light.** One small inline stylesheet on the front end. No front-end JavaScript, no external requests, no cookies.

## Please read: unofficial plugin

- Independent plugin. Not affiliated with, endorsed by or supported by SureCart. "SureCart" is used only to say which plugin this one works with, and its names and trademarks belong to their owners.
- Please do not contact SureCart for help with this plugin. If something looks wrong in your cart, checkout or dashboard, deactivate this plugin to check, then open an issue here.
- It works by adding CSS and hooking WordPress filters. It does not change SureCart's files.
- SureCart updates can change class names or design tokens in ways that affect this plugin. We test against new SureCart releases but cannot promise compatibility with every version. Check your store after updating.
- The default profile photo replaces the Gravatar or initial on the front end (account dashboard and customer menus), or only fills in when a customer has no Gravatar if you choose that. It does not change avatars in wp-admin or comments.
- Pending and refunded badge colours use SureCart's shared warning and error colours, so they also recolour warning and error messages on the account pages.
- No warranty is expressed or implied. Use at your own risk, and test before deploying to production.

## What you can style

| Tab | Options |
| --- | --- |
| **Brand** | Accent colour (buttons, checkboxes, radios, focus rings, selected states, with automatic text contrast and a low-contrast warning), font family, heading font, base font size, text and surface colours, default profile photo (shape, size, replace-all or only-without-Gravatar) |
| **Mini Cart** | Drawer width, backdrop opacity, divider colour, checkout button radius; floating bubble size, shape, position and count badge colours (or hide it); item image radius; show or hide the quantity stepper, coupon field and Save for later |
| **Checkout** | Input border, hover border, background, text and placeholder colours, radius and shadow; order summary background and radius, form width, column gap; Pay button radius, hover colour, weight and case; label colour and weight; row spacing; plan and choice selectors |
| **Account** | Page and sidebar background, sidebar width; card border, radius and shadow; row dividers and hover; status badge colours; active navigation colours; side menu editor (rename, hide, reorder, add links) |
| **Presets & Tools** | Built-in presets, your own saved presets, settings export (JSON) and import |
| **About** | Who we are, our other plugins, and the unofficial-plugin disclaimer |

## Installation

1. Install and activate **SureCart**. This plugin requires it.
2. In WordPress go to **Plugins > Add New**, search for "Nahnu Custom Theme for SureCart", then **Install Now** and **Activate**. Or upload a ZIP from [GitHub releases](https://github.com/jaimealnassim/nahnu-surecart-theme/releases) under **Plugins > Add New > Upload Plugin**.
3. Go to **Settings > Custom Theme for SureCart**.

## Requirements

- WordPress 6.0 or newer
- PHP 8.0 or newer
- SureCart 4.x, tested with 4.2.2, 4.10.0 and 4.14.0

## Why we built it

We sell our own WordPress plugins through SureCart (for example [WP Smart Consent](https://www.wpsmartconsent.com/)), and every store needed the same hand-written CSS overrides. Over time we worked out which SureCart tokens and selectors really work, which parts are plain DOM and which are Shadow DOM, and where `!important` is unavoidable, then packaged it into this plugin. We use it on our own sites and share it for free in case it helps other SureCart store owners. We also hope it starts a conversation with the SureCart team about native theming.

## How it works

- **Mini cart** (plain DOM). On a stock cart template the plugin sets SureCart's own tokens (`--sc-cart-main-label-text-color`, `--sc-input-help-text-color`, `--sc-drawer-*`, `--sc-cart-icon-*`) on the cart wrapper, with no `!important`. If the cart was customised in the Site Editor, WordPress writes hard-coded inline colours, so a second block of `!important` rules covers that case.
- **Checkout** (Shadow DOM). CSS cannot reach inside shadow roots, but CSS custom properties cross the boundary through inheritance, so the plugin sets SureCart's `--sc-*` tokens at `:root`.
- **Account dashboard.** The shell is a WordPress page template with plain DOM. The content components inside use Shadow DOM and are themed through tokens.
- **Output.** All generated CSS goes through `wp_add_inline_style()` on a handle named `nahnu-sct-styles`, enqueued at priority 999 so it loads after SureCart's own styles. Every value is validated when saved and again when read (hex colours, CSS lengths, allow-listed shadows and weights, a strict font-family list).
- **Admin.** Scripts and styles load only on the plugin's settings page. Settings live in one option, `nahnu_sct_settings`, removed when the plugin is deleted.

## Privacy

The plugin does not collect, store or transmit personal data and does not contact any external service.

## Contributing

Issues and pull requests are welcome on [GitHub](https://github.com/jaimealnassim/nahnu-surecart-theme). If you are from the SureCart team and found this, hi! We would love to talk about making theming a first-class feature of SureCart.

## License

GPL-2.0-or-later. Free to use, modify and distribute.

## Credits

Built by **[Nahnu Plugins](https://nahnuplugins.com)**, a WordPress plugin company serving fitness coaches, agencies and creators in the MENA region.

- Plugin page: [nahnuplugins.com/wordpress-plugins](https://www.nahnuplugins.com/wordpress-plugins/)
- GitHub: [github.com/jaimealnassim/nahnu-surecart-theme](https://github.com/jaimealnassim/nahnu-surecart-theme)
