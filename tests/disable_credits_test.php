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
 * Tests for the setting disablecredits (no customer credits at all).
 *
 * @package    local_shopping_cart
 * @category   test
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_shopping_cart;

use core_payment\helper;
use local_shopping_cart\external\add_item_to_cart;
use local_shopping_cart\external\confirm_cash_payment;
use local_shopping_cart\external\get_history_item;
use local_shopping_cart\local\cartstore;
use PHPUnit\Framework\Attributes\CoversClass;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/local/shopping_cart/lib.php');

/**
 * With disablecredits no code path creates credits; money to be paid back is reported instead.
 */
#[CoversClass(shopping_cart_credits::class)]
#[CoversClass(shopping_cart::class)]
#[CoversClass(event\refund_required::class)]
final class disable_credits_test extends \advanced_testcase {
    /**
     * Resets the database after each test.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
    }

    /**
     * Mandatory clean-up after each test.
     */
    protected function tearDown(): void {
        parent::tearDown();
        cartstore::reset();
    }

    /**
     * Without the setting nothing changes.
     */
    public function test_credits_enabled_by_default(): void {
        $this->assertFalse(shopping_cart_credits::credits_disabled());

        $user = $this->getDataGenerator()->create_user();
        shopping_cart_credits::add_credit((int)$user->id, 10, 'EUR');

        $this->assertEqualsWithDelta(10.0, (float)shopping_cart_credits::get_balance((int)$user->id)[0], 0.001);
    }

