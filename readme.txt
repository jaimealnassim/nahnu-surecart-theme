=== Nahnu Custom Theme for SureCart ===
Contributors: ja1me4
Tags: surecart, checkout, cart, customization, theme
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 8.0
Requires Plugins: surecart
Stable tag: 1.1.1
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Style the SureCart mini cart, checkout and customer dashboard from one settings page, with a live preview. No CSS needed. Unofficial.

== Description ==

**This is NOT an official SureCart plugin.** It is an independent plugin by Nahnu Plugins. It is not made, endorsed, sponsored or supported by SureCart.

Make your SureCart store look like your brand without writing a line of CSS. Pick an accent colour, tweak the details, watch a live preview update beside the form, and save. That is the whole workflow.

= What you can style =

**Brand**

* Accent colour: used on buttons, checkboxes, radios, focus rings and selected states across the cart, checkout and dashboard. Button text colour is chosen automatically so light accents stay readable.
* Font family
* Default profile photo: upload your own image, pick one from your Media Library, or choose a built-in preset. Choose its shape (circle, rounded square, square) and size, and whether it replaces every Gravatar or only fills in when a customer has none
* A warning appears when the accent colour makes button text hard to read
* Text and surface colours: surface, body text and muted text, for a dark theme or a custom palette
* Heading font and a base font size for the checkout

**Mini cart**

* Drawer width, backdrop opacity and divider colour
* Floating cart bubble: size, shape, position, or hide it
* Checkout button radius
* Show or hide the quantity stepper, the coupon field and the "Save for later" link
* Item image radius and the count badge colours on the floating bubble

**Checkout**

* Input fields: border, hover border, background, text and placeholder colours, corner radius, shadow
* Labels: colour and weight
* Row spacing, and the look of plan and choice selectors
* Order summary: background and corner radius, form width and column gap
* Buttons: corner radius, hover colour, text weight and text case for the Pay button (and the cart Checkout button)

**Account dashboard**

* Page and sidebar background, sidebar width
* Cards: border, radius, shadow
* Row dividers and hover colour
* Active navigation item colours
* Status badges: colours for paid or active, pending, and refunded or failed labels

= Built to be easy =

* **Live preview.** A cart, checkout and dashboard preview sits beside the settings and updates as you change a field. Switch it to phone width, or to right-to-left, to see how it looks on mobile and in Arabic or Hebrew. Nothing is saved until you click Save changes.
* **Integrations.** Make the WP Smart Consent checkmark at checkout use your brand colour.
* **Presets.** Obsidian, Soft, Sharp, Sage and a dark Midnight preset fill every setting in one click. Save your own presets too, and rename or delete them later.
* **Export and import.** Download your settings as a JSON file and import them on another site.
* **Reset.** Go back to the defaults at any time.

= Light on your site =

On the front end the plugin adds one small inline stylesheet. It loads no JavaScript, makes no external requests and sets no cookies. Its admin scripts load only on its own settings page.

= Why we built it =

We sell our own WordPress plugins through SureCart, and every store needed the same hand-written CSS overrides. We worked out which SureCart tokens and selectors really work, and packaged that into a settings screen. We use it on our own sites. We are sharing it for free in case it helps other SureCart store owners.

= Please read: unofficial plugin =

* This plugin is independent. It is not affiliated with, endorsed by or supported by SureCart. "SureCart" is used only to say which plugin this one works with. SureCart's names and trademarks belong to their owners.
* Please do not contact SureCart for help with this plugin. If something looks wrong in your cart, checkout or dashboard, deactivate this plugin to check, then send us a report.
* It works by adding CSS and hooking WordPress filters. It does not change SureCart's files.
* SureCart updates can change class names or design tokens in ways that affect this plugin. We test against new SureCart releases, but cannot promise compatibility with every version. Please check your store after updating.
* The default profile photo replaces the Gravatar or initial on the front end (account dashboard and customer menus). It does not change avatars in wp-admin or in comments.
* No warranty is expressed or implied. Use at your own risk.

= Links =

* Plugin page: https://www.nahnuplugins.com/wordpress-plugins/
* Source code and issues: https://github.com/jaimealnassim/nahnu-surecart-theme
* Nahnu Plugins: https://nahnuplugins.com

== Installation ==

1. Make sure SureCart is installed and active. This plugin requires it.
2. Go to Plugins > Add New, search for "Nahnu Custom Theme for SureCart", then click Install Now and Activate. (Or upload the ZIP under Plugins > Add New > Upload Plugin.)
3. Go to Settings > Custom Theme for SureCart.
4. Pick an accent colour, adjust anything else you like, check the live preview, then click Save changes.

