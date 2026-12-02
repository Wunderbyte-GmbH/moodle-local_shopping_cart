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
 * Asks whether the cart may add its booking fee to a cart paid through a payment account.
 *
 * The booking fee is the cart's own money. If the cart is paid to a seller directly (own Stripe or PayPal),
 * the fee would reach the seller, so a callback can switch it off. Allowed unless a callback says otherwise.
 *
 * @package    local_shopping_cart
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Decides whether the booking fee may be added to a cart paid through a payment account.')]
#[\core\attribute\tags('payment', 'shopping_cart')]
final class booking_fee_allowed {
    /** @var bool Whether the booking fee is allowed. */
    private bool $allowed = true;

    /**
     * Constructor.
     *
     * @param int $paymentaccountid Payment account the cart is paid through.
     */
    public function __construct(
        /** @var int Payment account the cart is paid through. */
        public readonly int $paymentaccountid
    ) {
    }

    /**
     * Switches the booking fee off for this payment account.
     */
    public function disallow(): void {
        $this->allowed = false;
    }

    /**
     * Whether the booking fee may be added.
     *
     * @return bool
     */
    public function is_allowed(): bool {
        return $this->allowed;
    }
}