    /**
     * No code may add credit while credits are disabled.
     */
    public function test_add_credit_is_refused(): void {
        set_config('disablecredits', 1, 'local_shopping_cart');
        $user = $this->getDataGenerator()->create_user();

        $this->assertTrue(shopping_cart_credits::credits_disabled());
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('error:creditsdisabled', 'local_shopping_cart'));
        shopping_cart_credits::add_credit((int)$user->id, 10, 'EUR');
    }

    /**
     * Existing balances can still be reduced (e.g. paid back by an admin) after credits were disabled.
     */
    public function test_existing_balance_can_be_reduced(): void {
        $user = $this->getDataGenerator()->create_user();
        shopping_cart_credits::add_credit((int)$user->id, 10, 'EUR');
        set_config('disablecredits', 1, 'local_shopping_cart');

        shopping_cart_credits::add_credit((int)$user->id, -10, 'EUR');

        $this->assertEqualsWithDelta(0.0, (float)shopping_cart_credits::get_balance((int)$user->id)[0], 0.001);
    }

    /**
     * An old balance is never used at checkout while credits are disabled.
     */
    public function test_old_balance_is_not_used_at_checkout(): void {
        $user = $this->getDataGenerator()->create_user();
        shopping_cart_credits::add_credit((int)$user->id, 10, 'EUR');
        set_config('disablecredits', 1, 'local_shopping_cart');

        $this->assertSame(0, shopping_cart_credits::use_credit_fallback(1, (int)$user->id));
    }

    /**
     * The cart shows no old balance while credits are disabled.
     */
    public function test_cart_shows_no_old_balance(): void {
        $user = $this->getDataGenerator()->create_user();
        shopping_cart_credits::add_credit((int)$user->id, 10, 'EUR');
        set_config('disablecredits', 1, 'local_shopping_cart');
        cartstore::reset();
        \cache_helper::purge_by_definition('local_shopping_cart', 'cacheshopping');

        $data = cartstore::instance((int)$user->id)->get_data();

        $this->assertEqualsWithDelta(0.0, (float)$data['credit'], 0.001);
        $this->assertEmpty($data['deductible'] ?? 0);
    }

    /**
     * Only cashiers see old balances in the purchase history while credits are disabled.
     */
    public function test_history_shows_old_balance_to_cashiers_only(): void {
        $account = helper::save_payment_account((object)['name' => 'Test 1', 'idnumber' => '']);
        helper::save_payment_gateway((object)['accountid' => $account->get('id'), 'gateway' => 'paypal', 'config' => 'T1']);
        set_config('accountid', $account->get('id'), 'local_shopping_cart');
        $user = $this->getDataGenerator()->create_user();
        shopping_cart_credits::add_credit((int)$user->id, 10, 'EUR');
        set_config('disablecredits', 1, 'local_shopping_cart');

        $this->setUser($user);
        $forcustomer = (new output\shoppingcart_history_list((int)$user->id))->return_list();
        $this->setAdminUser();
        $forcashier = (new output\shoppingcart_history_list((int)$user->id))->return_list();

        $this->assertEmpty($forcustomer['costcentercredits'] ?? []);
        $this->assertNotEmpty($forcashier['costcentercredits'] ?? []);
    }

    /**
     * A cancellation gives no credit; the amount to pay back is reported to the admins instead.
     *
     * @runInSeparateProcess
     */
    public function test_cancellation_reports_refund_instead_of_credit(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        [$price, $historyid] = $this->buy_cancellable_item($user, 1);
        set_config('disablecredits', 1, 'local_shopping_cart');
        $sink = $this->redirectEvents();

        // The cashier cancels and hands back the full price, which would normally become credit.
        $result = shopping_cart::cancel_purchase(1, 'main', (int)$user->id, 'local_shopping_cart', $historyid, $price);

        $this->assertEquals(1, $result['success'], (string)($result['error'] ?? ''));
        $this->assertEqualsWithDelta(0.0, (float)shopping_cart_credits::get_balance((int)$user->id)[0], 0.001);
        $this->assertFalse($DB->record_exists('local_shopping_cart_credits', ['userid' => $user->id]));

        $cancellation = $DB->get_record('local_shopping_cart_ledger', [
            'userid' => $user->id,
            'paymentstatus' => LOCAL_SHOPPING_CART_PAYMENT_CANCELED,
        ]);
        $this->assertEqualsWithDelta(0.0, (float)$cancellation->credits, 0.001);

        $event = $this->refund_required_event($sink);
        $this->assertSame((int)$user->id, (int)$event->relateduserid);
        $this->assertEqualsWithDelta($price, (float)$event->other['amount'], 0.001);
        $this->assertSame('cancellation', $event->other['reason']);
    }

    /**
     * A partial refund gives no credit; the amount to pay back is reported to the admins instead.
     *
     * @runInSeparateProcess
     */
    public function test_partial_refund_reports_refund_instead_of_credit(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        [$price] = $this->buy_cancellable_item($user, 1);
        set_config('disablecredits', 1, 'local_shopping_cart');
        $sink = $this->redirectEvents();
        $refund = round($price / 2, 2);

        $result = shopping_cart::add_partial_refund('local_shopping_cart', 'main', 1, (int)$user->id, $refund, 'Partial');

        $this->assertEquals(1, $result['success']);
        $this->assertEqualsWithDelta(0.0, (float)shopping_cart_credits::get_balance((int)$user->id)[0], 0.001);
        $ledger = $DB->get_record('local_shopping_cart_ledger', [
            'userid' => $user->id,
            'payment' => LOCAL_SHOPPING_CART_PAYMENT_METHOD_PARTIAL_REFUND,
        ]);
        $this->assertEqualsWithDelta(0.0, (float)$ledger->credits, 0.001);

        $event = $this->refund_required_event($sink);
        $this->assertEqualsWithDelta($refund, (float)$event->other['amount'], 0.001);
        $this->assertSame('partialrefund', $event->other['reason']);
    }

    /**
     * A paid item that could not be delivered gives no credit; the amount is reported to the admins instead.
     */
    public function test_undelivered_item_reports_refund_instead_of_credit(): void {
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        set_config('disablecredits', 1, 'local_shopping_cart');
        $sink = $this->redirectEvents();

        shopping_cart::refund_undelivered_item_as_credit(
            ['price' => 25, 'currency' => 'EUR', 'costcenter' => 'Yoga Anna', 'itemid' => 3, 'itemname' => 'Yoga'],
            (int)$user->id
        );

        $this->assertEqualsWithDelta(0.0, (float)shopping_cart_credits::get_balance((int)$user->id)[0], 0.001);
        $event = $this->refund_required_event($sink);
        $this->assertEqualsWithDelta(25.0, (float)$event->other['amount'], 0.001);
        $this->assertSame('Yoga Anna', $event->other['costcenter']);
        $this->assertSame('undelivered', $event->other['reason']);
    }

    /**
     * Returns the single refund_required event of the sink.
     *
     * @param \phpunit_event_sink $sink
     * @return event\refund_required
     */
    private function refund_required_event(\phpunit_event_sink $sink): event\refund_required {
        $events = array_values(array_filter(
            $sink->get_events(),
            static fn($event) => $event instanceof event\refund_required
        ));
        $this->assertCount(1, $events);
        return $events[0];
    }

    /**
     * Buys a cancellable item for the user as cashier.
     *
     * @param \stdClass $user
     * @param int $itemid
     * @return array{0: float, 1: int} Paid price and history id.
     */
    private function buy_cancellable_item(\stdClass $user, int $itemid): array {
        $account = helper::save_payment_account((object)['name' => 'Test 1', 'idnumber' => '']);
        helper::save_payment_gateway(
            (object)['accountid' => $account->get('id'), 'gateway' => 'paypal', 'config' => 'T1']
        );

        $this->setAdminUser();
        $addresult = add_item_to_cart::execute('local_shopping_cart', 'main', $itemid, (int)$user->id);
        $this->assertEquals(1, $addresult['success']);
        $price = (float)$addresult['price'];

        $purchaseresult = confirm_cash_payment::execute((int)$user->id, '3', 'disable credits test purchase');
        $this->assertEquals(1, $purchaseresult['status']);

        $historyitem = get_history_item::execute('local_shopping_cart', 'main', $itemid, (int)$user->id);
        return [$price, (int)$historyitem['id']];
    }
}
