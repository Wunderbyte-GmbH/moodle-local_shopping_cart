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
use core_external\external_api;
use core_payment\helper;
use core_payment\helper_test;
use local_shopping_cart\external\add_item_to_cart;
use local_shopping_cart\external\cancel_purchase;
use local_shopping_cart\external\confirm_cash_payment;
use local_shopping_cart\external\get_history_item;
use local_shopping_cart\external\reload_history;
use local_shopping_cart\local\cartstore;

/**
 * phpUnit cartitem_test class definitions.
 *
 * @package    local_shopping_cart
 * @category   test
 * @copyright  2022 Wunderbyte Gmbh <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class shopping_cart_buy_and_cancel_test extends advanced_testcase {
    /**
     * Set up the test environment.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
    }

    /**
     * Mandatory clean-up after each test.
     */
    public function tearDown(): void {
        parent::tearDown();
        // Mandatory clean-up.
        cartstore::reset();
    }

    /**
     * Data provider for shopping cart tests.
     *
     * @return array
     */
    public static function shoppingcartprovider(): array {
        return [
            'basic item test' => [
                'component' => 'local_shopping_cart',
                'area' => 'testarea',
                'itemid' => 1,
                'itemname' => 'my test item',
                'userid' => 0,
                'paymenttype' => 3,
                'annotation' => 'test purchase',
                'discount' => ['percent' => 10, 'absolute' => 0],
                'historyid' => 1001,
                'credit' => 50.00,

            ],
            'another item test' => [
                'component' => 'local_shopping_cart',
                'area' => 'otherarea',
                'itemid' => 2,
                'itemname' => 'my test item',
                'userid' => 0,
                'paymenttype' => 3,
                'annotation' => 'another test purchase',
                'discount' => ['percent' => 0, 'absolute' => 5],
                'historyid' => 1002,
                'credit' => 25.00,
            ],
        ];
    }

    /**
     * Function to test puchase and cancelation.
     *
     * @param string $component
     * @param string $area
     * @param int $itemid
     * @param string $itemname
     * @param int $userid
     * @param int $paymenttype
     * @param string $annotation
     * @param array $discount
     * @param int $historyid
     * @param float $credit
     *
     * @covers \local_shopping_cart\shopping_cart
     * @dataProvider shoppingcartprovider
     * @runInSeparateProcess
     * @return void
     */
    public function test_shoppingcart(
        string $component,
        string $area,
        int $itemid,
        string $itemname,
        int $userid,
        int $paymenttype,
        string $annotation,
        array $discount,
        int $historyid,
        float $credit
    ): void {
        global $DB;

        $user = $this->getDataGenerator()->create_user();

        $this->setUser($user);

        $this->resetAfterTest();

        $account = helper::save_payment_account((object)['name' => 'Test 1', 'idnumber' => '']);
        $gateway = helper::save_payment_gateway(
            (object)['accountid' => $account->get('id'), 'gateway' => 'paypal', 'config' => 'T1']
        );

        // Step 1: Add item to cart.
        $addresult = add_item_to_cart::execute($component, $area, $itemid, $userid);
        $this->assertArrayHasKey('success', $addresult);
        $this->assertEquals($addresult['success'], 1, 'Item was not successfully added to cart.');

        $price = $addresult['price'];
        $originalprice = $price;

        // Step 2: Apply discount.
        $this->setAdminUser();
        $cartstore = cartstore::instance($user->id);
        $cartstore->add_discount_to_item(
            $component,
            $area,
            $itemid,
            $discount['percent'],
            $discount['absolute']
        );

        // Check if discount is applied (mocked or verified result).
        $cartitems = $cartstore->get_items();
        $this->assertNotEmpty($cartitems, 'Cart items should not be empty after adding.');

        $cartitem = reset($cartitems);

        if (!empty($discount['percent'])) {
            $price = $price * ((100 - $discount['percent']) / 100);
            $this->assertEquals($price, $cartitem['price']);
        } else if (!empty($discount['absolute'])) {
            $price -= $discount['absolute'];
            $this->assertEquals($price, $cartitem['price']);
        }

        // Step 3: Confirm purchase.
        $purchaseresult = confirm_cash_payment::execute($user->id, $paymenttype, $annotation);
        $this->assertArrayHasKey('status', $purchaseresult);
        $this->assertEquals($purchaseresult['status'], 1, 'Purchase was not successfully confirmed.');

        $historyitem = get_history_item::execute($component, $area, $itemid, $user->id);

        // Test discount.
        $historyitemidentifier = $DB->get_field('local_shopping_cart_history', 'identifier', ['id' => $historyitem['id']]);
        $ledgeritems = shopping_cart_history::return_data_from_ledger_via_identifier($historyitemidentifier);
        $ledgeritem = reset($ledgeritems);
        $discount = (float) $ledgeritem->discount;
        $this->assertEquals($discount, $originalprice - $price, 'Discount was not applied correctly.');

        // Step 4: Cancel purchase.
        $cancelresult = cancel_purchase::execute($component, $area, $itemid, $user->id, $historyitem['id'], 0);

        // When we cancel, the ledger record will get a different identifier than the history item.
        $ledgerrecordcancelled = $DB->get_record(
            'local_shopping_cart_ledger',
            [
                'schistoryid' => $historyitem['id'],
                'paymentstatus' => LOCAL_SHOPPING_CART_PAYMENT_CANCELED,
            ]
        );
        $this->assertNotEquals(
            $ledgerrecordcancelled->identifier,
            $historyitemidentifier,
            'Identifier was not changed but should be changed for cancelled ledger record.'
        );

        $this->assertArrayHasKey('success', $cancelresult);
        $this->assertEquals($cancelresult['success'], 1, 'Purchase was not successfully canceled.');
    }

    /**
     * Buys a cancellable ("main" area) item for the given user as cashier and returns
     * the paid price and the history id, so the self-cancellation tests can build on it.
     *
     * @param \stdClass $user
     * @param int $itemid
     * @return array{0: float, 1: int} [paid price, history id]
     */
    private function buy_cancellable_item(\stdClass $user, int $itemid): array {
        $account = helper::save_payment_account((object)['name' => 'Test 1', 'idnumber' => '']);
        helper::save_payment_gateway(
            (object)['accountid' => $account->get('id'), 'gateway' => 'paypal', 'config' => 'T1']
        );

        // The "main" area items are flagged cancellable by the service provider, which is
        // what allows a non-cashier user to cancel her own purchase.
        $this->setAdminUser();
        $addresult = add_item_to_cart::execute('local_shopping_cart', 'main', $itemid, $user->id);
        $this->assertEquals(1, $addresult['success'], 'Item was not added to cart.');
        $price = (float) $addresult['price'];

        $purchaseresult = confirm_cash_payment::execute($user->id, 3, 'cancel test purchase');
        $this->assertEquals(1, $purchaseresult['status'], 'Purchase was not confirmed.');

        $historyitem = get_history_item::execute('local_shopping_cart', 'main', $itemid, $user->id);
        return [$price, (int) $historyitem['id']];
    }

    /**
     * A self-cancellation without a cancelation fee refunds the full paid price as credit.
     *
     * @covers \local_shopping_cart\shopping_cart::cancel_purchase
     * @runInSeparateProcess
     * @return void
     */
    public function test_self_cancel_refunds_full_price(): void {
        global $DB;

        $user = $this->getDataGenerator()->create_user();
        [$price, $historyid] = $this->buy_cancellable_item($user, 1);

        // No cancelation fee configured.
        set_config('cancelationfee', 0, 'local_shopping_cart');

        // Cancel as the user herself.
        $this->setUser($user);
        $cancelresult = shopping_cart::cancel_purchase(1, 'main', $user->id, 'local_shopping_cart', $historyid, 0.0);
        $this->assertEquals(1, $cancelresult['success'], 'Self-cancellation did not succeed.');

        // The full paid price must be refunded into the user's credit balance.
        $balance = shopping_cart_credits::get_balance($user->id);
        $this->assertEqualsWithDelta($price, (float) $balance[0], 0.001, 'Full paid price should be refunded as credit.');

        // The cancelled ledger record documents the refund and a zero fee.
        $ledger = $DB->get_record('local_shopping_cart_ledger', [
            'schistoryid' => $historyid,
            'paymentstatus' => LOCAL_SHOPPING_CART_PAYMENT_CANCELED,
        ]);
        $this->assertEqualsWithDelta($price, (float) $ledger->credits, 0.001, 'Ledger credits should equal the refund.');
        $this->assertEqualsWithDelta(0.0, (float) $ledger->fee, 0.001, 'Ledger fee should be zero without a cancelation fee.');
    }

    /**
     * A self-cancellation with a configured cancelation fee refunds price minus the fee.
     *
     * @covers \local_shopping_cart\shopping_cart::cancel_purchase
     * @runInSeparateProcess
     * @return void
     */
    public function test_self_cancel_with_fee_refunds_price_minus_fee(): void {
        global $DB;

        $cancelationfee = 3.0;

        $user = $this->getDataGenerator()->create_user();
        [$price, $historyid] = $this->buy_cancellable_item($user, 1);

        // Activate a cancelation fee; it is deducted automatically on self-cancellation.
        set_config('cancelationfee', $cancelationfee, 'local_shopping_cart');

        $this->setUser($user);
        $cancelresult = shopping_cart::cancel_purchase(1, 'main', $user->id, 'local_shopping_cart', $historyid, 0.0);
        $this->assertEquals(1, $cancelresult['success'], 'Self-cancellation did not succeed.');

        // Refund must be the paid price minus the cancelation fee.
        $expectedrefund = $price - $cancelationfee;
        $balance = shopping_cart_credits::get_balance($user->id);
        $this->assertEqualsWithDelta($expectedrefund, (float) $balance[0], 0.001, 'Refund should be price minus cancelation fee.');

        // The cancelled ledger record documents both the net refund and the deducted fee.
        $ledger = $DB->get_record('local_shopping_cart_ledger', [
            'schistoryid' => $historyid,
            'paymentstatus' => LOCAL_SHOPPING_CART_PAYMENT_CANCELED,
        ]);
        $this->assertEqualsWithDelta($expectedrefund, (float) $ledger->credits, 0.001, 'Ledger credits should equal net refund.');
        $this->assertEqualsWithDelta($cancelationfee, (float) $ledger->fee, 0.001, 'Ledger fee should equal cancelation fee.');
    }

    /**
     * The cancel dialog reads the rounding flags from get_history_item. With rounding switched off
     * both flags must be 0 (the call used to read properties that were never set), and each flag
     * must follow its own setting.
     *
     * @covers \local_shopping_cart\external\get_history_item::execute
     * @covers \local_shopping_cart\output\shoppingcart_history_list::add_round_config
     * @runInSeparateProcess
     * @return void
     */
    public function test_get_history_item_returns_round_flags_from_settings(): void {
        $user = $this->getDataGenerator()->create_user();
        $this->buy_cancellable_item($user, 1);

        set_config('rounddiscounts', 0, 'local_shopping_cart');
        set_config('roundrefundamount', 0, 'local_shopping_cart');

        $item = get_history_item::execute('local_shopping_cart', 'main', 1, $user->id);
        $this->assertEquals(1, $item['success']);
        $this->assertSame(0, $item['round'], 'Round discounts is off, so round must be 0.');
        $this->assertSame(0, $item['roundrefundamount'], 'Round the refund amount is off, so the flag must be 0.');

        set_config('roundrefundamount', 1, 'local_shopping_cart');

        $item = get_history_item::execute('local_shopping_cart', 'main', 1, $user->id);
        $this->assertSame(0, $item['round'], 'Round discounts is still off.');
        $this->assertSame(1, $item['roundrefundamount'], 'Round the refund amount is on, so the flag must be 1.');
    }

    /**
     * The cart page loads the purchase history with the reload_history web service. Its answer must
     * pass Moodle's check of the declared return structure - also with a cancelled purchase (which
     * carries a link to its cancel confirmation) and with rounding switched off.
     *
     * @covers \local_shopping_cart\external\reload_history::execute
     * @covers \local_shopping_cart\output\shoppingcart_history_list::return_list
     * @runInSeparateProcess
     * @return void
     */
    public function test_reload_history_is_valid_with_cancelled_purchase(): void {
        global $DB;

        $user = $this->getDataGenerator()->create_user();
        [, $historyid] = $this->buy_cancellable_item($user, 1);

        // The history list needs the payment account in the cart settings.
        $accountid = $DB->get_field('payment_accounts', 'id', ['name' => 'Test 1'], MUST_EXIST);
        set_config('accountid', $accountid, 'local_shopping_cart');
        set_config('cancelationfee', 0, 'local_shopping_cart');
        set_config('rounddiscounts', 0, 'local_shopping_cart');
        set_config('roundrefundamount', 0, 'local_shopping_cart');

        $this->setUser($user);
        $cancelresult = shopping_cart::cancel_purchase(1, 'main', $user->id, 'local_shopping_cart', $historyid, 0.0);
        $this->assertEquals(1, $cancelresult['success'], 'Self-cancellation did not succeed.');

        // The web service layer runs exactly this check on the answer. It used to throw
        // "Invalid response value detected" for a cancelled purchase and with rounding off.
        $result = external_api::clean_returnvalue(reload_history::execute_returns(), reload_history::execute(0));

        $items = array_values(array_filter($result['historyitems'], fn($item) => (int)$item['id'] === $historyid));
        $this->assertCount(1, $items, 'The cancelled purchase must be in the list.');
        $item = $items[0];

        $this->assertTrue($item['canceled']);
        $this->assertStringContainsString(
            '/local/shopping_cart/receipt.php',
            $item['cancelconfirmation']['cancelconfirmationurl'],
            'The cancel confirmation link must be returned as a string.'
        );
        $this->assertSame(0, $item['round']);
    }

    /**
     * Moodle drops every value of a web service answer that is not declared. The history template on
     * the cart page needs the details the history list adds (purchase date, partial refunds, the
     * "show" switches and the keys of the collapsible sections), so reload_history must keep them -
     * otherwise the cart tab shows less than My bookings, and with sections all of them share one id.
     *
     * @covers \local_shopping_cart\external\reload_history::execute_returns
     * @covers \local_shopping_cart\external\get_history_items::execute_returns
     * @runInSeparateProcess
     * @return void
     */
    public function test_reload_history_keeps_the_details_of_the_history_list(): void {
        global $DB;

        $user = $this->getDataGenerator()->create_user();
        [$price, $historyid] = $this->buy_cancellable_item($user, 1);

        $accountid = $DB->get_field('payment_accounts', 'id', ['name' => 'Test 1'], MUST_EXIST);
        set_config('accountid', $accountid, 'local_shopping_cart');
        set_config('roundrefundamount', 1, 'local_shopping_cart');
        set_config('schistorysections', 1, 'local_shopping_cart');
        set_config('schistorysectionsstartingmonth', 1, 'local_shopping_cart');
        set_config('schistorysectionsinterval', 1, 'local_shopping_cart');
        set_config('schistoryshowcanceluntil', 1, 'local_shopping_cart');
        set_config('schistoryshowserviceperiod', 1, 'local_shopping_cart');

        // A partial refund (what releasing a single slot does) adds the refund details to the item.
        $this->setUser($user);
        $refund = shopping_cart::add_partial_refund('local_shopping_cart', 'main', 1, $user->id, round($price / 2, 2), 'Test');
        $this->assertEquals(1, $refund['success'], 'Partial refund did not succeed.');

        $result = external_api::clean_returnvalue(reload_history::execute_returns(), reload_history::execute(0));

        $items = array_values(array_filter($result['historyitems'], fn($item) => (int)$item['id'] === $historyid));
        $this->assertCount(1, $items, 'The purchase must be in the list.');
        $item = $items[0];
        $this->assertNotEmpty($item['timecreatedrendered'], 'The purchase date must not be dropped.');
        $this->assertSame(1, $item['roundrefundamount'], 'The cancel button needs the rounding flag.');
        $this->assertNotEmpty($item['partiallyrefunded'], 'The refunded sum must not be dropped.');
        $this->assertCount(1, $item['partialrefunds'], 'The single refund must not be dropped.');

        $this->assertTrue($result['showcanceluntil']);
        $this->assertTrue($result['showserviceperiod']);

        $this->assertNotEmpty($result['structuredhistoryitems'], 'With sections on, the items come in sections.');
        $section = $result['structuredhistoryitems'][0];
        $this->assertNotEmpty($section['dateintervalkey'], 'Each section needs its key, it is the id of the collapse.');
        $this->assertTrue($section['firstsection'], 'The first section is the one open at start.');
    }
}
