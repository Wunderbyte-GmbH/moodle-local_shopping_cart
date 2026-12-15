[Back to user documentation](README.md)

# Cashier's desk (cashier.php)

At the cashier's desk (`/local/shopping_cart/cashier.php`, capability `local/shopping_cart:cashier`) a cashier selects a user, puts items into the cart of this user and takes the payment.

## Title line

After a user was selected, the blue title line shows the full name of the user (in the "Full name format" of the site) and the e-mail address below it.

## The items a cashier can sell: "Add text for cashier section"

The list of the items a cashier can put into the cart comes from the setting **Add text for cashier section** (`local_shopping_cart | additonalcashiersection`, Site administration > Plugins > Local plugins > Shopping Cart). Its value is shown in the tab with the cart, after a user was selected.

The list is made by a **shortcode** (plugin `filter_shortcodes`), which the plugin that sells the items provides, e.g. `[allbookingoptions ...]` or `[courselist ...]` of the Booking module. Text and HTML can be added around it.

- **Default:** `[allbookingoptions search=1 sort=1 filter=1 all=1]`, the list of all booking options with search, sorting and filters.
- **Invalid value:** the value has to contain at least one shortcode that is known on the site. If it does not (an empty value, text only, a mistyped shortcode or the shortcode of a plugin that is not installed), the cashier's desk shows the default instead, and a warning above it says that the value of the setting is invalid, with a link to the setting. This also holds for sites that still have the former default `..` stored.
- A value is accepted as soon as one of its shortcodes is known.
- Only one warning is shown at a time: missing plugin first, then the filter that is not enabled, then the invalid value.
- **Plugin `filter_shortcodes` installed, but not enabled:** the shortcode is shown as text instead of the list. A warning above it says that the filter is not enabled. Users who can change the site configuration also get a link to Site administration > Plugins > Filters > Manage filters, where the filter "Shortcodes" has to be set to **On**. "Off, but available" is not enough: the cashier's desk is no course, so the filter has to be on for the whole site.
- **Plugin `filter_shortcodes` not installed:** no shortcode is turned into a list and no value can be checked, so the value is shown as it is. A warning above it says that the plugin is missing. Users who can change the site configuration (`moodle/site:config`) also get a link to the plugin at https://marketplace.moodle.com/plugins/filter_shortcodes to install it.
