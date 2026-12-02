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
 * @copyright 2026 Wunderbyte GmbH
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_shopping_cart\local\pricemodifier\modifiers;

use local_shopping_cart\local\pricemodifier\modifier_base;
use local_shopping_cart\shopping_cart;

/**
 * Coupon price modifier.
 */
abstract class coupon extends modifier_base {
    /**
     * The id is necessary for the hierarchy of modifiers.
     * @var int
     */
    public static $id = LOCAL_SHOPPING_CART_PRICEMOD_COUPON;

    /**
     * Applies coupon discounts on the cached data.
     *
     * @param array $data
     * @return array
     */
    public static function apply(array &$data): array {
        global $DB;
        $items = $data['items'] ?? [];

        // Reset coupon discounts if coupon is not active or disabled.
        if (empty($data['coupon']) || !get_config('local_shopping_cart', 'couponenabled')) {
            self::reset_coupon_discounts($items);
            $data['items'] = $items;
            $data['coupondiscount'] = 0;
            return $data;
        }

        $percent = (float) ($data['couponpercent'] ?? 0);
        $absolute = (float) ($data['couponabsolute'] ?? 0);

        if ($percent <= 0 && $absolute <= 0) {
            self::reset_coupon_discounts($items);
            $data['items'] = $items;
            $data['coupondiscount'] = 0;
            return $data;
        }

        $discountprecision = get_config('local_shopping_cart', 'rounddiscounts') ? 0 : 2;
        $remainingabsolute = $absolute;
        $coupondiscountsum = 0.0;

        $coupontype = $data['coupontype'] ?? '';
        $couponcode = $data['coupon'] ?? '';
        // The cart stores the coupon id, because several sellers can use the same code (#2638).
        $couponid = !empty($data['couponid']) ? (int)$data['couponid'] : null;
        if ($couponid === null && !empty($couponcode)) {
            // Carts from before the coupon id was stored.
            $couponid = $DB->get_field('local_shopping_cart_coupons', 'id', ['coupon' => $couponcode], IGNORE_MULTIPLE) ?: null;
        }
        // A coupon of a seller only discounts items of that seller.
        $couponcostcenter = $couponid
            ? (string)$DB->get_field('local_shopping_cart_coupons', 'costcenter', ['id' => $couponid])
            : '';

        // Preload iteminfo for coupon type filtering.
        $iteminfos = [];
        if (!empty($coupontype) && !empty($couponcode)) {
            foreach ($items as $item) {
                $ikey = ($item['componentname'] ?? '') . '-' . ($item['area'] ?? '') . '-' . ($item['itemid'] ?? '');
                $record = $DB->get_record('local_shopping_cart_iteminfo', [
                    'itemid'        => $item['itemid'] ?? 0,
                    'componentname' => $item['componentname'] ?? '',
                    'area'          => $item['area'] ?? '',
                ], 'json', IGNORE_MISSING);
                $iteminfos[$ikey] = $record ? json_decode($record->json) : null;
            }
        }

        foreach ($items as $key => $item) {
            // The booking fee is independent of coupons: it is never discounted and never
            // takes a share of an absolute coupon.
            if (self::is_bookingfee($item)) {
                continue;
            }

            if ($couponcostcenter !== '' && (string)($item['costcenter'] ?? '') !== $couponcostcenter) {
                $items[$key] = $item;
                continue;
            }
            // Check coupon type eligibility.
            $ikey = ($item['componentname'] ?? '') . '-' . ($item['area'] ?? '') . '-' . ($item['itemid'] ?? '');
            $info = $iteminfos[$ikey] ?? null;
            if ($coupontype === 'couponoptin') {
                $optins = !empty($info->couponoptin) ? explode(',', $info->couponoptin) : [];
                if (!in_array((string)$couponid, $optins)) {
                    $items[$key] = $item;
                    continue;
                }
            } else if ($coupontype === 'couponoptout') {
                $optouts = !empty($info->couponoptout) ? explode(',', $info->couponoptout) : [];
                if (in_array((string)$couponid, $optouts)) {
                    $items[$key] = $item;
                    continue;
                }
            }

            $baseprice = $item['price'] + ($item['coupondiscount'] ?? 0);
            $item['price'] = $baseprice;
            unset($item['coupondiscount']);

            $itemdiscount = 0.0;
            if ($percent > 0) {
                $itemdiscount = round($baseprice * ($percent / 100), $discountprecision);
            } else if ($remainingabsolute > 0) {
                // An absolute coupon is floored, never rounded up: rounding must never give away
                // more than the value of the coupon. What does not fit the precision expires.
                $itemdiscount = self::floor_to_precision(min($baseprice, $remainingabsolute), $discountprecision);
                $remainingabsolute = max(0, $remainingabsolute - $itemdiscount);
            }

            if ($itemdiscount > 0) {
                $item['coupondiscount'] = $itemdiscount;
                $item['originalprice'] = $baseprice;
                $item['price'] = $baseprice - $itemdiscount;
                $coupondiscountsum += $itemdiscount;
            }

            $items[$key] = $item;
        }

        $data['items'] = $items;
        $data['coupondiscount'] = $coupondiscountsum;
        $data['price'] = shopping_cart::calculate_total_price($items);

        return $data;
    }

    /**
     * Floors a value to the given number of decimals.
     *
     * @param float $value
     * @param int $precision
     * @return float
     */
    private static function floor_to_precision(float $value, int $precision): float {
        $factor = 10 ** $precision;
        // Round off the binary representation error first, so that 2.03 does not floor to 2.02.
        return floor(round($value * $factor, 6)) / $factor;
    }

    /**
     * Whether the cart item is the booking fee.
     *
     * @param array $item
     * @return bool
     */
    private static function is_bookingfee(array $item): bool {
        return ($item['componentname'] ?? '') === 'local_shopping_cart'
            && ($item['area'] ?? '') === 'bookingfee';
    }

    /**
     * Reset coupon discounts on items.
     *
     * @param array $items
     * @return void
     */
    private static function reset_coupon_discounts(array &$items): void {
        foreach ($items as $key => $item) {
            if (!empty($item['coupondiscount'])) {
                $item['price'] = $item['price'] + (float) $item['coupondiscount'];
                unset($item['coupondiscount'], $item['originalprice']);
                $items[$key] = $item;
            }
        }
    }
}
