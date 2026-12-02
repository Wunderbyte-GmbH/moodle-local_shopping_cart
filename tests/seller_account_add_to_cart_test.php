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
 * Tests for the payment account (seller) checks when adding items to the cart.
 *
 * @package    local_shopping_cart
 * @category   test
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_shopping_cart;

use local_shopping_cart\hook\booking_fee_allowed;
use local_shopping_cart\hook\seller_display_name;
use local_shopping_cart\hook\validate_item_paymentaccount;
use local_shopping_cart\local\cartstore;
use PHPUnit\Framework\Attributes\CoversClass;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/local/shopping_cart/lib.php');

/**
 * Tests for the seller checks of shopping_cart::add_item_to_cart().
 */
#[CoversClass(shopping_cart::class)]
#[CoversClass(local\cartstore::class)]
#[CoversClass(shopping_cart_bookingfee::class)]
#[CoversClass(event\checkout_completed::class)]
final class seller_account_add_to_cart_test extends \advanced_testcase {
    /** @var int Buyer. */
    private int $userid;

    /**
     * Seller items in area option, one payment account per seller, no booking fee.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('allowchooseaccount', 1, 'local_shopping_cart');
        set_config('bookingfee', 0, 'local_shopping_cart');
        set_config('accountid', 1, 'local_shopping_cart');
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
     * With a payment account required per item, an item without one is refused and not added.
     */
    public function test_item_without_account_is_refused(): void {
        set_config('requireitemaccount', 1, 'local_shopping_cart');

        $result = shopping_cart::add_item_to_cart('local_shopping_cart', 'option', 1, $this->userid);

        $this->assertSame(LOCAL_SHOPPING_CART_CARTPARAM_NOPAYMENTACCOUNT, $result['success']);
        $this->assertStringContainsString('1', $result['itemname']);
        $this->assertFalse(cartstore::instance($this->userid)->has_items());
    }

    /**
     * Without the requirement an item without account falls back to the default account (as before).
     */
    public function test_item_without_account_uses_default_without_requirement(): void {
        $result = shopping_cart::add_item_to_cart('local_shopping_cart', 'option', 1, $this->userid);

        $this->assertSame(LOCAL_SHOPPING_CART_CARTPARAM_SUCCESS, $result['success']);
    }

    /**
     * Items of a disabled payment account are refused.
     */
    public function test_item_with_disabled_account_is_refused(): void {
        $this->store_account(1, $this->create_payment_account(['enabled' => 0]));

        $result = shopping_cart::add_item_to_cart('local_shopping_cart', 'option', 1, $this->userid);

        $this->assertSame(LOCAL_SHOPPING_CART_CARTPARAM_NOPAYMENTACCOUNT, $result['success']);
    }

    /**
     * A callback can refuse the account of an item (e.g. a copied option in another provider's course).
     */
    public function test_item_refused_by_validation_hook(): void {
        $this->store_account(1, $this->create_payment_account());
        $this->redirectHook(validate_item_paymentaccount::class, static function (validate_item_paymentaccount $hook): void {
            $hook->set_invalid('Account of another course.');
        });

        $result = shopping_cart::add_item_to_cart('local_shopping_cart', 'option', 1, $this->userid);

        $this->assertSame(LOCAL_SHOPPING_CART_CARTPARAM_NOPAYMENTACCOUNT, $result['success']);
    }

    /**
     * Items of the same seller share the cart.
     */
    public function test_items_of_the_same_seller(): void {
        set_config('requireitemaccount', 1, 'local_shopping_cart');
        $accountid = $this->create_payment_account();
        $this->store_account(1, $accountid);
        $this->store_account(2, $accountid);

        $first = shopping_cart::add_item_to_cart('local_shopping_cart', 'option', 1, $this->userid);
        $second = shopping_cart::add_item_to_cart('local_shopping_cart', 'option', 2, $this->userid);

        $this->assertSame(LOCAL_SHOPPING_CART_CARTPARAM_SUCCESS, $first['success']);
        $this->assertSame(LOCAL_SHOPPING_CART_CARTPARAM_SUCCESS, $second['success']);
        $this->assertSame($accountid, cartstore::instance($this->userid)->get_paymentaccountid());
    }

