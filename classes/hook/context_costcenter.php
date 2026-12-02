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
 * Asks for the cost center (seller) a context belongs to, e.g. the provider of a course on a marketplace.
 *
 * Used to let sellers manage their own coupons in their course. Without an answer there is no seller for the context.
 *
 * @package    local_shopping_cart
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Tells the cost center (seller) of a context, e.g. of a provider course.')]
#[\core\attribute\tags('payment', 'shopping_cart')]
final class context_costcenter {
    /** @var string|null Cost center of the context, null if none. */
    private ?string $costcenter = null;

    /**
     * Constructor.
     *
     * @param \context $context
     */
    public function __construct(
        /** @var \context Context asked for. */
        public readonly \context $context
    ) {
    }

    /**
     * Sets the cost center of the context.
     *
     * @param string $costcenter
     */
    public function set_costcenter(string $costcenter): void {
        $costcenter = trim($costcenter);
        $this->costcenter = $costcenter === '' ? null : $costcenter;
    }

    /**
     * The cost center of the context, or null if it has none.
     *
     * @return string|null
     */
    public function get_costcenter(): ?string {
        return $this->costcenter;
    }
}
