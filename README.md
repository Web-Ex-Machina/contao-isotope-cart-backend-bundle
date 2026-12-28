# README

This Contao Bundle add the ability to see & delete Isotope's carts in back-end.

## Requirements

Version | Contao | Isotope | PHP
--- | --- | --- | ---
2.x | ^5.7.4 | ^3.0 | ^8.3
1.x | ^4.9 | ^2.7 | ^7.4 \|\| ^8.0

1.x stays available for older websites : `composer require webexmachina/contao-isotope-cart-backend-bundle:^1.1`.

## Usage

The "Carts" module is added to the Isotope back end menu, right after "Orders". Give back end users access to it like any other module.

For each cart, it displays its member, total, store, current checkout step and last action. The details button shows the cart items, addresses and chosen shipping / payment methods.

Checkout steps detected (Isotope 3 only creates the order once the customer confirms it, the cart is then deleted) :

Step | Condition
--- | ---
Website surfing | No billing address yet
Shipment method selection | Billing address set
Payment method selection | Shipping method set
Checkout info | Payment method set

## Extending

See [docs/EVENTS.md](docs/EVENTS.md).
