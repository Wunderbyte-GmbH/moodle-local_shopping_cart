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

namespace local_shopping_cart\hook;

/**
 * Asks whether an item may be paid through a payment account.
 *
 * Used at add-to-cart and in get_payable(), so copied items (duplicates, templates, restore, import)
 * cannot pay another seller. Valid unless a callback says otherwise.
 *
 * @package    local_shopping_cart
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Validates that a cart item may be paid through its payment account (e.g. account of the item\'s course).')]
#[\core\attribute\tags('payment', 'shopping_cart')]
final class validate_item_paymentaccount {
    /** @var string|null Reason of the first callback that refused the account. */
    private ?string $reason = null;

    /** @var bool Whether a callback refused the account. */
    private bool $invalid = false;

    /**
     * Constructor.
     *
     * @param int $paymentaccountid Payment account the item would be paid through.
     * @param string $component Component of the item, e.g. mod_booking.
     * @param string $area Area of the item, e.g. option.
     * @param int $itemid Id of the item.
     */
    public function __construct(
        /** @var int Payment account the item would be paid through. */
        public readonly int $paymentaccountid,
        /** @var string Component of the item. */
        public readonly string $component,
        /** @var string Area of the item. */
        public readonly string $area,
        /** @var int Id of the item. */
        public readonly int $itemid
    ) {
    }

    /**
     * Refuses the payment account for this item.
     *
     * @param string $reason Reason for logs and debugging.
     */
    public function set_invalid(string $reason = ''): void {
        if (!$this->invalid) {
            $this->reason = $reason;
        }
        $this->invalid = true;
    }

    /**
     * Whether the payment account may be used for the item.
     *
     * @return bool
     */
    public function is_valid(): bool {
        return !$this->invalid;
    }

    /**
     * Reason of the first refusal, or null.
     *
     * @return string|null
     */
    public function get_reason(): ?string {
        return $this->reason;
    }
}
