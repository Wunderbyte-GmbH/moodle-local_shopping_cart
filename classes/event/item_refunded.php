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

namespace local_shopping_cart\event;

/**
 * Money was paid back to a customer: through the payment gateway or confirmed as paid back outside the cart (#2637).
 *
 * @property-read array $other {
 *      - int accountid: payment account of the purchase (0 if unknown).
 *      - float amount: amount paid back.
 *      - float fee: cancellation fee kept.
 *      - string currency: currency of the amount.
 *      - string refundid: refund id of the gateway (empty for external refunds).
 *      - string status: succeeded (gateway) or external_confirmed.
 *      - int ledgerid: refund row in the ledger.
 *      - int parentledgerid: sale row in the ledger (0 if unknown).
 *      - int refundrowid: row in local_shopping_cart_refund.
 *      - string component: component of the item.
 *      - string area: area of the item.
 *      - int itemid: id of the item.
 * }
 *
 * @package    local_shopping_cart
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class item_refunded extends \core\event\base {
    /**
     * Init method.
     */
    protected function init() {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'local_shopping_cart_refund';
    }

    /**
     * Returns localised general event name.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('item_refunded', 'local_shopping_cart');
    }

    /**
     * Returns description of what happened.
     *
     * @return string
     */
    public function get_description() {
        return get_string('item_refunded_desc', 'local_shopping_cart', (object)[
            'userid' => $this->relateduserid,
            'amount' => format_float((float)$this->other['amount'], 2),
            'currency' => $this->other['currency'],
            'status' => $this->other['status'],
        ]);
    }

    /**
     * Custom validation.
     *
     * @throws \coding_exception
     */
    protected function validate_data() {
        parent::validate_data();

        if (!isset($this->relateduserid)) {
            throw new \coding_exception('The \'relateduserid\' must be set.');
        }
        foreach (['accountid', 'amount', 'currency', 'status', 'ledgerid', 'refundrowid'] as $key) {
            if (!isset($this->other[$key])) {
                throw new \coding_exception("The '{$key}' value must be set in other.");
            }
        }
    }

    /**
     * Mapping of the object id for backup and restore.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => 'local_shopping_cart_refund', 'restore' => \core\event\base::NOT_MAPPED];
    }

    /**
     * Mapping of the other fields for backup and restore.
     *
     * @return bool
     */
    public static function get_other_mapping() {
        return false;
    }
}
