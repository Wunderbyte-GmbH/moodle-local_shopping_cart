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
 * Money has to be paid back to a user, because customer credits are disabled (setting disablecredits).
 *
 * @property-read array $other {
 *      - float amount: amount to be paid back.
 *      - string currency: currency of the amount.
 *      - string costcenter: cost center of the item.
 *      - string reason: cancellation, partialrefund or undelivered.
 *      - string component: component of the item.
 *      - string area: area of the item.
 *      - int itemid: id of the item.
 * }
 *
 * @package    local_shopping_cart
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class refund_required extends \core\event\base {
    /** @var string Reason: a purchase was cancelled. */
    public const REASON_CANCELLATION = 'cancellation';

    /** @var string Reason: part of a purchase is refunded. */
    public const REASON_PARTIALREFUND = 'partialrefund';

    /** @var string Reason: a paid item could not be delivered. */
    public const REASON_UNDELIVERED = 'undelivered';

    /**
     * Init method.
     */
    protected function init() {
        $this->data['crud'] = 'c';
        $this->data['edulevel'] = self::LEVEL_OTHER;
    }

    /**
     * Returns localised general event name.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('refund_required', 'local_shopping_cart');
    }

    /**
     * Returns description of what happened.
     *
     * @return string
     */
    public function get_description() {
        return get_string('refund_required_desc', 'local_shopping_cart', (object)[
            'userid' => $this->relateduserid,
            'amount' => format_float((float)$this->other['amount'], 2),
            'currency' => $this->other['currency'],
            'reason' => $this->other['reason'],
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
        foreach (['amount', 'currency', 'reason'] as $key) {
            if (!isset($this->other[$key])) {
                throw new \coding_exception("The '{$key}' value must be set in other.");
            }
        }
    }
}