    /**
     * An item of a second seller is refused; the answer names the seller whose items are in the cart.
     */
    public function test_item_of_another_seller_is_refused_with_seller_name(): void {
        $first = $this->create_payment_account();
        $second = $this->create_payment_account();
        $this->store_account(1, $first);
        $this->store_account(2, $second);
        $this->redirectHook(seller_display_name::class, static function (seller_display_name $hook) use ($first): void {
            if ($hook->paymentaccountid === $first) {
                $hook->set_name('Yoga Anna');
            }
        });

        shopping_cart::add_item_to_cart('local_shopping_cart', 'option', 1, $this->userid);
        $result = shopping_cart::add_item_to_cart('local_shopping_cart', 'option', 2, $this->userid);

        $this->assertSame(LOCAL_SHOPPING_CART_CARTPARAM_PAYMENTACCOUNT, $result['success']);
        $this->assertSame('Yoga Anna', $result['itemname']);
        $this->assertSame($first, cartstore::instance($this->userid)->get_paymentaccountid());
        $this->assertSame(
            'Your cart contains offers from Yoga Anna. Please check out first or empty the cart.',
            get_string('error:paymentaccountsdonotmatchseller', 'local_shopping_cart', $result['itemname'])
        );
    }

    /**
     * Without a seller name the answer has none, so the generic message is shown.
     */
    public function test_item_of_another_seller_without_seller_name(): void {
        $this->store_account(1, $this->create_payment_account());
        $this->store_account(2, $this->create_payment_account());

        shopping_cart::add_item_to_cart('local_shopping_cart', 'option', 1, $this->userid);
        $result = shopping_cart::add_item_to_cart('local_shopping_cart', 'option', 2, $this->userid);

        $this->assertSame(LOCAL_SHOPPING_CART_CARTPARAM_PAYMENTACCOUNT, $result['success']);
        $this->assertSame('', $result['itemname']);
    }

    /**
     * The booking fee is added for sellers that allow it and left out for sellers the hook excludes.
     */
    public function test_booking_fee_depends_on_seller(): void {
        set_config('bookingfee', 3, 'local_shopping_cart');
        $platformpaid = $this->create_payment_account();
        $ownpaypal = $this->create_payment_account();
        $this->store_account(1, $platformpaid);
        $this->store_account(2, $ownpaypal);
        $this->redirectHook(booking_fee_allowed::class, static function (booking_fee_allowed $hook) use ($ownpaypal): void {
            if ($hook->paymentaccountid === $ownpaypal) {
                $hook->disallow();
            }
        });

        shopping_cart::add_item_to_cart('local_shopping_cart', 'option', 1, $this->userid);
        $this->assertTrue($this->has_bookingfee());

        cartstore::instance($this->userid)->delete_all_items();
        shopping_cart::add_item_to_cart('local_shopping_cart', 'option', 2, $this->userid);
        $this->assertFalse($this->has_bookingfee());
    }

    /**
     * The checkout event names the payment account (seller) of the purchase.
     */
    public function test_checkout_completed_carries_accountid(): void {
        $sink = $this->redirectEvents();

        shopping_cart::add_record_to_ledger_table((object)[
            'userid' => $this->userid,
            'itemid' => 1,
            'itemname' => 'Yoga',
            'price' => 100,
            'currency' => 'EUR',
            'componentname' => 'mod_booking',
            'area' => 'option',
            'identifier' => 123456,
            'payment' => LOCAL_SHOPPING_CART_PAYMENT_METHOD_ONLINE,
            'paymentstatus' => LOCAL_SHOPPING_CART_PAYMENT_SUCCESS,
            'accountid' => 7,
            'usermodified' => $this->userid,
        ]);

        $events = array_values(array_filter(
            $sink->get_events(),
            static fn($event) => $event instanceof event\checkout_completed
        ));
        $this->assertCount(1, $events);
        $this->assertSame(7, $events[0]->other['accountid']);
    }

    /**
     * Whether the cart contains the booking fee.
     *
     * @return bool
     */
    private function has_bookingfee(): bool {
        foreach (cartstore::instance($this->userid)->get_items() as $item) {
            if (($item['area'] ?? '') === 'bookingfee') {
                return true;
            }
        }
        return false;
    }

    /**
     * An empty cart has no seller.
     */
    public function test_empty_cart_has_no_seller(): void {
        $this->assertNull(cartstore::instance($this->userid)->get_paymentaccountid());
    }

    /**
     * Stores the payment account of a test item in area option.
     *
     * @param int $itemid Test item id.
     * @param int $paymentaccountid Payment account.
     */
    private function store_account(int $itemid, int $paymentaccountid): void {
        global $DB;
        $DB->insert_record('local_shopping_cart_iteminfo', (object)[
            'itemid' => $itemid,
            'componentname' => 'local_shopping_cart',
            'area' => 'option',
            'json' => json_encode(['paymentaccountid' => $paymentaccountid]),
            'usermodified' => 0,
            'timecreated' => time(),
            'timemodified' => time(),
        ]);
    }

    /**
     * Creates a payment account.
     *
     * @param array $data Account values.
     * @return int Payment account id.
     */
    private function create_payment_account(array $data = []): int {
        /** @var \core_payment_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('core_payment');
        return (int)$generator->create_payment_account($data)->get('id');
    }
}
