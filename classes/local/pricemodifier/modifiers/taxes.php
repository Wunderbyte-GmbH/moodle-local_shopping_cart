<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * The cartstore class handles the in and out of the cache.
 *
 * @package local_shopping_cart
 * @author Georg Maißer
 * @copyright 2024 Wunderbyte GmbH
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_shopping_cart\local\pricemodifier\modifiers;

use dml_exception;
use coding_exception;
use context_system;
use local_shopping_cart\local\cartstore;
use local_shopping_cart\local\seller_tax;
use local_shopping_cart\local\checkout_process\items_helper\vatnumberhelper;
use local_shopping_cart\local\pricemodifier\modifier_base;
use local_shopping_cart\local\vatnrchecker;
use local_shopping_cart\shopping_cart;
use local_shopping_cart\taxcategories;

/**
 * Class taxes
 *
 * @author Georg Maißer
 * @copyright 2024 Wunderbyte GmbH
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class taxes extends modifier_base {
    /**
     * The id is nedessary for the hierarchie of modifiers.
     * @var int
     */
    public static $id = LOCAL_SHOPPING_CART_PRICEMOD_TAXES;

    /**
     * Applies the given price modifiers on the cached data.
     * @param array $data
     * @return array
     * @throws dml_exception
     * @throws coding_exception
     */
    public static function apply(array &$data): array {

        $taxesenabled = get_config('local_shopping_cart', 'enabletax') == 1;
        if ($taxesenabled) {
            $taxcategories = taxcategories::from_raw_string(
                get_config('local_shopping_cart', 'defaulttaxcategory'),
                get_config('local_shopping_cart', 'taxcategories')
            );
            self::update_item_price_data($data['items'], $data['userid'], $taxcategories);
            $data['price'] = shopping_cart::calculate_total_price($data["items"]);
            $data['price_net'] = shopping_cart::calculate_total_price($data["items"], true);
            $data['initialtotal'] = $data['price'];
            $data['initialtotal_net'] = $data['price_net'];

            // The initial total is the amount before any coupon, as without taxes.
            $undiscounted = [];
            foreach ($data['items'] as $key => $item) {
                if (!empty($item['coupondiscount']) && isset($item['originalprice'])) {
                    $item['price'] = $item['originalprice'];
                    $undiscounted[$key] = $item;
                }
            }
            if (!empty($undiscounted)) {
                self::update_item_price_data($undiscounted, $data['userid'], $taxcategories);
                $initialitems = array_replace($data['items'], $undiscounted);
                $data['initialtotal'] = shopping_cart::calculate_total_price($initialitems);
                $data['initialtotal_net'] = shopping_cart::calculate_total_price($initialitems, true);
            }
        }

        $data['taxesenabled'] = $taxesenabled;

        return $data;
    }

    /**
     * Enriches the cart item with tax information if given
     *
     * @param array $items array of cart items
     * @param int $userid
     * @param taxcategories|null $taxcategories
     * @return array
     */
    public static function update_item_price_data(
        array &$items,
        int $userid,
        ?taxcategories $taxcategories
    ): array {

        $cartstore = cartstore::instance($userid);
        $countrycode = $cartstore->get_countrycode();
        // On a marketplace the seller of the cart is the seller of the sale and is taxed by its own profile (#2635).
        $sellerprofile = $taxcategories ? seller_tax::profile_for_cart($cartstore) : null;
        foreach ($items as $key => $item) {
            if ($taxcategories) {
                if ($sellerprofile !== null) {
                    [$taxpercent, $zerorated] = seller_tax::rate(
                        $sellerprofile,
                        $item['taxcategory'] ?? null,
                        (string)$countrycode,
                        (bool)$cartstore->has_vatnr_data(),
                        $taxcategories
                    );
                } else {
                    $taxpercent = $taxcategories->tax_for_category($item['taxcategory'], $countrycode);
                    // A validated foreign VAT registration zero-rates the sale: EU
                    // cross-border B2B (reverse charge) and GB B2B (export, GH-199).
                    // The check-free non-European selection never reaches this branch:
                    // its tax country is the billing-address country (see
                    // cartstore::get_countrycode), so the tax matrix stays authoritative.
                    $zerorated = $cartstore->has_vatnr_data() && !vatnrchecker::is_own_country((string)$countrycode)
                        && (vatnumberhelper::is_european_region($countrycode)
                            || vatnumberhelper::get_vat_region($countrycode) === 'gb');
                }
                if ($taxpercent >= 0) {
                    $itemisnet = get_config('local_shopping_cart', 'itempriceisnet');
                    if ($itemisnet) {
                        $netprice = $items[$key]['price']; // Price is now considered a net price.
                        if ($zerorated) {
                            // No taxes added to net.
                            $grossprice = $netprice;
                            $taxpercent = 0;
                        } else if ($item['area'] == "rebookitem") {
                            // In rebooking, price is already gross.
                            $grossprice = $items[$key]['price'];
                            $netprice = round($grossprice / (1 + $taxpercent), 2);
                        } else {
                            $grossprice = round($netprice * (1 + $taxpercent), 2);
                        }
                        $items[$key]['price_net'] = $netprice;
                        // Always use gross price in "price".
                        $items[$key]['price'] = $grossprice; // Set back formatted price.
                        // Add tax to price (= gross price).
                        $items[$key]['price_gross'] = $grossprice;
                        // And net tax info.
                        $items[$key]['tax'] = $grossprice - $netprice;
                    } else {
                        $netprice = round($items[$key]['price'] / (1 + $taxpercent), 2);
                        if ($zerorated) {
                            $grossprice = $netprice;
                            $taxpercent = 0;
                        } else {
                            $grossprice = $items[$key]['price'];
                        }

                        $items[$key]['price_net'] = $netprice;
                        $items[$key]['price'] = $grossprice; // Set back formatted price.
                        // Add tax to price (= gross price).
                        $items[$key]['price_gross'] = $grossprice;
                        // And net tax info.
                        $items[$key]['tax'] = $grossprice - $netprice;
                    }
                    $items[$key]['taxpercentage_visual'] = round($taxpercent * 100, 2);
                    $items[$key]['taxpercentage'] = round($taxpercent, 2);
                } else {
                    throw new coding_exception("Tax percent cannot be negative: $taxpercent");
                }
            }
        }
        return $items;
    }
}
