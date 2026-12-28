# CHANGELOG

# 2.0.0 - 2026-12-28

- Breaking : requires Contao `^5.7.4`, Isotope `^3.0` and PHP `^8.3` (1.x stays available for older websites)
- Breaking : `$GLOBALS['ISO_CART_BE_HOOKS']` hooks replaced by the `CartLabelEvent` and `CartCurrentStepEvent` Symfony events (see `docs/EVENTS.md`)
- Breaking : `paying` and `addressFilling` steps removed, Isotope 3 has no draft order anymore
- Feat : details show billing / shipping addresses and chosen shipping / payment methods (checkout info no longer exists in Isotope 3)
- Feat : bundle uses the modern Symfony / Contao structure (`config/`, `contao/`, Twig template, autowired services)
- Fix : "Store" column showed a shop configuration looked up by store ID; it now shows the cart's configuration name and store ID
- Fix : gross and net price columns were swapped
- Fix : cart item names and SKUs were not escaped
- Fix : member column crashed when the member was deleted
- Fix : Isotope's back end permission filters (shop configurations, member groups) now also apply to carts

# 1.1.2 - 2025-03-17

- Feat : adding column `store_id` in list

# 1.1.1 - 2025-01-15

- Fix : wrong value used to test if a cart is linked to a member or not (thank you @lukasbableck)
- Fix : missing english translation (thank you @lukasbableck)
- Feat : adding german translation (thank you @lukasbableck)

# 1.1 - 2024-12-12

- Ability to delete carts in BE

# 1.0 - 2024-10-17

- Display carts in BE