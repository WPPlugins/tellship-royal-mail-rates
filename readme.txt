=== TellShip Rates for Royal Mail ===
Contributors: tellship
Tags: woocommerce, shipping, royal mail, shipping rates, checkout
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Royal Mail's published prices at WooCommerce checkout, for parcels and letters sent within the United Kingdom.

== Description ==

TellShip Rates for Royal Mail shows each shopper what Royal Mail's published prices charge for their cart. The prices are calculated from Royal Mail's own published price list, so there is no Royal Mail account to request and no credentials to enter.

It prices parcels and letters sent from the United Kingdom to the United Kingdom, and nothing else. A shopper in another country gets your flat rate, or nothing from this plugin if you set none.

**How a cart is priced**

Royal Mail prices by size as well as weight: Letter, Large Letter, Small Parcel, Medium Parcel. So the plugin needs the weight and the three sides of your products.

With no box in use, a cart is priced as one parcel. One item is priced at its own size. Several items are priced as one stack: the longest side of any of them, by the longest second side, by all their shortest sides added up.

A product with no size in your store is taken to have the sides of the format you choose for such products: Small Parcel (45 x 35 x 16 cm) unless you choose another. A product with no weight in your store adds nothing to the cart's weight, so give your products their weights.

With no box in use, a cart over 20 kg, or one whose stack is over 61 x 46 x 46 cm, is not priced: the shopper gets your flat rate, or nothing from this plugin if you set none. With a box in use, a cart too heavy for one box is split over several, and each parcel is priced. If any product in the cart has no size, the whole cart is packed by weight alone, and the price can then be too low.

**Tax**

Royal Mail's prices for Tracked 48, Tracked 24 and their Signature versions already include VAT. If your store charges tax on shipping, the plugin hands WooCommerce each of these as its cost and the VAT inside it, so the shopper pays Royal Mail's price and the VAT shows as VAT, and is not added again. The other services (2nd Class, 1st Class, Signed For and Special Delivery) have no VAT in their prices, so your store's own shipping tax settings add tax to them, as for any shipping method. Your flat rate is what the shopper pays, VAT included. With taxes switched off in your store, the shopper pays Royal Mail's price.

**What it does not do**

It prices shipping. It does not print labels, book collections or track parcels. Prices are Royal Mail's published ones, not those of an account you may hold.

TellShip is not affiliated with, endorsed by or sponsored by Royal Mail. Royal Mail is a trade mark of Royal Mail Group Limited.

== External services ==

This plugin is an interface to TellShip's rate service, and does not price anything without it. The service holds Royal Mail's published price list and calculates every price.

**The service:** TellShip rate service, at `https://rm-ratecard.tellship.com`, run by TellShip.

**Nothing is sent before you connect your store.** Nothing is sent when the plugin is installed or activated. The first call is made only when you click "Connect to TellShip". Until then no shopper is offered a rate by this plugin and no request leaves your site.

**When the plugin contacts the service after that, and what it sends:**

* When you click "Connect to TellShip": a request to register the store. Nothing about the store is sent with it. The service answers with a store id and a secret, which the plugin keeps in your site's options and sends with every later request.
* Right after connecting, and when you open or save the plugin's settings: your settings. These are the country and postcode you ship from (taken from your store's address the first time), the services you switched on and their names, your percentages, rounding, free-shipping threshold and flat rate.
* Each time a price is needed, at checkout, on the Test rates and Services & pricing screens and in the health check: the destination postcode and country, the total weight, the order value and, when no products are sent, the parcel's three sides if they are known.
* When you save your packaging, and each time a price is needed while a box is in use: your boxes, usual box, packing rules and spare room.
* While a box is in use, each time a price is needed at checkout: for each product in the cart, its id, SKU, name, quantity, weight and dimensions.
* When you paste a licence key: the key is sent with each request, in a header, so the service can check your plan. A store with no key sends the header empty.

Every request names the plugin and its version as its sender (`TellShipRoyalMailRates/0.1.0`). Your site's address and your WordPress version are not in it.

The plugin sends no shopper names, street addresses, email addresses, phone numbers or payment details.

The service's terms: [https://tellship.com/apps/tellship-royal-mail-rates/terms](https://tellship.com/apps/tellship-royal-mail-rates/terms)
The service's privacy policy: [https://tellship.com/apps/tellship-royal-mail-rates/privacy](https://tellship.com/apps/tellship-royal-mail-rates/privacy)

**Plans.** The service is free for 100 quotes a day. A quote is one price lookup for a cart. Paid plans allow more quotes a day and are sold through Freemius at [tellship.com](https://tellship.com/apps/tellship-royal-mail-rates#plans); the plugin itself contains no payment code and no locked features. Past your daily limit, shoppers get your flat rate until the next day, or nothing from this plugin if you set none.

== Installation ==

1. Install and activate the plugin. WooCommerce must be active.
2. Set your store's country, postcode and currency under WooCommerce > Settings > General: United Kingdom, your postcode, and pounds sterling.
3. Connect your store to TellShip. Nothing is sent to the rate service before you do.
4. Add the "TellShip Rates for Royal Mail" method to a shipping zone that covers the United Kingdom, under WooCommerce > Settings > Shipping.

== Frequently Asked Questions ==

= Do I need a Royal Mail account or API key? =

No. Prices are calculated from Royal Mail's published prices.

= Are the prices with or without VAT? =

It depends on the service. Royal Mail's prices for Tracked 48, Tracked 24 and their Signature versions include VAT. If your store charges tax on shipping, the plugin hands WooCommerce each of these as its cost and the VAT inside it, so the shopper pays Royal Mail's price and no more, and the VAT inside it is shown as VAT, not added again. The other services (2nd Class, 1st Class, Signed For and Special Delivery) are VAT-exempt at Royal Mail, so your store's own shipping tax settings add tax on top of their prices, as for any shipping method. Your flat rate is what the shopper pays, VAT included. With taxes switched off in your store, the shopper pays Royal Mail's price for every service.

= Why is a cart not priced? =

With no box in use, a cart is priced as one parcel. Over 20 kg, or stacked over 61 x 46 x 46 cm, Royal Mail's price guide has no price for it, and the shopper gets your flat rate or nothing.

= What happens if the rate service cannot be reached? =

Shoppers are offered the flat rate you set. If you set none, the plugin offers nothing and your other shipping methods are used. It never makes up a price.

= Is it free? =

Yes, for up to 100 quotes a day. Paid plans raise that limit.

= What is removed when I delete the plugin? =

Its saved store id and secret, your licence key, its remembered settings and your choice of format are removed from your site.

== Screenshots ==

1. Overview: whether the store is live at checkout, what shoppers got today, and the setup checks.
2. Services and pricing: the services you offer, their names, your percentages, rounding, free shipping and flat rate, with a preview of the checkout.
3. Packaging: your boxes, each with its Royal Mail size, your usual box and your packing rules.
4. Test rates: the prices for a postcode and a parcel, and the box it is packed in.
5. Rate log: every quote, with what was asked and what came back.
6. Checkout: the Royal Mail services a shopper in the United Kingdom is offered.

== Changelog ==

= 0.1.0 =
* First version: Royal Mail's published prices at checkout for parcels and letters sent within the United Kingdom.