== Frequently Asked Questions ==

= Is this an official SureCart plugin? =

No. It is an unofficial community plugin by Nahnu Plugins. It is not affiliated with, endorsed by or supported by SureCart. Please send questions and bug reports to us, not to SureCart.

= Do I need to know CSS? =

No. Every option is a colour picker, a field or a switch. The plugin generates the CSS for you.

= Does it need SureCart? =

Yes. WordPress will not activate it unless SureCart is active.

= Which SureCart versions does it work with? =

It is tested with SureCart 4.2.2, 4.10.0 and 4.14.0. SureCart updates may change internal class names or design tokens. We keep the plugin up to date, but cannot guarantee compatibility with every version.

= Will it slow down my site? =

It adds one small inline stylesheet on the front end. There is no front-end JavaScript and no external request.

= Does it work if I customised my cart in the Site Editor? =

Yes. When the cart has hard-coded colours from the Site Editor, the plugin adds extra rules to override them. The preview note reminds you that a heavily customised cart may differ slightly from the preview.

= How do I set a default profile photo? =

Open Settings > Custom Theme for SureCart > Brand. Click "Upload or choose photo" to upload a new image or pick one from your Media Library, or choose one of the built-in presets. By default it is shown on the front end (account dashboard and customer menus) instead of the customer's Gravatar or initial. Set "When to use it" to "Only when the customer has no Gravatar" to keep customers' own Gravatars and use your photo only for those who have none (your site must be reachable from the internet for this, because Gravatar fetches the image). It is never used in comments or wp-admin. If the dashboard still shows an old photo after saving, clear any page cache.

= My changes do not show on the live site. =

Clear any page or CSS cache from your caching plugin or host, then reload. The plugin outputs its styles on every page load, so cached pages are the usual cause.

= Can I move my settings to another site? =

Yes. Go to Presets & Tools, click Download settings JSON, then import that file on the other site. A photo chosen from the Media Library is site-specific and is not included. A preset photo is.

= What happens to my settings if I delete the plugin? =

Deleting the plugin from the Plugins screen removes its settings from your database. Deactivating it only stops the styles from loading, and your settings are kept.

= Where can I report issues or contribute? =

On GitHub: https://github.com/jaimealnassim/nahnu-surecart-theme

== Privacy ==

This plugin does not collect, store or transmit any personal data, and it does not connect to any external service. Settings are stored in a single option in your WordPress database and are removed when the plugin is deleted.

== Screenshots ==

1. Brand tab: accent colour, text and surface colours, fonts and default profile photo, with the live cart preview beside it.
2. Presets recolour every setting at once; nothing is saved until you click Save changes.
3. Checkout tab: input fields, labels and plan selectors, previewed on a checkout form.
4. Account tab: sidebar, cards, rows and navigation, previewed on the customer dashboard.
5. Presets & Tools: built-in starting points including a dark Midnight theme, your own saved presets, and JSON export and import.
6. About tab: our other plugins and a notice that this is an independent plugin, not made or endorsed by SureCart.
7. Phone-width preview: switch the live preview to see the dashboard, cart or checkout at mobile size.
8. Right-to-left preview of the Midnight dark theme: the drawer and floating bubble flip sides.
9. Side menu editor: rename, hide and reorder the dashboard menu items, or add your own links.
10. Integrations tab: make the WP Smart Consent checkmark use your brand colour.

== Changelog ==

= 1.1.1 =
* New: email-only login. The SureCart login field now says "Email address" instead of "Username or Email Address", like a store, and the "no account" message matches. On by default; switch it off on the Account tab under Login screen. Only the wording changes
* New: store logo. Choose an image from the Media Library on the Account tab and it is shown on the SureCart login page and at the top of the account sidebar, linked to your home page, with a width setting. On SureCart's dashboard template it fills the home links SureCart already has there. PNG, JPG, WebP and SVG logos work (SVG uploads need a plugin that allows them). Empty space around the artwork inside the file is cropped away automatically
* New: more side menu items. Licenses, Payment history, Account details and Billing details are SureCart dashboard pages that SureCart does not put in the menu itself; tick Show in the side menu editor to add them
* New: phone header and sign-in layout. On phones the Back Home link is hidden so the top shows just the logo and the menu button, and the sign-in box sits near the top of the page instead of the middle of the window. Both are on by default and can be switched off on the Account tab

