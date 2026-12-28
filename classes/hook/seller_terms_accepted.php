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
 * Tells that a buyer accepted the terms of the seller for an order.
 *
 * Dispatched while the order is written, before the payment, and possibly more than once for the same order.
 *
 * @package    local_shopping_cart
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Tells that a buyer accepted the terms and conditions of the seller for an order.')]
#[\core\attribute\tags('payment', 'shopping_cart')]
final class seller_terms_accepted {
    /**
     * Constructor.
     *
     * @param string $reference Reference of the accepted terms, as given in {@see seller_terms}.
     * @param int $identifier Identifier of the order.
     * @param int $userid The buyer.
     * @param int $timeaccepted When the buyer ticked the box.
     */
    public function __construct(
        /** @var string Reference of the accepted terms. */
        public readonly string $reference,
        /** @var int Identifier of the order. */
        public readonly int $identifier,
        /** @var int The buyer. */
        public readonly int $userid,
        /** @var int When the buyer ticked the box. */
        public readonly int $timeaccepted
    ) {
    }
}
