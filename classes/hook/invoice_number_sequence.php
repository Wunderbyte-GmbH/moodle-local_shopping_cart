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
 * Asks for the invoice number sequence (prefix and first number) of a cost center.
 *
 * Only asked for cost centers without a line in the setting invoicenumbercostcenters. Without an answer the
 * cost center uses the site sequence (setting startinvoicenumber).
 *
 * @package    local_shopping_cart
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Defines the invoice number prefix and first number of a cost center.')]
#[\core\attribute\tags('payment', 'shopping_cart')]
final class invoice_number_sequence {
    /** @var string|null Prefix of the invoice numbers, null if not set. */
    private ?string $prefix = null;

    /** @var int First number of the sequence. */
    private int $start = 1;

    /**
     * Constructor.
     *
     * @param string $costcenter Cost center of the purchase.
     */
    public function __construct(
        /** @var string Cost center of the purchase. */
        public readonly string $costcenter
    ) {
    }

    /**
     * Sets the own sequence of the cost center.
     *
     * @param string $prefix Prefix of the invoice numbers, e.g. "YA-".
     * @param int $start First number.
     */
    public function set_sequence(string $prefix, int $start = 1): void {
        $this->prefix = $prefix;
        $this->start = max(0, $start);
    }

    /**
     * Whether a callback set an own sequence.
     *
     * @return bool
     */
    public function is_set(): bool {
        return $this->prefix !== null;
    }

    /**
     * Prefix of the invoice numbers.
     *
     * @return string|null
     */
    public function get_prefix(): ?string {
        return $this->prefix;
    }

    /**
     * First number of the sequence.
     *
     * @return int
     */
    public function get_start(): int {
        return $this->start;
    }
}