= 1.1.0 =
* New: right-to-left preview switch. SureCart already moves the drawer and the floating bubble on right-to-left sites; the preview now shows it, and the plugin's own styles were checked to work in both directions
* New: text and surface colours (surface, body text, muted text) for the cart, checkout and dashboard, which allows a dark theme. A dark Midnight preset is included
* New: heading font for checkout and cart headings, and a base font size for the checkout
* New: checkout layout options: order summary background and corner radius, form width and column gap
* New: cart details: item image radius, count badge colours on the floating bubble, and a switch to hide the "Save for later" link (SureCart 4.12 and newer)
* New: save your own presets from the settings on screen, then apply, rename or delete them. Up to 12
* New: dashboard side menu editor on the Account tab: rename, hide and reorder the menu items, or add your own links with an icon. Uses SureCart's own menu filter (SureCart 4.10 and newer), so items from other plugins are kept
* New: Integrations tab. Switch on one option to make the WP Smart Consent opt-in checkmark at checkout use your brand colour. Uses WP Smart Consent's own colour filter (version 1.5.5 and newer); nothing is saved in that plugin and the option is off by default
* Checked against SureCart 4.14.0; every new setting maps to a token or selector that exists in it

= 1.0.5 =
* New: choose the shape (circle, rounded square, square) and size of profile photos on the account pages
* New: option to use the default profile photo only when a customer has no Gravatar, instead of replacing every Gravatar
* New: button styling for the checkout Pay button and the cart Checkout button: corner radius, hover colour, text weight and text case
* New: status badge colours on the account dashboard (paid or active, pending, refunded or failed)
* New: a notice when the accent colour makes button text hard to read (contrast below 4.5:1)
* New: phone-width switch in the live preview
* Checked against SureCart 4.14.0; every new setting maps to a token or selector that exists in it

= 1.0.4 =
* Default profile photo: upload a new image straight from the picker or choose one from the Media Library (PNG, JPG, GIF or WebP; SVG is not accepted)
* The default photo is now used on the front end only. It no longer replaces avatars in wp-admin or in comments
* Only real image attachments are accepted when saving the default photo
* Tested with SureCart 4.14.0; all selectors and tokens the plugin uses were checked against it
* Readme tidy-up

= 1.0.3 =
* First WordPress.org release
* New About tab: who we are, why we built this for our own SureCart-powered plugin sites, and links to our other plugins (plain links, no requests made)
* About tab now opens with a prominent notice that this is an independent plugin, not made, endorsed or supported by SureCart
* Settings screen with a sticky top bar (section tabs, save state, Save/Reset always in reach), inspector-style rows and a half-width live preview
* Live preview of the mini cart, checkout and account dashboard, built from SureCart 4.10's own class names and stylesheet rules; every field change re-renders it
* Theme presets (Obsidian, Soft, Sharp, Sage) that fill every setting in one click; nothing is saved until you choose to
* Export settings as JSON and import them on another site; settings tabs are deep-linkable (?tab=cart)
* Mini cart themed through SureCart's own tokens scoped to the cart wrapper; !important fallbacks only for carts customised in the Site Editor
* Floating cart bubble driven by the --sc-cart-icon-* / --sc-cart-counter-* tokens; quantity stepper at the correct specificity
* Button and bubble text colour computed for contrast with the same brightness test SureCart uses, so light accent colours stay readable
* Dashboard sidebar border uses border-inline-end to match SureCart 4.10's RTL handling
* Font family is validated against a strict allow-list and every setting is re-validated when read, so nothing unvalidated reaches the generated CSS
* Verified against SureCart 4.10.0; passes PHP_CodeSniffer (WordPress, WordPress-Extra) and Plugin Check
* Internal: PHP prefix is now nahnu_sct_. Settings saved by earlier pre-release builds are migrated automatically on first load

= 1.0.0 =
* Initial pre-release
* Mini cart, checkout and account dashboard theming
* Default profile photo (experimental) and 6 built-in preset avatars

== Upgrade Notice ==

= 1.1.1 =
The SureCart login field now says "Email address" by default. Switch it off on the Account tab if you want the old wording back. You can also add your logo to the login page and the account sidebar, and add Licenses and other SureCart pages to the side menu.

= 1.1.0 =
Adds a right-to-left preview, text and surface colours with a dark preset, heading font and base size, checkout layout options, cart details and your own saved presets and a dashboard side menu editor and a WP Smart Consent integration. Existing settings are unchanged.

= 1.0.5 =
New options for button styling, status badge colours, profile photo shape and size, and a phone-width preview. Existing settings are unchanged.

= 1.0.4 =
Upload your own default profile photo, and the photo no longer changes avatars in wp-admin or comments. Tested with SureCart 4.14.

= 1.0.3 =
First WordPress.org release. Settings from earlier builds are migrated automatically.
