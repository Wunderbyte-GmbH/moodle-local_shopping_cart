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
 * Shopping_cart_credits class for local shopping cart.
 *
 * @package     local_shopping_cart
 * @author      Georg Maißer
 * @copyright   2022 Wunderbyte GmbH <info@wunderbyte.at>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_shopping_cart;

use context_system;
use local_shopping_cart\local\cartstore;
use moodle_exception;
use stdClass;

/**
 * Class shopping_cart_credits.
 *
 * @author      Georg Maißer
 * @copyright   2022 Wunderbyte GmbH <info@wunderbyte.at>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class shopping_cart_credits {
    /**
     * Whether customer credits are disabled (setting disablecredits).
     *
     * Then no credit is created or used; money to be paid back is reported via {@see self::report_refund()}.
     *
     * @return bool
     */
    public static function credits_disabled(): bool {
        return !empty(get_config('local_shopping_cart', 'disablecredits'));
    }

    /**
     * Gives the amount back as credit, or, if credits are disabled, pays it back to the original payment method.
     *
     * @param int $userid User who gets the money back.
     * @param float $amount Amount to give back.
     * @param string $currency
     * @param string $costcenter
     * @param string $reason One of the refund_required::REASON_* constants.
     * @param array $item Item data with componentname/component, area and itemid (for the report).
     * @return float The credit actually granted (0 if credits are disabled).
     */
    public static function credit_or_report_refund(
        int $userid,
        float $amount,
        string $currency,
        string $costcenter,
        string $reason,
        array $item = []
    ): float {
        if ($amount <= 0) {
            return 0.0;
        }
        if (self::credits_disabled()) {
            // Back to the original payment method, or reported to the admins (#2637).
            local\refund_manager::request($userid, $amount, 0, $currency, $costcenter, $reason, $item);
            return 0.0;
        }
        self::add_credit($userid, $amount, $currency, $costcenter);
        return $amount;
    }

    /**
     * Reports money that has to be paid back to a user, because credits are disabled.
     *
     * Triggers the event refund_required and notifies the site admins.
     *
     * @param int $userid
     * @param float $amount
     * @param string $currency
     * @param string $costcenter
     * @param string $reason One of the refund_required::REASON_* constants.
     * @param array $item Item data with componentname/component, area and itemid.
     */
    public static function report_refund(
        int $userid,
        float $amount,
        string $currency,
        string $costcenter,
        string $reason,
        array $item = []
    ): void {
        $event = event\refund_required::create([
            'context' => context_system::instance(),
            'relateduserid' => $userid,
            'other' => [
                'amount' => round($amount, 2),
                'currency' => $currency,
                'costcenter' => $costcenter,
                'reason' => $reason,
                'component' => (string)($item['componentname'] ?? $item['component'] ?? ''),
                'area' => (string)($item['area'] ?? ''),
                'itemid' => (int)($item['itemid'] ?? 0),
            ],
        ]);
        $event->trigger();

        $text = $event->get_description();
        foreach (get_admins() as $admin) {
            $message = new \core\message\message();
            $message->component = 'local_shopping_cart';
            $message->name = 'refundrequired';
            $message->userfrom = \core_user::get_noreply_user();
            $message->userto = $admin;
            $message->subject = get_string('refund_required', 'local_shopping_cart');
            $message->fullmessage = $text;
            $message->fullmessageformat = FORMAT_PLAIN;
            $message->fullmessagehtml = '';
            $message->smallmessage = $text;
            $message->notification = 1;
            message_send($message);
        }
    }

    /**
     * Returns the current balance of the given user.
     *
     * @param int $userid
     * @param string $costcenter
     * @param bool $withempty
     * @return array
     */
    public static function get_balance(int $userid, string $costcenter = '', $withempty = true): array {

        global $CFG, $DB;

        // Just in case, we do not find it in credits table.
        $currency = get_config('local_shopping_cart', 'globalcurrency') ?? 'EUR';

        $currencies = self::credits_get_used_currencies($userid);
        if (empty($currencies)) {
            // This means, we have no entries in credits table yet.
            return [0, $currency];
        } else if (count($currencies) > 1) {
            throw new moodle_exception('nomulticurrencysupportyet', 'local_shopping_cart');
        }

        $params = [
            'userid1' => $userid,
            'userid2' => $userid,
        ];
        $additionalsql = " COALESCE(NULLIF(costcenter, ''), '') = :costcenter ";
        $params['costcenter'] = $costcenter;

        $defaultcostcentersql = '';

        if ($withempty) {
            // Get balance for costcenter without name ("no costcenter").
            $defaultcostcentersql .= " OR COALESCE(NULLIF(costcenter, ''), '') = '' ";
            // Inclide balance for default costcenter if costcenter not provided explicitly.
            $defaultcostcenter = get_config('local_shopping_cart', 'defaultcostcenterforcredits');
            if (!empty($defaultcostcenter) && $defaultcostcenter == $costcenter) {
                $defaultcostcentersql .= " OR COALESCE(NULLIF(costcenter, ''), '') = :defaultcostcenter ";
                $params['defaultcostcenter'] = $defaultcostcenter;
            }
        }

        $sql = 'SELECT SUM(balance) AS balance, MAX(currency) as currency
                FROM {local_shopping_cart_credits}
                WHERE userid = :userid1
                AND id IN (
                    SELECT MAX(id)
                    FROM {local_shopping_cart_credits}
                    WHERE userid = :userid2
                    AND ( ' . $additionalsql .
                        $defaultcostcentersql . ' )
                    GROUP BY COALESCE(NULLIF(costcenter, \'\'), \'nocostcenter\')
                )';

        // Get the latest balance of the given costcenter.
        if (!$balancerecord = $DB->get_record_sql($sql, $params)) {
            $balance = 0;
        } else {
            $balance = $balancerecord->balance ?? 0;
            $currency = $balancerecord->currency ?? 'EUR';
        }

        return [round($balance, 2), $currency];
    }

    /**
     * Returns the current balance of the given user.
     *
     * @param int $userid
     * @return array
     */
    public static function get_balance_for_all_costcenters(int $userid): array {

        global $CFG, $DB;

        $params = [
            'userid' => $userid,
            'userid1' => $userid,
        ];
        $sql = 'SELECT id, balance, currency, costcenter
                FROM {local_shopping_cart_credits}
                WHERE userid = :userid
                AND balance <> 0
                AND id IN (
                    SELECT MAX(id)
                    FROM {local_shopping_cart_credits}
                    WHERE userid = :userid1
                    GROUP BY COALESCE(NULLIF(costcenter, \'\'), \'\')
                )
                ORDER BY costcenter ASC';

        // Get the latest balance of the given costcenter.
        if (!$balancerecords = $DB->get_records_sql($sql, $params)) {
            return [];
        }

        $translations = get_config('local_shopping_cart', 'costcenterstrings');
        $translationsarray = [];
        if (!empty($translations)) {
            $translations = explode(PHP_EOL, $translations);

            foreach ($translations as $translation) {
                $kvpair = explode(',', $translation);

                if (($kvpair[0] ?? false) && ($kvpair[1] ?? false)) {
                    $translationsarray[$kvpair[0]] = $kvpair[1];
                }
            }
        }

        $returnarray = array_map(fn($a) => [
            'id' => $a->id,
            'costcenter' => $a->costcenter,
            'costcenterlabel' => $translationsarray[$a->costcenter] ?? $a->costcenter,
            'balance' => round($a->balance, 2),
            'currency' => $a->currency,
        ], $balancerecords);

        return $returnarray;
    }

    /**
     * This adds and changes keys of data object to account for credits and its consumption.
     * This also takes into account discounts.
     *
     * @param array $data
     * @param int $userid
     * @param int $usecredit
     * @return void
     */
    public static function prepare_checkout(array &$data, int $userid, $usecredit = null) {

        /* Decide if we want to use credit when cached value already got lost. */
        $item = !empty($data['items']) ? reset($data['items']) : null;
        if (!empty($item) && isset($item->usecredit)) {
            $usecredit = (int) $item->usecredit;
        } else {
            $usecredit = self::use_credit_fallback($usecredit, $userid);
        }

        if (empty($data['costcenter']) && !empty($data['items'])) {
            foreach ($data['items'] as $item) {
                $item = (array)$item;
                $data['costcenter'] = empty($data['costcenter']) ? ($item['costcenter'] ?? '') : $data['costcenter'];
            }
        }

        [$balance, $currency] = self::get_balance($userid, $data['costcenter']);
        if (self::credits_disabled()) {
            // An old balance is neither shown nor used at checkout.
            $balance = 0;
            $usecredit = 0;
        }

        // If there is no price key, we need to calculate it from items.
        if (!isset($data['price']) && isset($data['items'])) {
            $price = 0;
            foreach ($data['items'] as $item) {
                $price += $item->price;
            }
            $data['price'] = $price;
        }

        $data['initialtotal'] = $data['price'];

        // Prices can never be negative, so we use 0 in this case.

        $pricebelowzero = shopping_cart_rebookingcredit::correct_total_price_for_rebooking($data);
        $usecredit = $pricebelowzero ? 0 : $usecredit;
        $balance = $pricebelowzero ? 0 : $balance;

        if (isset($data['price_net'])) {
            $data['initialtotal_net'] = $data['price_net'];
        }

        $data['currency'] = $currency ?: $data['currency'];

        // Now we account for discounts.
        if (isset($data['discount'])) {
            // If setting to round discounts is turned on, we round to full int.
            $discountprecision = get_config('local_shopping_cart', 'rounddiscounts') ? 0 : 2;
            $data['discount'] = round($data['discount'], $discountprecision);

            $data['initialtotal'] = $data['initialtotal'] + $data['discount'];

            $context = context_system::instance();
            // Right now, only the cashier has the right to use discounts.
            if (
                !has_capability('local/shopping_cart:cashier', $context)
            ) {
                $data['price'] = $data['price'] + $data['discount'];
            }
        }

        // Only if the user has any credit at all, we apply the function.
        if ($balance > 0) {
            // We always calculate the deductible.
            if ($data['price'] <= $balance) {
                $deductible = $data['price'];
            } else {
                $deductible = $balance;
            }

            // We reduce the price if we use the credit.
            if ($usecredit) {
                $remainingtotal = $data['price'] - $deductible;
                $remainingcredit = $balance - $deductible;

                $data['usecredit'] = true;
            } else {
                $remainingcredit = $balance;
                $remainingtotal = $data['price'];
            }

            $data['credit'] = round($balance, 2);
            $data['deductible'] = round($deductible, 2);
            $data['price'] = round($remainingtotal, 2);
            $data['remainingcredit'] = round($remainingcredit, 2);
            $data['checkboxid'] = bin2hex(random_bytes(3));
        }
    }

    /**
     * Adds the given credit to the current users balance.
     * This is somewhat expensive, as we always run checks on the consistency of the ledger.
     * Returns the total balance of the user.
     * @param int $userid
     * @param float $credit
     * @param string $currency
     * @param string $costcenter
     *
     * @return array
     *
     */
    public static function add_credit(
        int $userid,
        float $credit,
        string $currency,
        string $costcenter = ''
    ): array {

        global $DB, $USER;

        // With credits disabled no code path may create credit; existing balances can still be reduced.
        if ($credit > 0 && self::credits_disabled()) {
            throw new moodle_exception('error:creditsdisabled', 'local_shopping_cart');
        }

        [$balance, $newcurrency] = self::get_balance($userid, $costcenter, false);

        $now = time();

        $data = new stdClass();

        $data->userid = $userid;
        $data->credits = $credit;
        $data->currency = !empty($newcurrency) ? $newcurrency : $currency;
        $data->balance = $balance + $credit; // Balance hold the new balance after this transaction.
        $data->usermodified = $USER->id;
        $data->timemodified = $now;
        $data->timecreated = $now;
        $data->costcenter = $costcenter;

        if ($data->balance >= 0) {
            $DB->insert_record('local_shopping_cart_credits', $data);
        } else {
            // User cannot have a negative balance!
            throw new moodle_exception('negativebalancenotallowed');
        }

        [$newbalance, $currency] = self::get_balance($userid, $costcenter);

        if ($newbalance >= 0) {
            // We add the right cache even if it is 0.

            $cartstore = cartstore::instance($userid);
            $cartstore->set_credit($newbalance, $currency, $costcenter);
        }

        return [$newbalance, $currency, $costcenter];
    }

    /**
     * This function only uses the data already calculated in prepare checkout...
     * ...and stores the result in DB.
     *
     * @param int $userid
     * @param array $checkoutdata
     * @param bool $fallbackonempty
     * @return void
     */
    public static function use_credit(int $userid, $checkoutdata, $fallbackonempty = true) {

        global $DB, $USER;

        // Before adding this, we need to make sure that the we use the right costcenter.
        if (!empty($checkoutdata['costcenter'])) {
            // When we use a costcenter, the credit might come from the empty costcenter.
            // This is the credit we need to use first.
            $balances = self::get_balance_for_all_costcenters($userid);

            foreach ($balances as $balance) {
                if ($fallbackonempty) {
                    if (empty($balance['costcenter'])) {
                        $emptycostcenterbalance = $balance['balance'];
                        continue;
                    }
                }
                if ($balance['costcenter'] == ($checkoutdata['costcenter'] ?? '')) {
                    $matchingcostcenterbalance = $balance['balance'];
                    continue;
                }
            }
        }

        if (empty($emptycostcenterbalance)) {
            $emptycostcenterbalance = 0;
        }

        $now = time();

        // If we have a balance for the empty costcenter, we use this first.
        $sumtodeduct = $checkoutdata['deductible'];

        $defaultcostcenter = get_config('local_shopping_cart', 'defaultcostcenterforcredits');

        if ($emptycostcenterbalance > 0) {
            // First check if we can deduct from the empty costcenter.

            $data = new stdClass();
            $data->userid = $userid;
            $data->costcenter = '';
            $data->currency = $checkoutdata['currency'];
            $data->usermodified = $USER->id;
            $data->timemodified = $now;
            $data->timecreated = $now;

            if ($sumtodeduct > $emptycostcenterbalance) {
                // We want to deduct more than we have from the empty costcenter. Therefore we set it to 0.
                $data->credits = -$emptycostcenterbalance;
                $data->balance = 0;
                // Calculate remaining sumtodeduct.
                $sumtodeduct = $sumtodeduct - $emptycostcenterbalance;
            } else {
                // We have enough in the empty costcenter.
                $data->credits = -$checkoutdata['deductible'];
                $data->balance = $emptycostcenterbalance - $checkoutdata['deductible'];
                $sumtodeduct = 0;
            }

            $DB->insert_record('local_shopping_cart_credits', $data);
            $cartstore = cartstore::instance($userid);
            $cartstore->set_credit($data->balance, $data->currency);
        }

        if ($sumtodeduct > 0) {
            // Todo: Should we use defaultcostcenter first?
            $data = new stdClass();
            $data->userid = $userid;
            $data->costcenter = $checkoutdata['costcenter'] ?? '';
            $data->currency = $checkoutdata['currency'];
            $data->usermodified = $USER->id;
            $data->timemodified = $now;
            $data->timecreated = $now;

            if (!empty($matchingcostcenterbalance)) {
                if ($sumtodeduct > $matchingcostcenterbalance) {
                    // We want to deduct more than we have from the matching costcenter. Therefore we set it to 0.
                    $data->credits = -$matchingcostcenterbalance;
                    $data->balance = 0;
                    // Calculate remaining sumtodeduct.
                    $sumtodeduct = $sumtodeduct - $matchingcostcenterbalance;
                } else {
                    // We have enough in the empty costcenter.
                    $data->credits = -$sumtodeduct;
                    $data->balance = $matchingcostcenterbalance - $sumtodeduct;
                    $sumtodeduct = 0;
                }
            } else {
                $data->credits = 0;
                $data->balance = $checkoutdata['remainingcredit'];
            }

            $DB->insert_record('local_shopping_cart_credits', $data);
            $cartstore = cartstore::instance($userid);
            $cartstore->set_credit($data->balance, $data->currency, $data->costcenter);
        }
    }

    /**
     * This function just gets the current balance and sets it to 0.
     *
     * @param int $userid
     * @param int $method
     * @param string $costcenter
     *
     * @return bool
     */
    public static function credit_paid_back(
        int $userid,
        int $method = LOCAL_SHOPPING_CART_PAYMENT_METHOD_CREDITS_PAID_BACK_BY_CASH,
        string $costcenter = ''
    ) {
        global $USER, $DB;

        [$balance, $currency] = self::get_balance($userid, $costcenter, false);

        $data = [];

        $data['deductible'] = round($balance, 2);
        $data['remainingcredit'] = 0;
        $data['currency'] = $currency;

        if (!empty($costcenter)) {
            $data['costcenter'] = $costcenter;
        }

        self::use_credit($userid, $data, false);

        // Also record this in the ledger table.
        $ledgerrecord = new stdClass();
        $now = time();
        $ledgerrecord->userid = $userid;
        $ledgerrecord->itemid = 0;
        switch ($method) {
            case LOCAL_SHOPPING_CART_PAYMENT_METHOD_CREDITS_PAID_BACK_BY_TRANSFER:
                $ledgerrecord->itemname = get_string('paymentmethodcreditspaidbacktransfer', 'local_shopping_cart');
                break;
            case LOCAL_SHOPPING_CART_PAYMENT_METHOD_CREDITS_PAID_BACK_BY_CASH:
            default:
                $ledgerrecord->itemname = get_string('paymentmethodcreditspaidbackcash', 'local_shopping_cart');
                break;
        }

        $addresses = $DB->get_records('local_shopping_cart_address', ['userid' => $userid], 'id DESC');
        $address = reset($addresses);

        $ledgerrecord->identifier = shopping_cart_history::create_unique_cart_identifier($userid);
        $ledgerrecord->price = (float) (-1.0) * $data['deductible'];
        $ledgerrecord->credits = (float) (-1.0) * $data['deductible'];
        $ledgerrecord->currency = $currency;
        $ledgerrecord->costcenter = $costcenter;
        $ledgerrecord->componentname = 'local_shopping_cart';
        $ledgerrecord->payment = $method;
        $ledgerrecord->paymentstatus = LOCAL_SHOPPING_CART_PAYMENT_SUCCESS;
        $ledgerrecord->usermodified = $USER->id;
        $ledgerrecord->timemodified = $now;
        $ledgerrecord->timecreated = $now;
        $ledgerrecord->address_billing = $address->id ?? null;
        shopping_cart::add_record_to_ledger_table($ledgerrecord);

        return true;
    }

    /**
     * This function calculates the price to be paid from the shopping cart, while taking account credits and usecredit status.
     *
     * @param stdClass $shoppingcart
     * @return float
     */
    public static function get_price_from_shistorycart($shoppingcart): float {

        // First we need to get the userid from the cart.
        $userid = 0;
        $currency = '';
        $data = [];
        $data['price'] = $shoppingcart->initialtotal;
        $costcenter = '';
        if (isset($shoppingcart->items)) {
            foreach ($shoppingcart->items as $item) {
                if (!empty($item['userid'])) {
                    $userid = $item['userid'];
                    $currency = $item['currency'];
                    $costcenter = empty($costcenter) ? ($item['costcenter'] ?? '') : $costcenter;
                    break;
                }
            }
        }
        $data['usecredit'] = $shoppingcart->usecredit ?? null;
        $data['costcenter'] = $costcenter;

        if ($userid != 0) {
            $data['currency'] = $currency;
            self::prepare_checkout($data, $userid);
        }

        return round($data['price'], 2);
    }

    /**
     * Fallback in case of undefined $usecredit to fetch from cache.
     *
     * @param bool|null $usecredit
     * @param int $userid
     * @return int
     */
    public static function use_credit_fallback($usecredit, int $userid): int {
        if (self::credits_disabled()) {
            return 0;
        }
        // If usecredit is null, we know we got the data from history.
        // Therefore, we need to get the information from cache, if we want to use the credit.
        if ($usecredit === null) {
            $tempusecredit = shopping_cart::get_saved_usecredit_state($userid);
            if ($tempusecredit === null) {
                // If nothing is saved, we fall back to true.
                $usecredit = 1;
            } else {
                $usecredit = $tempusecredit;
            }
        }
        return $usecredit;
    }

    /**
     * Helper function to check if only one currency is used.
     * Currently, we have no multicurrency support yet.
     * So this should always return an empty array or ['EUR'].
     *
     * @param int $userid
     * @return array an array of strings with currencies
     */
    public static function credits_get_used_currencies(int $userid) {
        global $DB;

        $sql = "SELECT DISTINCT currency
            FROM {local_shopping_cart_credits}
            WHERE userid = :userid";
        $params = ['userid' => $userid];

        $records = $DB->get_records_sql($sql, $params);
        $currencies = [];
        foreach ($records as $record) {
            $currencies[] = $record->currency;
        }
        return $currencies;
    }

    /**
     * Correct credits.
     * @param stdClass $data the form data
     */
    public static function creditsmanager_correct_credits(stdClass $data) {
        global $USER;

        $currency = get_config('local_shopping_cart', 'globalcurrency') ?? 'EUR';
        $costcenter = $data->creditsmanagercreditscostcenter ?? $data->costcenter ?? "";
        // Add credits.
        try {
            self::add_credit(
                $data->userid,
                $data->creditsmanagercredits,
                $currency,
                $costcenter
            );

            // Log it to ledger.
            // Also record this in the ledger table.
            $ledgerrecord = new stdClass();
            $now = time();
            $ledgerrecord->userid = $data->userid;
            $ledgerrecord->itemid = 0;
            $ledgerrecord->itemname = get_string('paymentmethodcreditscorrection', 'local_shopping_cart');
            $ledgerrecord->price = 0;
            $ledgerrecord->credits = (float) $data->creditsmanagercredits;
            $ledgerrecord->currency = $currency;
            $ledgerrecord->componentname = 'local_shopping_cart';
            $ledgerrecord->identifier = shopping_cart_history::create_unique_cart_identifier($data->userid);
            $ledgerrecord->payment = LOCAL_SHOPPING_CART_PAYMENT_METHOD_CREDITS_CORRECTION;
            $ledgerrecord->paymentstatus = LOCAL_SHOPPING_CART_PAYMENT_SUCCESS;
            $ledgerrecord->usermodified = $USER->id;
            $ledgerrecord->timemodified = $now;
            $ledgerrecord->timecreated = $now;
            $ledgerrecord->annotation = $data->creditsmanagerreason;
            $ledgerrecord->costcenter = $costcenter;
            shopping_cart::add_record_to_ledger_table($ledgerrecord);
        } catch (moodle_exception $e) {
            return false;
        }
        return true;
    }
}
