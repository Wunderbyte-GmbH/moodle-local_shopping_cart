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

use cache_helper;
use context_system;
use local_shopping_cart\event\item_refunded;
use local_shopping_cart\hook\gateway_refund;
use local_shopping_cart\shopping_cart_credits;
use local_shopping_cart\shopping_cart_history;
use stdClass;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/local/shopping_cart/lib.php');

/**
 * Pays money back to the original payment method while customer credits are disabled (#2637).
 *
 * Each refund gets a row in local_shopping_cart_refund. A payment gateway plugin answers the hook gateway_refund;
 * without an answer (cash, cashier, PayPal) or for a disputed payment the refund waits for a cashier who confirms it
 * as paid back outside the cart. Only a completed refund is written to the ledger (payment method GATEWAY_REFUND or
 * REFUNDED_EXTERNALLY, negative price, linked to the sale row) and announced by the event item_refunded.
 *
 * Gateway attempts reuse one idempotency key, so a retry after a lost answer never pays twice; a cashier's manual
 * retry starts a new key. Failed attempts are retried hourly; the admins are told after MAX_ATTEMPTS.
 *
 * @package    local_shopping_cart
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class refund_manager {
    /** @var string Table of the refunds. */
    public const TABLE = 'local_shopping_cart_refund';

    /** @var string Created, gateway not asked yet. */
    public const STATUS_REQUESTED = 'requested';
    /** @var string Accepted by the gateway, final status follows. */
    public const STATUS_PENDING = 'pending';
    /** @var string Paid back through the gateway. */
    public const STATUS_SUCCEEDED = 'succeeded';
    /** @var string Gateway refused; retried by the task until MAX_ATTEMPTS. */
    public const STATUS_FAILED = 'failed';
    /** @var string To be paid back outside the cart, waits for a cashier. */
    public const STATUS_EXTERNAL_PENDING = 'external_pending';
    /** @var string Paid back outside the cart, confirmed by a cashier. */
    public const STATUS_EXTERNAL_CONFIRMED = 'external_confirmed';

    /** @var string[] Statuses a cashier still has to look at. */
    public const OPEN_STATUSES = [self::STATUS_REQUESTED, self::STATUS_PENDING, self::STATUS_FAILED, self::STATUS_EXTERNAL_PENDING];

    /** @var int Automatic gateway attempts before the admins are told. */
    public const MAX_ATTEMPTS = 3;

    /**
     * Requests a refund and asks the gateway at once.
     *
     * @param int $userid Customer.
     * @param float $amount Amount to pay back.
     * @param float $fee Cancellation fee kept (informational).
     * @param string $currency
     * @param string $costcenter
     * @param string $reason refund_required::REASON_* constant.
     * @param array $item Item with componentname/component, area, itemid and, if known, identifier and itemname.
     * @return stdClass The refund row after the first attempt.
     */
    public static function request(
        int $userid,
        float $amount,
        float $fee,
        string $currency,
        string $costcenter,
        string $reason,
        array $item
    ): stdClass {
        global $DB, $USER;
        $component = (string)($item['componentname'] ?? $item['component'] ?? '');
        $area = (string)($item['area'] ?? '');
        $itemid = (int)($item['itemid'] ?? 0);
        $sale = self::find_sale($userid, $component, $area, $itemid, (int)($item['identifier'] ?? 0));
        $now = time();
        $row = (object)[
            'ledgerid' => $sale ? (int)$sale->id : null,
            'userid' => $userid,
            'componentname' => $component,
            'area' => $area,
            'itemid' => $itemid,
            'itemname' => \core_text::substr((string)($item['itemname'] ?? $sale->itemname ?? ''), 0, 255),
            'identifier' => $sale ? (int)$sale->identifier : (int)($item['identifier'] ?? 0),
            'accountid' => $sale && !empty($sale->accountid) ? (int)$sale->accountid : null,
            'amount' => round($amount, 2),
            'fee' => round(max(0, $fee), 2),
            'currency' => $currency,
            'costcenter' => $costcenter,
            'reason' => $reason,
            'status' => self::STATUS_REQUESTED,
            'refundid' => null,
            'attempts' => 0,
            'generation' => 0,
            'lasterror' => null,
            'refundledgerid' => null,
            'usermodified' => (int)($USER->id ?? 0),
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        $row->id = (int)$DB->insert_record(self::TABLE, $row);
        self::attempt($row);
        return $row;
    }

    /**
     * Asks the gateway again for the open refunds (task process_refunds).
     *
     * @return int Number of refunds still open.
     */
    public static function process_open(): int {
        global $DB;
        $rows = $DB->get_records_select(
            self::TABLE,
            'status = :pending OR status = :requested OR (status = :failed AND attempts < :max)',
            [
                'pending' => self::STATUS_PENDING,
                'requested' => self::STATUS_REQUESTED,
                'failed' => self::STATUS_FAILED,
                'max' => self::MAX_ATTEMPTS,
            ],
            'id'
        );
        $open = 0;
        foreach ($rows as $row) {
            self::attempt($row);
            if (in_array($row->status, self::OPEN_STATUSES, true)) {
                $open++;
            }
        }
        return $open;
    }

    /**
     * A cashier retries a failed refund through the gateway with a new idempotency key.
     *
     * @param int $id
     * @return stdClass
     * @throws \moodle_exception If the refund is not failed.
     */
    public static function retry(int $id): stdClass {
        $row = self::get($id);
        if ($row->status !== self::STATUS_FAILED) {
            throw new \moodle_exception('refunds:notretryable', 'local_shopping_cart');
        }
        self::update($row, ['generation' => (int)$row->generation + 1, 'attempts' => 0, 'lasterror' => null]);
        self::attempt($row);
        return $row;
    }

    /**
     * A cashier confirms that the money was paid back outside the cart.
     *
     * @param int $id
     * @param string $note Note of the cashier, e.g. bank transfer reference.
     * @return stdClass
     * @throws \moodle_exception If the refund is completed or waits for the gateway.
     */
    public static function confirm_external(int $id, string $note = ''): stdClass {
        $row = self::get($id);
        if (!in_array($row->status, [self::STATUS_FAILED, self::STATUS_EXTERNAL_PENDING], true)) {
            throw new \moodle_exception('refunds:notconfirmable', 'local_shopping_cart');
        }
        self::complete(
            $row,
            self::STATUS_EXTERNAL_CONFIRMED,
            LOCAL_SHOPPING_CART_PAYMENT_METHOD_REFUNDED_EXTERNALLY,
            null,
            $note === '' ? null : \core_text::substr($note, 0, 255)
        );
        return $row;
    }

    /**
     * Returns a refund row.
     *
     * @param int $id
     * @return stdClass
     */
    public static function get(int $id): stdClass {
        global $DB;
        return $DB->get_record(self::TABLE, ['id' => $id], '*', MUST_EXIST);
    }

    /**
     * Refunds a cashier still has to look at, oldest first.
     *
     * @return stdClass[]
     */
    public static function get_open(): array {
        global $DB;
        [$insql, $params] = $DB->get_in_or_equal(self::OPEN_STATUSES, SQL_PARAMS_NAMED);
        return array_values($DB->get_records_select(self::TABLE, "status $insql", $params, 'timecreated, id'));
    }

    /**
     * Asks the gateway and stores the outcome.
     *
     * @param stdClass $row Refund row; updated in place.
     */
    private static function attempt(stdClass $row): void {
        if ($row->status === self::STATUS_REQUESTED && (empty($row->accountid) || empty($row->identifier))) {
            self::external($row, 'no payment found');
            return;
        }
        $hook = new gateway_refund(
            (int)$row->accountid,
            'local_shopping_cart',
            'main',
            (int)$row->identifier,
            (int)round((float)$row->amount * 100),
            (string)$row->currency,
            (string)$row->reason,
            'shoppingcart-refund-' . $row->id . '-' . (int)$row->generation
        );
        \core\di::get(\core\hook\manager::class)->dispatch($hook);

        switch ($hook->get_status()) {
            case gateway_refund::STATUS_SUCCEEDED:
                self::complete(
                    $row,
                    self::STATUS_SUCCEEDED,
                    LOCAL_SHOPPING_CART_PAYMENT_METHOD_GATEWAY_REFUND,
                    $hook->get_refundid()
                );
                break;
            case gateway_refund::STATUS_PENDING:
                self::update($row, ['status' => self::STATUS_PENDING, 'refundid' => $hook->get_refundid(), 'lasterror' => null]);
                break;
            case gateway_refund::STATUS_FAILED:
                $attempts = (int)$row->attempts + 1;
                self::update($row, [
                    'status' => self::STATUS_FAILED,
                    'attempts' => $attempts,
                    'lasterror' => \core_text::substr((string)$hook->get_error(), 0, 255),
                ]);
                if ($attempts === self::MAX_ATTEMPTS) {
                    self::notify($row);
                }
                break;
            case gateway_refund::STATUS_DISPUTED:
                self::external($row, 'disputed');
                break;
            default:
                self::external($row, null);
        }
    }

    /**
     * The refund has to be made outside the cart: the admins are told, a cashier confirms it later.
     *
     * @param stdClass $row
     * @param string|null $why Shown to the cashier.
     */
    private static function external(stdClass $row, ?string $why): void {
        self::update($row, ['status' => self::STATUS_EXTERNAL_PENDING, 'lasterror' => $why]);
        self::notify($row);
    }

    /**
     * Tells the admins about a refund they have to look at (event refund_required and message).
     *
     * @param stdClass $row
     */
    private static function notify(stdClass $row): void {
        shopping_cart_credits::report_refund(
            (int)$row->userid,
            (float)$row->amount,
            (string)$row->currency,
            (string)$row->costcenter,
            (string)$row->reason,
            ['componentname' => $row->componentname, 'area' => $row->area, 'itemid' => $row->itemid]
        );
    }

    /**
     * Writes the refund row to the ledger and announces it.
     *
     * The row is inserted directly: add_record_to_ledger_table() would announce it as checkout_completed.
     *
     * @param stdClass $row
     * @param string $status STATUS_SUCCEEDED or STATUS_EXTERNAL_CONFIRMED.
     * @param int $payment Payment method of the ledger row.
     * @param string|null $refundid Gateway refund id.
     * @param string|null $note Note of the cashier, stored as annotation.
     */
    private static function complete(stdClass $row, string $status, int $payment, ?string $refundid, ?string $note = null): void {
        global $DB, $USER;
        $sale = $row->ledgerid ? $DB->get_record('local_shopping_cart_ledger', ['id' => $row->ledgerid]) : null;
        $amount = (float)$row->amount;
        $tax = 0.0;
        if ($sale && (float)$sale->price > 0 && !empty($sale->tax)) {
            $tax = round((float)$sale->tax * $amount / (float)$sale->price, 2);
        }
        $now = time();
        $ledger = (object)[
            'userid' => (int)$row->userid,
            'itemid' => (int)$row->itemid,
            'itemname' => get_string('refunded', 'local_shopping_cart') . ' - ' . $row->itemname,
            'price' => -$amount,
            'tax' => -$tax,
            'taxpercentage' => $sale->taxpercentage ?? null,
            'taxcategory' => $sale->taxcategory ?? null,
            'taxcountrycode' => $sale->taxcountrycode ?? null,
            'discount' => 0,
            'credits' => null,
            'fee' => 0,
            'currency' => (string)$row->currency,
            'componentname' => (string)$row->componentname,
            'area' => (string)$row->area,
            'costcenter' => (string)$row->costcenter,
            'identifier' => shopping_cart_history::create_unique_cart_identifier((int)$row->userid),
            'payment' => $payment,
            'paymentstatus' => LOCAL_SHOPPING_CART_PAYMENT_SUCCESS,
            'accountid' => $row->accountid,
            'usermodified' => (int)($USER->id ?? 0),
            'annotation' => $note,
            'schistoryid' => $sale->schistoryid ?? null,
            'refundid' => $refundid,
            'parentledgerid' => $row->ledgerid,
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        $ledgerid = (int)$DB->insert_record('local_shopping_cart_ledger', $ledger);
        cache_helper::purge_by_event('setbackcachedcashreport');
        self::update($row, [
            'status' => $status,
            'refundid' => $refundid,
            'refundledgerid' => $ledgerid,
            'lasterror' => null,
        ]);

        item_refunded::create([
            'context' => context_system::instance(),
            'objectid' => (int)$row->id,
            'relateduserid' => (int)$row->userid,
            'other' => [
                'accountid' => (int)($row->accountid ?? 0),
                'amount' => $amount,
                'fee' => (float)$row->fee,
                'currency' => (string)$row->currency,
                'refundid' => (string)$refundid,
                'status' => $status,
                'ledgerid' => $ledgerid,
                'parentledgerid' => (int)($row->ledgerid ?? 0),
                'refundrowid' => (int)$row->id,
                'component' => (string)$row->componentname,
                'area' => (string)$row->area,
                'itemid' => (int)$row->itemid,
            ],
        ])->trigger();
    }

    /**
     * Finds the sale row of the purchase in the ledger: the given cart, else the newest successful purchase.
     *
     * @param int $userid
     * @param string $component
     * @param string $area
     * @param int $itemid
     * @param int $identifier Cart identifier, 0 if unknown.
     * @return stdClass|null
     */
    private static function find_sale(int $userid, string $component, string $area, int $itemid, int $identifier): ?stdClass {
        global $DB;
        $params = [
            'userid' => $userid,
            'componentname' => $component,
            'area' => $area,
            'itemid' => $itemid,
            'success' => LOCAL_SHOPPING_CART_PAYMENT_SUCCESS,
        ];
        $where = 'userid = :userid AND componentname = :componentname AND area = :area AND itemid = :itemid
                  AND paymentstatus = :success AND price > 0 AND parentledgerid IS NULL';
        if ($identifier) {
            $where .= ' AND identifier = :identifier';
            $params['identifier'] = $identifier;
        }
        $rows = $DB->get_records_select('local_shopping_cart_ledger', $where, $params, 'timecreated DESC, id DESC', '*', 0, 1);
        return $rows ? reset($rows) : null;
    }

    /**
     * Updates fields of a refund row, in the database and in the given object.
     *
     * @param stdClass $row
     * @param array $fields
     */
    private static function update(stdClass $row, array $fields): void {
        global $DB;
        $fields['timemodified'] = time();
        foreach ($fields as $field => $value) {
            $row->$field = $value;
        }
        $DB->update_record(self::TABLE, (object)(['id' => $row->id] + $fields));
    }
}
