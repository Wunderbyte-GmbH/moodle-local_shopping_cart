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
 * Asks for the fixed cost center of an item (e.g. one cost center per provider on a marketplace).
 *
 * A fixed cost center replaces the cost center the component gives the item when it is added to the cart, so
 * invoice numbers and credits always follow the provider. Without an answer the component's cost center is used.
 *
 * @package    local_shopping_cart
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Fixes the cost center of an item, e.g. to the provider selling it.')]
#[\core\attribute\tags('payment', 'shopping_cart')]
final class fixed_item_costcenter {
    /** @var string|null Fixed cost center, null if none. */
    private ?string $costcenter = null;

    /**
     * Constructor.
     *
     * @param string $component Component of the item.
     * @param string $area Area of the item.
     * @param int $itemid Id of the item.
     */
    public function __construct(
        /** @var string Component of the item. */
        public readonly string $component,
        /** @var string Area of the item. */
        public readonly string $area,
        /** @var int Id of the item. */
        public readonly int $itemid
    ) {
    }

    /**
     * Fixes the cost center of the item.
     *
     * @param string $costcenter
     */
    public function set_costcenter(string $costcenter): void {
        $this->costcenter = trim($costcenter);
    }

    /**
     * The fixed cost center, or null if no callback fixed one.
     *
     * @return string|null
     */
    public function get_costcenter(): ?string {
        return $this->costcenter;
    }
}
