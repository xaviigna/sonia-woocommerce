=== Sonia for WooCommerce ===
Contributors: xaviigna
Tags: whatsapp, woocommerce, chat, instagram, inbox
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Connect WooCommerce to Sonia, the WhatsApp and Instagram inbox: sync products and orders and add a WhatsApp chat button.

== Description ==

Sonia is a shared WhatsApp and Instagram inbox for online stores. This plugin links your WooCommerce store to your Sonia team in one click, without API keys. It requires a Sonia account at https://soniapp.com.

Once connected:

* A floating WhatsApp button appears on your store, with the number, colour, position and greeting you choose in Sonia.
* On product pages the button can mention the product the customer is looking at.
* On the order received page the button can mention the order number, so you know right away which order the customer is asking about.
* Products, stock and orders stay in sync with Sonia, so your inbox knows what each customer bought.
* Shipping labels created in Sonia add the tracking number to the WooCommerce order, the customer's account page and the completed order email.
* For El Salvador, the checkout asks for the department and municipality with the official lists.

The button is pure HTML and CSS: no JavaScript, no external files, no layout shift, hidden when printing, and it respects the safe area on phones.

Requires WooCommerce 7.0 or newer. Compatible with High-Performance Order Storage and the cart and checkout blocks.

== External services ==

This plugin requires a Sonia account (https://soniapp.com) and connects to Sonia's service at app.soniapp.com. Sonia is run by Sonia. The store features (sync, WhatsApp button settings, shipping tracking) run on Sonia's service.

What is sent, and when:

* When you click "Connect to Sonia": a window opens on app.soniapp.com with your site URL, site name, the address of this plugin's connection endpoint, a one-time code and the address of this settings page.
* When you confirm in Sonia: Sonia sends a connection id and a secret to your site. Your site replies with the site name, store currency, WooCommerce version, WordPress version and plugin version.
* When you test or remove the connection, and once a day: your site asks Sonia for the WhatsApp button settings. The request carries only its type.
* While connected, whenever they change: your published products (name, description, short description, visible attributes, brand, tags, SKU, categories, image URLs, prices, stock), stock changes, and orders (number, status, totals, items, payment method title, customer note, and the customer's billing and shipping name, company, email, phone and address). Sonia uses them to show your catalogue and orders in your inbox and to create shipping labels. They are sent in the background through WooCommerce's Action Scheduler.
* While connected, when Sonia asks: Sonia can read pages of your products and orders, add a shipping tracking number to an order, mark an order completed or cancelled, adjust stock, update a product's name, description, prices, SKU or status, and create or cancel orders for sales made in Sonia's chat. Every request is signed with the connection secret.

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

= 0.3.0 =
* Sends each product's short description, visible attributes (the "Additional information" table), brand and tags to Sonia, so Sonia can answer customers' technical questions (water resistance, battery, compatibility, materials).

= 0.2.3 =
* Works with All In One WP Security (AIOS) out of the box: the plugin's own signed REST route is added to AIOS's allowed REST routes, so "Disallow unauthorized REST requests" no longer blocks Sonia.

= 0.2.2 =
* Orders created from Sonia show "Sonia" as their origin in the WooCommerce orders list.

= 0.2.1 =
* The WhatsApp button and the sync follow the settings sent by Sonia; the plugin no longer checks the plan itself.
* Clearer description of the data sent to Sonia.

= 0.2.0 =
* Products, stock and orders sync with Sonia.
* Sonia can update stock, products and orders, and create orders for chat sales.
* Shipping tracking from Sonia on orders, My Account and the completed order email.
* El Salvador department and municipality fields at checkout.
* List of updates that did not reach Sonia, with a retry button.

= 0.1.0 =
* Connect a WooCommerce store to a Sonia team.
* WhatsApp chat button set up from Sonia.
