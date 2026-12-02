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

/**
 * Tests for the fixed cost center of items (one cost center per provider).
 *
 * @package    local_shopping_cart
 * @category   test
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_shopping_cart;

use local_shopping_cart\hook\fixed_item_costcenter;
use local_shopping_cart\local\cartstore;
use local_shopping_cart\local\seller_account;
use PHPUnit\Framework\Attributes\CoversClass;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/local/shopping_cart/lib.php');

/**
 * Tests for the hook fixed_item_costcenter when adding items to the cart.
 */
#[CoversClass(shopping_cart::class)]
#[CoversClass(seller_account::class)]
#[CoversClass(fixed_item_costcenter::class)]
final class fixed_costcenter_test extends \advanced_testcase {
    /** @var int Buyer. */
    private int $userid;

    /**
     * No booking fee, a buyer.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('bookingfee', 0, 'local_shopping_cart');
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $this->userid = (int)$user->id;
    }

    /**
     * Mandatory clean-up after each test.
     */
    protected function tearDown(): void {
        parent::tearDown();
        cartstore::reset();
        \cache_helper::purge_by_definition('local_shopping_cart', 'cacheshopping');
    }

    /**
     * Without a callback the component's cost center is kept.
     */
    public function test_component_cost_center_without_hook(): void {
        shopping_cart::add_item_to_cart('local_shopping_cart', 'option', 6, $this->userid);

        $this->assertSame(['CostCenter1'], $this->costcenters_in_cart());
    }

    /**
     * A fixed cost center replaces the one the component gives the item.
     */
    public function test_fixed_cost_center_replaces_component_cost_center(): void {
        $this->fix(['6' => 'Yoga Anna']);

        $result = shopping_cart::add_item_to_cart('local_shopping_cart', 'option', 6, $this->userid);

        $this->assertSame(LOCAL_SHOPPING_CART_CARTPARAM_SUCCESS, $result['success']);
        $this->assertSame(['Yoga Anna'], $this->costcenters_in_cart());
    }

    /**
     * Items of the same provider share the cart even if the component gives them different cost centers.
     */
    public function test_items_of_the_same_provider_share_the_cart(): void {
        $this->fix(['6' => 'Yoga Anna', '7' => 'Yoga Anna']);

        shopping_cart::add_item_to_cart('local_shopping_cart', 'option', 6, $this->userid);
        $result = shopping_cart::add_item_to_cart('local_shopping_cart', 'option', 7, $this->userid);

        $this->assertSame(LOCAL_SHOPPING_CART_CARTPARAM_SUCCESS, $result['success']);
        $this->assertSame(['Yoga Anna', 'Yoga Anna'], $this->costcenters_in_cart());
    }

    /**
     * Items of different providers are refused even if the component gives them the same cost center.
     */
    public function test_items_of_different_providers_are_refused(): void {
        $this->fix(['7' => 'Yoga Anna', '8' => 'Pilates Paul']);

        shopping_cart::add_item_to_cart('local_shopping_cart', 'option', 7, $this->userid);
        $result = shopping_cart::add_item_to_cart('local_shopping_cart', 'option', 8, $this->userid);

        $this->assertSame(LOCAL_SHOPPING_CART_CARTPARAM_COSTCENTER, $result['success']);
        $this->assertSame(['Yoga Anna'], $this->costcenters_in_cart());
    }

    /**
     * Fixes cost centers per item id.
     *
     * @param array $costcenters Cost center per item id.
     */
    private function fix(array $costcenters): void {
        $this->redirectHook(
            fixed_item_costcenter::class,
            static function (fixed_item_costcenter $hook) use ($costcenters): void {
                if (isset($costcenters[(string)$hook->itemid])) {
                    $hook->set_costcenter($costcenters[(string)$hook->itemid]);
                }
            }
        );
    }

    /**
     * Cost centers of the items in the cart.
     *
     * @return string[]
     */
    private function costcenters_in_cart(): array {
        $costcenters = [];
        foreach (cartstore::instance($this->userid)->get_items() as $item) {
            $costcenters[] = (string)($item['costcenter'] ?? '');
        }
        return $costcenters;
    }
}
