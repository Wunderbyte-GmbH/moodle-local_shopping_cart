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

use coding_exception;

/**
 * Asks for the payment account an item must use (e.g. the provider's account on a marketplace).
 *
 * If a callback fixes an account, the item form shows it read-only and every save stores it,
 * whatever was submitted. Without a callback the field behaves as before.
 *
 * @package    local_shopping_cart
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Fixes the payment account (seller) of a cart item, e.g. the provider\'s account on a marketplace.')]
#[\core\attribute\tags('payment', 'shopping_cart')]
final class fixed_item_paymentaccount {
    /** @var int|null Fixed payment account id, null while no callback answered. */
    private ?int $paymentaccountid = null;

    /**
     * Constructor.
     *
     * @param string $component Component of the item, e.g. mod_booking.
     * @param string $area Area of the item, e.g. option.
     * @param int $itemid Id of the item, 0 for an item that is being created.
     * @param \context|null $context Context of the item, if known.
     */
    public function __construct(
        /** @var string Component of the item. */
        public readonly string $component,
        /** @var string Area of the item. */
        public readonly string $area,
        /** @var int Id of the item, 0 for a new item. */
        public readonly int $itemid,
        /** @var \context|null Context of the item, if known. */
        public readonly ?\context $context
    ) {
    }

    /**
     * Fixes the payment account of the item.
     *
     * @param int $paymentaccountid Core payment account id.
     * @throws coding_exception For an id below 1.
     */
    public function set_paymentaccountid(int $paymentaccountid): void {
        if ($paymentaccountid < 1) {
            throw new coding_exception("Invalid payment account id {$paymentaccountid}.");
        }
        $this->paymentaccountid = $paymentaccountid;
    }

    /**
     * Whether a callback fixed a payment account.
     *
     * @return bool
     */
    public function is_fixed(): bool {
        return $this->paymentaccountid !== null;
    }

    /**
     * Returns the fixed payment account id, or null.
     *
     * @return int|null
     */
    public function get_paymentaccountid(): ?int {
        return $this->paymentaccountid;
    }
}
