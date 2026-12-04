=== Sonia for WooCommerce ===
Contributors: soniapp
Tags: whatsapp, woocommerce, chat, instagram, inbox
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Connect your WooCommerce store to Sonia and add a WhatsApp chat button to your store.

== Description ==

Sonia is a shared WhatsApp and Instagram inbox for online stores. This plugin links your WooCommerce store to your Sonia team in one click, without API keys.

Once connected:

* A floating WhatsApp button appears on your store, with the number, colour, position and greeting you choose in Sonia.
* On product pages the button can mention the product the customer is looking at.
* On the order received page the button can mention the order number, so you know right away which order the customer is asking about.

The button is pure HTML and CSS: no JavaScript, no external files, no layout shift, hidden when printing, and it respects the safe area on phones.

Requires WooCommerce 7.0 or newer. Compatible with High-Performance Order Storage and the cart and checkout blocks.

== External services ==

This plugin connects to Sonia (soniapp.com), a service run by Sonia, to link your store to your Sonia team and to read the settings of the WhatsApp button.

* When you click "Connect to Sonia", a window opens on app.soniapp.com with your site URL, site name, the address of this plugin's connection endpoint, a one-time code and the address of this settings page.
* When you confirm in Sonia, Sonia sends a connection id and a secret to your site. Your site replies with the site name, store currency, WooCommerce version, WordPress version and plugin version.
* When you test or remove the connection, and once a day to refresh the WhatsApp button settings, your site sends a signed request to Sonia with the type of request only.
* Later versions will also send orders, products and stock levels so you can see them in Sonia. This version does not.

No data is sent before you click "Connect to Sonia", and nothing is sent after you disconnect. The plugin does not track visitors and sends no analytics.

* Terms of use: https://soniapp.com/terminos
* Privacy policy: https://soniapp.com/privacidad

The WhatsApp button links to wa.me, run by WhatsApp LLC. Nothing is sent to WhatsApp until a visitor clicks the button. WhatsApp terms: https://www.whatsapp.com/legal/terms-of-service and privacy policy: https://www.whatsapp.com/legal/privacy-policy

== Installation ==

1. Install and activate WooCommerce.
2. Install and activate Sonia for WooCommerce.
3. Go to WooCommerce > Sonia and click "Connect to Sonia".
4. In the Sonia window, sign in, pick your team and confirm. The settings page updates on its own.
5. Set up the WhatsApp button from Integrations in Sonia.

== Frequently Asked Questions ==

= Do I need a Sonia account? =

Yes. You can create one at https://soniapp.com.

= Do I need WooCommerce REST API keys? =

No. The plugin uses its own signed connection, with a secret that only your store and Sonia know.

= How do I change the WhatsApp button? =

From Integrations in Sonia. Changes reach your store right away.

= How do I disconnect? =

Go to WooCommerce > Sonia and click "Disconnect". Your store forgets the connection even if Sonia cannot be reached.

== Changelog ==

= 0.1.0 =
* Connect a WooCommerce store to a Sonia team.
* WhatsApp chat button set up from Sonia.
