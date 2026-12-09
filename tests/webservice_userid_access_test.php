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

use advanced_testcase;
use context_system;
use core_payment\helper;
use local_shopping_cart\external\add_item_to_cart;
use local_shopping_cart\external\cancel_purchase;
use local_shopping_cart\external\confirm_cash_payment;
use local_shopping_cart\external\decrease_number_of_item;
use local_shopping_cart\external\delete_all_items_from_cart;
use local_shopping_cart\external\delete_item_from_cart;
use local_shopping_cart\external\get_history_item;
use local_shopping_cart\external\get_history_items;
use local_shopping_cart\external\get_price;
use local_shopping_cart\external\get_quota_consumed;
use local_shopping_cart\external\get_shopping_cart_items;
use local_shopping_cart\external\increase_number_of_item;
use local_shopping_cart\external\mark_for_rebooking;
use local_shopping_cart\external\reload_history;
use local_shopping_cart\local\cartstore;
use moodle_exception;
use stdClass;

/**
 * The web services of the cart work on the cart and history of the logged-in user only,
 * a cashier works on those of any user.
 *
 * @package    local_shopping_cart
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \local_shopping_cart\shopping_cart::get_userid_for_webservice
 */
final class webservice_userid_access_test extends advanced_testcase {
    /**
     * Set up the test environment.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
    }

    /**
     * Clean up the cart cache.
     */
    protected function tearDown(): void {
        parent::tearDown();
        cartstore::reset();
        \cache_helper::purge_by_definition('local_shopping_cart', 'cacheshopping');
        unset($_GET['_buyforuser_']);
    }

    /**
     * A user without the cashier capability cannot read, change or pay the cart of another user,
     * nor read or change their history, through any web service.
     *
     * @runInSeparateProcess
     */
    public function test_user_cannot_use_cart_of_another_user(): void {
        global $DB;

        $victim = $this->getDataGenerator()->create_user();
        $attacker = $this->getDataGenerator()->create_user();

        // The victim has credit and an item in the cart.
        shopping_cart_credits::add_credit((int)$victim->id, 100, 'EUR');
        $this->setUser($victim);
        add_item_to_cart::execute('local_shopping_cart', 'main', 42, 0);
        $this->assertSame([42], $this->itemids((int)$victim->id));

        $this->setUser($attacker);
        $victimid = (int)$victim->id;
        $calls = [
            'get_shopping_cart_items' => fn() => get_shopping_cart_items::execute($victimid),
            'add_item_to_cart' => fn() => add_item_to_cart::execute('local_shopping_cart', 'main', 777, $victimid),
            'delete_item_from_cart' => fn() => delete_item_from_cart::execute('local_shopping_cart', 'main', 42, $victimid),
            'increase_number_of_item' => fn() => increase_number_of_item::execute('local_shopping_cart', 'main', 42, $victimid),
            'decrease_number_of_item' => fn() => decrease_number_of_item::execute('local_shopping_cart', 'main', 42, $victimid),
            'delete_all_items_from_cart' => fn() => delete_all_items_from_cart::execute($victimid),
            'get_price' => fn() => get_price::execute($victimid, 1, 0),
            'confirm_cash_payment' => fn() => confirm_cash_payment::execute(
                $victimid,
                LOCAL_SHOPPING_CART_PAYMENT_METHOD_CREDITS
            ),
            'get_history_items' => fn() => get_history_items::execute($victimid),
            'reload_history' => fn() => reload_history::execute($victimid),
            'get_history_item' => fn() => get_history_item::execute('local_shopping_cart', 'main', 42, $victimid),
            'get_quota_consumed' => fn() => get_quota_consumed::execute('local_shopping_cart', 'main', 42, $victimid, 0),
            'mark_for_rebooking' => fn() => mark_for_rebooking::execute(1, $victimid),
            'cancel_purchase' => fn() => cancel_purchase::execute('local_shopping_cart', 'main', 42, $victimid, 0, 0),
        ];
        $letthrough = [];
        foreach ($calls as $name => $call) {
            try {
                $call();
                $letthrough[] = $name;
            } catch (moodle_exception $e) {
                // Refused, as it must be.
                continue;
            } catch (\Throwable $e) {
                $letthrough[] = $name . ' (' . get_class($e) . ')';
            }
        }

        $this->assertSame([], $letthrough, 'These web services accept the id of another user.');

        // Nothing of the victim has changed.
        $this->assertSame([42], $this->itemids($victimid));
        [$balance] = shopping_cart_credits::get_balance($victimid);
        $this->assertEquals(100, $balance);
        $this->assertFalse($DB->record_exists('local_shopping_cart_history', ['userid' => $victimid]));
    }

