<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace local_shopping_cart;

use local_shopping_cart\local\cartstore;

/**
 * Tests for the clean-up task of the shopping cart (delete_item_task) and the area of its item.
 *
 * @package    local_shopping_cart
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class delete_item_task_area_test extends \advanced_testcase {
    /**
     * Setup function.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest(true);

        /** @var \core_payment_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('core_payment');
        $account = $generator->create_payment_account(['name' => 'Account1']);
        set_config('accountid', $account->get('id'), 'local_shopping_cart');
    }

    /**
     * Mandatory clean-up after each test.
     */
    public function tearDown(): void {
        parent::tearDown();
        cartstore::reset();
        \cache_helper::purge_by_definition('local_shopping_cart', 'cacheshopping');
    }

    /**
     * The clean-up task of a cart item has the area of the item, so it removes exactly this item.
     *
     * Regression test: the area of every task was "option". The task of an item of another area removed
     * nothing from the cart and unloaded the item "option" with the same id in the component instead
     * (e.g. in mod_booking a booking option instead of a subbooking, which then stayed reserved).
     *
     * @covers \local_shopping_cart\shopping_cart::add_or_reschedule_addhoc_tasks
     * @covers \local_shopping_cart\task\delete_item_task
     */
    public function test_delete_item_task_uses_the_area_of_the_item(): void {
        global $DB;

        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        shopping_cart::add_item_to_cart('local_shopping_cart', 'testitem', 1, $user->id);
        $this->assertArrayHasKey('local_shopping_cart-testitem-1', cartstore::instance($user->id)->get_items());

        $records = $DB->get_records('task_adhoc', ['classname' => '\local_shopping_cart\task\delete_item_task']);
        $this->assertCount(1, $records);
        $record = reset($records);
        $this->assertSame('testitem', json_decode($record->customdata)->area);

        // The cart expired without payment: the task removes the item from the cart.
        $this->expectOutputRegex('/Deleted item 1 in area "testitem" from local_shopping_cart/');
        \core\task\manager::adhoc_task_from_record($record)->execute();

        $this->assertArrayNotHasKey('local_shopping_cart-testitem-1', cartstore::instance($user->id)->get_items());
    }
}
