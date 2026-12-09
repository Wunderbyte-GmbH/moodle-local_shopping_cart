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

use core_payment\account;
use local_shopping_cart\hook\booking_fee_allowed;
use local_shopping_cart\hook\context_costcenter;
use local_shopping_cart\hook\fixed_item_costcenter;
use local_shopping_cart\hook\fixed_item_paymentaccount;
use local_shopping_cart\hook\seller_display_name;
use local_shopping_cart\hook\validate_item_paymentaccount;

/**
 * The payment account of an item as seller key: reading, validation and the seller hooks.
 *
 * @package    local_shopping_cart
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class seller_account {
    /**
     * Returns the payment account stored explicitly for an item, or null.
     *
     * @param string $component Component of the item.
     * @param string $area Area of the item.
     * @param int $itemid Id of the item.
     * @return int|null
     */
    public static function get_item_paymentaccountid(string $component, string $area, int $itemid): ?int {
        global $DB;
        $json = $DB->get_field(
            'local_shopping_cart_iteminfo',
            'json',
            ['itemid' => $itemid, 'componentname' => $component, 'area' => $area]
        );
        $data = $json ? json_decode($json) : null;
        $paymentaccountid = (int)($data->paymentaccountid ?? 0);
        return $paymentaccountid > 0 ? $paymentaccountid : null;
    }

    /**
     * Payment account an item is sold through: the fixed account of its seller, else the one stored for it.
     *
     * The fixed account wins, so an item is paid to its seller however it was created (form, import, duplicate,
     * restore), even if no or another account was stored for it (#2633).
     *
     * @param string $component Component of the item.
     * @param string $area Area of the item.
     * @param int $itemid Id of the item.
     * @return int|null
     */
    public static function item_paymentaccountid(string $component, string $area, int $itemid): ?int {
        return self::fixed_paymentaccountid($component, $area, $itemid, null)
            ?? self::get_item_paymentaccountid($component, $area, $itemid);
    }

    /**
     * Payment account a sold item's ledger row belongs to (seller of the sale, read by e.g. a marketplace).
     *
     * A gateway payment of the cart wins: its account is where the money went. Without one (cashier, credits)
     * the item's own payment account is used. Items the cart creates itself carry no seller account.
     *
     * @param \stdClass $record Ledger record with itemid, componentname, area and identifier.
     * @return int|null
     */
    public static function ledger_paymentaccountid(\stdClass $record): ?int {
        global $DB;
        $component = (string)($record->componentname ?? '');
        if (empty($record->itemid) || $component === '' || $component === 'local_shopping_cart') {
            return null;
        }
        if (!empty($record->identifier)) {
            $payments = $DB->get_records(
                'payments',
                ['component' => 'local_shopping_cart', 'itemid' => (int)$record->identifier],
                'id DESC',
                'id, accountid',
                0,
                1
            );
            $payment = reset($payments);
            if ($payment && (int)$payment->accountid > 0) {
                return (int)$payment->accountid;
            }
        }
        return self::item_paymentaccountid($component, (string)($record->area ?? ''), (int)$record->itemid);
    }

    /**
     * Payment account a cart is paid through: the account of its seller items.
     *
     * Items the cart creates itself (booking fee, rebooking credit…, component local_shopping_cart) carry no
     * seller account and are skipped. With "allow different payment account" the accounts are validated and must
     * be the same; with "require a payment account per item" every seller item needs one. Without any seller
     * account the default payment account is used.
     *
     * @param array $items Cart items with componentname, area, itemid and itemname.
     * @return int
     * @throws \moodle_exception If an account is missing, invalid or the cart mixes sellers.
     */
    public static function cart_paymentaccountid(array $items): int {
        $choose = (bool)get_config('local_shopping_cart', 'allowchooseaccount');
        $required = $choose && (bool)get_config('local_shopping_cart', 'requireitemaccount');

        $accountid = null;
        foreach ($items as $item) {
            $item = (array)$item;
            $component = (string)($item['componentname'] ?? '');
            if ($component === 'local_shopping_cart') {
                continue;
            }
            $area = (string)($item['area'] ?? '');
            $itemid = (int)($item['itemid'] ?? 0);
            $itemaccountid = self::item_paymentaccountid($component, $area, $itemid);
            if ($itemaccountid === null) {
                if ($required) {
                    throw new \moodle_exception('error:nopaymentaccount', 'local_shopping_cart', '', $item['itemname'] ?? '');
                }
                continue;
            }
            if ($choose) {
                if (!self::is_valid($itemaccountid, $component, $area, $itemid)) {
                    throw new \moodle_exception('error:nopaymentaccount', 'local_shopping_cart', '', $item['itemname'] ?? '');
                }
                if ($accountid !== null && $accountid !== $itemaccountid) {
                    throw new \moodle_exception('error:paymentaccountsdonotmatch', 'local_shopping_cart');
                }
            }
            $accountid ??= $itemaccountid;
        }
        return $accountid ?? (int)(get_config('local_shopping_cart', 'accountid') ?: 1);
    }

    /**
     * Whether an item may be paid through a payment account.
     *
     * The account must exist, be enabled and not archived; callbacks of validate_item_paymentaccount can refuse it.
     *
     * @param int $paymentaccountid
     * @param string $component Component of the item.
     * @param string $area Area of the item.
     * @param int $itemid Id of the item.
     * @return bool
     */
    public static function is_valid(int $paymentaccountid, string $component, string $area, int $itemid): bool {
        $account = account::get_record(['id' => $paymentaccountid]);
        if (!$account || !$account->get('enabled') || $account->get('archived')) {
            return false;
        }
        $hook = new validate_item_paymentaccount($paymentaccountid, $component, $area, $itemid);
        \core\di::get(\core\hook\manager::class)->dispatch($hook);
        return $hook->is_valid();
    }

    /**
     * Name of the seller behind a payment account, or null.
     *
     * @param int $paymentaccountid
     * @return string|null
     */
    public static function seller_name(int $paymentaccountid): ?string {
        $hook = new seller_display_name($paymentaccountid);
        \core\di::get(\core\hook\manager::class)->dispatch($hook);
        return $hook->get_name();
    }

    /**
     * Payment account an item must use, or null if it can be chosen.
     *
     * @param string $component Component of the item.
     * @param string $area Area of the item.
     * @param int $itemid Id of the item, 0 for a new item.
     * @param \context|null $context Context of the item, if known.
     * @return int|null
     */
    public static function fixed_paymentaccountid(string $component, string $area, int $itemid, ?\context $context): ?int {
        $hook = new fixed_item_paymentaccount($component, $area, $itemid, $context);
        \core\di::get(\core\hook\manager::class)->dispatch($hook);
        return $hook->get_paymentaccountid();
    }

    /**
     * Cost center an item must use (e.g. the provider's), or null to keep the component's cost center.
     *
     * @param string $component Component of the item.
     * @param string $area Area of the item.
     * @param int $itemid Id of the item.
     * @return string|null
     */
    public static function fixed_costcenter(string $component, string $area, int $itemid): ?string {
        $hook = new fixed_item_costcenter($component, $area, $itemid);
        \core\di::get(\core\hook\manager::class)->dispatch($hook);
        return $hook->get_costcenter();
    }

    /**
     * Cost center (seller) of a context, e.g. of a provider course, or null if the context has no seller.
     *
     * @param \context $context
     * @return string|null
     */
    public static function costcenter_for_context(\context $context): ?string {
        $hook = new context_costcenter($context);
        \core\di::get(\core\hook\manager::class)->dispatch($hook);
        return $hook->get_costcenter();
    }

    /**
     * Whether the booking fee may be added to a cart paid through a payment account.
     *
     * @param int $paymentaccountid
     * @return bool
     */
    public static function booking_fee_allowed(int $paymentaccountid): bool {
        $hook = new booking_fee_allowed($paymentaccountid);
        \core\di::get(\core\hook\manager::class)->dispatch($hook);
        return $hook->is_allowed();
    }
}
