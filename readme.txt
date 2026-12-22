=== Soniapp for WooCommerce ===
Contributors: xaviigna
Tags: whatsapp, woocommerce, chat, instagram, inbox
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.5.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Connect WooCommerce to Soniapp, the WhatsApp and Instagram inbox: sync products and orders and add a WhatsApp chat button.

== Description ==

Soniapp is a shared WhatsApp and Instagram inbox for online stores. This plugin links your WooCommerce store to your Soniapp team in one click, without API keys. It requires a Soniapp account at https://soniapp.com.

Once connected:

* A floating WhatsApp button appears on your store, with the number, colour, position and greeting you choose in Soniapp.
* On product pages the button can mention the product the customer is looking at.
* On the order received page the button can mention the order number, so you know right away which order the customer is asking about.
* Products, stock and orders stay in sync with Soniapp, so your inbox knows what each customer bought.
* Shipping labels created in Soniapp add the tracking number to the WooCommerce order, the customer's account page and the completed order email.
* For El Salvador, the checkout asks for the department and municipality with the official lists.

The button is pure HTML and CSS: no JavaScript, no external files, no layout shift, hidden when printing, and it respects the safe area on phones.

Requires WooCommerce 7.0 or newer. Compatible with High-Performance Order Storage and the cart and checkout blocks.

== External services ==

This plugin requires a Soniapp account (https://soniapp.com) and connects to Soniapp's service at app.soniapp.com. Soniapp is run by Soniapp. The store features (sync, WhatsApp button settings, shipping tracking) run on Soniapp's service.

What is sent, and when:

* When you click "Connect to Soniapp": a window opens on app.soniapp.com with your site URL, site name, the address of this plugin's connection endpoint, a one-time code and the address of this settings page.
* When you confirm in Soniapp: Soniapp sends a connection id and a secret to your site. Your site replies with the site name, store currency, WooCommerce version, WordPress version and plugin version.
* When you test or remove the connection, and once a day: your site asks Soniapp for the WhatsApp button settings. The request carries only its type.
* While connected, whenever they change: your published products (name, description, short description, visible attributes, brand, tags, SKU, categories, image URLs, prices, stock), stock changes, and orders (number, status, totals, items, payment method title, customer note, and the customer's billing and shipping name, company, email, phone and address). Soniapp uses them to show your catalogue and orders in your inbox and to create shipping labels. They are sent in the background through WooCommerce's Action Scheduler.
* While connected, when Soniapp asks: Soniapp can read pages of your products and orders, add a shipping tracking number to an order, mark an order completed or cancelled, adjust stock, update a product's name, description, prices, SKU or status, and create or cancel orders for sales made in Soniapp's chat. Every request is signed with the connection secret.

No data is sent before you click "Connect to Soniapp", and nothing is sent after you disconnect. The plugin does not track visitors and sends no analytics.

* Terms of use: https://soniapp.com/terminos
* Privacy policy: https://soniapp.com/privacidad

The WhatsApp button links to wa.me, run by WhatsApp LLC. Nothing is sent to WhatsApp until a visitor clicks the button. WhatsApp terms: https://www.whatsapp.com/legal/terms-of-service and privacy policy: https://www.whatsapp.com/legal/privacy-policy

== Installation ==

1. Install and activate WooCommerce.
2. Install and activate Soniapp for WooCommerce.
3. Go to WooCommerce > Soniapp and click "Connect to Soniapp".
4. In the Soniapp window, sign in, pick your team and confirm. The settings page updates on its own.
5. Set up the WhatsApp button from Integrations in Soniapp.

== Frequently Asked Questions ==

= Do I need a Soniapp account? =

Yes. You can create one at https://soniapp.com.

= Do I need WooCommerce REST API keys? =

No. The plugin uses its own signed connection, with a secret that only your store and Soniapp know.

= How do I change the WhatsApp button? =

From Integrations in Soniapp. Changes reach your store right away.

= How do I disconnect? =

Go to WooCommerce > Soniapp and click "Disconnect". Your store forgets the connection even if Soniapp cannot be reached.

== Changelog ==

= 0.5.2 =
* Orders send their fees, tax total and whether prices include tax, so Soniapp's invoice always adds up to the order total after fees or edits.

= 0.5.1 =
* Orders send their last modified date, so Soniapp keeps Open Factura's «Por facturar» list in the right order when an order changes.

= 0.5.0 =
* Orders send the buyer's invoice request to Soniapp: consumidor final or crédito fiscal, with the fiscal data saved by the store's El Salvador checkout fields plugin.
* Orders invoiced by Facturo send the issued DTE (número de control, código de generación) so Soniapp does not invoice them twice.

= 0.4.3 =
* Soniapp can correct an order's shipping address. The change is saved on the order with a note.
* Editing an order's address in the admin now also updates the saved El Salvador department and municipality, so Soniapp gets the corrected place.

= 0.4.2 =
* Sends each product's stock status, so products marked "Out of stock" without stock management show as sold out in Soniapp.
* Sends each product's page link, so Soniapp can share the exact product page with customers.

= 0.4.1 =
* Test connection now also checks that Soniapp can reach your store, and says so when a security plugin, firewall or CDN blocks it.
* Warns on the Dashboard, Plugins and Sonia pages when Soniapp has not reached the store for two days.
* The plugin's own signed routes keep working when another plugin disables the REST API for visitors.

= 0.4.0 =
* Renamed to Soniapp for WooCommerce (slug soniapp-for-woocommerce). Settings, hooks, stored data and the REST route now use the soniapp prefix. Activating it on a store that ran the previous plugin keeps the existing connection and deactivates the previous plugin.

= 0.3.0 =
* Sends each product's short description, visible attributes (the "Additional information" table), brand and tags to Soniapp, so Soniapp can answer customers' technical questions (water resistance, battery, compatibility, materials).

= 0.2.3 =
* Works with All In One WP Security (AIOS) out of the box: the plugin's own signed REST route is added to AIOS's allowed REST routes, so "Disallow unauthorized REST requests" no longer blocks Soniapp.

= 0.2.2 =
* Orders created from Soniapp show "Soniapp" as their origin in the WooCommerce orders list.

= 0.2.1 =
* The WhatsApp button and the sync follow the settings sent by Soniapp; the plugin no longer checks the plan itself.
* Clearer description of the data sent to Soniapp.

= 0.2.0 =
* Products, stock and orders sync with Soniapp.
* Soniapp can update stock, products and orders, and create orders for chat sales.
* Shipping tracking from Soniapp on orders, My Account and the completed order email.
* El Salvador department and municipality fields at checkout.
* List of updates that did not reach Soniapp, with a retry button.

= 0.1.0 =
* Connect a WooCommerce store to a Soniapp team.
* WhatsApp chat button set up from Soniapp.