    /**
     * A user still works on the own cart, with the id 0 or with the own id.
     *
     * @runInSeparateProcess
     */
    public function test_user_works_on_own_cart(): void {
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        add_item_to_cart::execute('local_shopping_cart', 'main', 1, 0);
        add_item_to_cart::execute('local_shopping_cart', 'main', 2, (int)$user->id);
        $this->assertSame(2, get_shopping_cart_items::execute(0)['count']);
        $this->assertSame(2, get_shopping_cart_items::execute((int)$user->id)['count']);

        delete_item_from_cart::execute('local_shopping_cart', 'main', 1, (int)$user->id);
        $this->assertSame([2], $this->itemids((int)$user->id));

        // A negative id without the cashier capability means the own cart.
        $this->assertSame(1, get_shopping_cart_items::execute(-1)['count']);
    }

    /**
     * A cashier works on the cart of another user, with the id of the user or with -1 and the
     * user the cashier buys for, and can pay it.
     *
     * @runInSeparateProcess
     */
    public function test_cashier_works_on_cart_of_another_user(): void {
        global $DB;

        $customer = $this->getDataGenerator()->create_user();
        $cashier = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('local/shopping_cart:cashier', CAP_ALLOW, $roleid, context_system::instance()->id);
        role_assign($roleid, $cashier->id, context_system::instance()->id);

        $account = helper::save_payment_account((object)['name' => 'Test', 'idnumber' => '']);
        helper::save_payment_gateway((object)['accountid' => $account->get('id'), 'gateway' => 'paypal', 'config' => 'T1']);
        set_config('accountid', $account->get('id'), 'local_shopping_cart');

        $this->setUser($cashier);
        $customerid = (int)$customer->id;

        add_item_to_cart::execute('local_shopping_cart', 'main', 1, $customerid);
        add_item_to_cart::execute('local_shopping_cart', 'main', 2, $customerid);
        $this->assertSame([1, 2], $this->itemids($customerid));
        $this->assertSame(2, get_shopping_cart_items::execute($customerid)['count']);
        $this->assertSame(0, get_shopping_cart_items::execute(0)['count'], 'The own cart of the cashier is empty.');

        // The cashier page passes -1 and the user in _buyforuser_.
        $_GET['_buyforuser_'] = $customerid;
        $this->assertSame(2, get_shopping_cart_items::execute(-1)['count']);

        delete_item_from_cart::execute('local_shopping_cart', 'main', 1, $customerid);
        $this->assertSame([2], $this->itemids($customerid));
        get_price::execute($customerid, 0, 0);

        $result = confirm_cash_payment::execute($customerid, LOCAL_SHOPPING_CART_PAYMENT_METHOD_CASHIER_CASH);
        $this->assertSame(1, (int)$result['status']);
        $this->assertTrue($DB->record_exists('local_shopping_cart_history', ['userid' => $customerid, 'itemid' => 2]));
        $this->assertNotEmpty(get_history_items::execute($customerid));
    }

    /**
     * The ids of the items in the cart of a user.
     *
     * @param int $userid
     * @return int[]
     */
    private function itemids(int $userid): array {
        cartstore::reset();
        $items = cartstore::instance($userid)->get_items();
        $ids = array_map(fn($item) => (int)$item['itemid'], array_values($items));
        sort($ids);
        return $ids;
    }
}
