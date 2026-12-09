<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_shopping_cart\local;

use local_shopping_cart\shopping_cart_history;
use moodle_exception;

/**
 * Names a cart for the payment gateway, e.g. in Stripe Checkout, from the items of the cart.
 *
 * @package    local_shopping_cart
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class purchase_name {
    /** @var string[] Cart areas of fees and credits, named only if nothing else is in the cart. */
    private const FEE_AREAS = ['bookingfee', 'rebookingfee', 'rebookingcredit'];

    /**
     * Answers the purchase_description hook of paygw_stripe for carts (#2905).
     *
     * @param \paygw_stripe\hook\purchase_description $hook
     */
    public static function stripe_purchase_description(\paygw_stripe\hook\purchase_description $hook): void {
        if ($hook->component !== 'local_shopping_cart') {
            return;
        }
        try {
            // The same cart that get_payable() charges for this identifier.
            $cart = shopping_cart_history::fetch_data_from_schistory_cache((string)$hook->itemid);
        } catch (moodle_exception $e) {
            return;
        }
        $name = self::from_items($cart['items'] ?? []);
        if ($name !== null) {
            $hook->set_description($name);
        }
    }

    /**
     * Name of a cart: the first sold item, and how many more follow. Fees count only if nothing else is in the cart.
     *
     * @param array $items Cart items with itemname and componentname.
     * @return string|null Plain text, or null if no item has a name.
     */
    public static function from_items(array $items): ?string {
        $sold = [];
        $fees = [];
        foreach ($items as $item) {
            $item = (array)$item;
            $name = trim(strip_tags(format_string((string)($item['itemname'] ?? ''), true, [
                'context' => \context_system::instance(),
            ])));
            if ($name === '') {
                continue;
            }
            if (
                ($item['componentname'] ?? '') === 'local_shopping_cart'
                && in_array((string)($item['area'] ?? ''), self::FEE_AREAS, true)
            ) {
                $fees[] = $name;
            } else {
                $sold[] = $name;
            }
        }
        $names = $sold ?: $fees;
        if (!$names) {
            return null;
        }
        if (count($names) === 1) {
            return $names[0];
        }
        return get_string('purchasenamemore', 'local_shopping_cart', (object)[
            'name' => $names[0],
            'more' => count($names) - 1,
        ]);
    }
}
