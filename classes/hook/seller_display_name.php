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
 * Asks for the seller name behind a payment account, e.g. for the message that a cart holds another seller's items.
 *
 * Without an answer the cart shows its generic message.
 *
 * @package    local_shopping_cart
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Provides the seller name (e.g. the provider) behind a payment account.')]
#[\core\attribute\tags('payment', 'shopping_cart')]
final class seller_display_name {
    /** @var string|null Seller name, null while no callback answered. */
    private ?string $name = null;

    /**
     * Constructor.
     *
     * @param int $paymentaccountid Payment account of the seller.
     */
    public function __construct(
        /** @var int Payment account of the seller. */
        public readonly int $paymentaccountid
    ) {
    }

    /**
     * Sets the seller name; an empty name keeps the generic message.
     *
     * @param string $name
     */
    public function set_name(string $name): void {
        $name = trim($name);
        $this->name = $name === '' ? null : $name;
    }

    /**
     * Returns the seller name, or null.
     *
     * @return string|null
     */
    public function get_name(): ?string {
        return $this->name;
    }
}
