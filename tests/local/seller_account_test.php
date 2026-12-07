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
 * Tests for the payment account of an item as seller key.
 *
 * @package    local_shopping_cart
 * @category   test
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_shopping_cart\local;

use local_shopping_cart\hook\booking_fee_allowed;
use local_shopping_cart\hook\fixed_item_paymentaccount;
use local_shopping_cart\hook\seller_display_name;
use local_shopping_cart\hook\validate_item_paymentaccount;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for seller_account.
 */
#[CoversClass(seller_account::class)]
final class seller_account_test extends \advanced_testcase {
    /**
     * Resets the database after each test.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
    }

    /**
     * The explicit payment account of an item is read from its item info; missing or empty means none.
     */
    public function test_get_item_paymentaccountid(): void {
        $this->store_iteminfo(42, ['paymentaccountid' => '7', 'allowinstallment' => 0]);
        $this->store_iteminfo(43, ['paymentaccountid' => 0]);
        $this->store_iteminfo(44, ['allowinstallment' => 1]);

        $this->assertSame(7, seller_account::get_item_paymentaccountid('mod_booking', 'option', 42));
        $this->assertNull(seller_account::get_item_paymentaccountid('mod_booking', 'option', 43));
        $this->assertNull(seller_account::get_item_paymentaccountid('mod_booking', 'option', 44));
        $this->assertNull(seller_account::get_item_paymentaccountid('mod_booking', 'option', 45));
        $this->assertNull(seller_account::get_item_paymentaccountid('mod_booking', 'other', 42));
    }

    /**
     * The fixed account of the seller wins over the stored one; without a fixed account the stored one counts.
     */
    public function test_item_paymentaccountid_prefers_fixed_account(): void {
        $this->store_iteminfo(42, ['paymentaccountid' => 3]);
        $this->store_iteminfo(43, ['paymentaccountid' => 4]);
        $this->redirectHook(fixed_item_paymentaccount::class, static function (fixed_item_paymentaccount $hook): void {
            if ($hook->itemid === 42 || $hook->itemid === 44) {
                $hook->set_paymentaccountid(9);
            }
        });

        $this->assertSame(9, seller_account::item_paymentaccountid('mod_booking', 'option', 42));
        $this->assertSame(4, seller_account::item_paymentaccountid('mod_booking', 'option', 43));
        $this->assertSame(9, seller_account::item_paymentaccountid('mod_booking', 'option', 44));
        $this->assertNull(seller_account::item_paymentaccountid('mod_booking', 'option', 45));
    }

    /**
     * Only existing, enabled and not archived payment accounts are valid.
     */
    public function test_is_valid_checks_the_payment_account(): void {
        $enabled = $this->create_payment_account();
        $disabled = $this->create_payment_account(['enabled' => 0]);
        $archived = $this->create_payment_account(['archived' => 1]);

        $this->assertTrue(seller_account::is_valid($enabled, 'mod_booking', 'option', 42));
        $this->assertFalse(seller_account::is_valid($disabled, 'mod_booking', 'option', 42));
        $this->assertFalse(seller_account::is_valid($archived, 'mod_booking', 'option', 42));
        $this->assertFalse(seller_account::is_valid(987654, 'mod_booking', 'option', 42));
    }

    /**
     * A callback of validate_item_paymentaccount can refuse an account for an item.
     */
    public function test_is_valid_asks_the_hook(): void {
        $accountid = $this->create_payment_account();
        $this->redirectHook(validate_item_paymentaccount::class, static function (validate_item_paymentaccount $hook): void {
            if ($hook->itemid === 43) {
                $hook->set_invalid('Account of another course.');
            }
        });

        $this->assertTrue(seller_account::is_valid($accountid, 'mod_booking', 'option', 42));
        $this->assertFalse(seller_account::is_valid($accountid, 'mod_booking', 'option', 43));
    }

    /**
     * The seller name comes from the hook; without callback there is none.
     */
    public function test_seller_name(): void {
        $this->assertNull(seller_account::seller_name(7));

        $this->redirectHook(seller_display_name::class, static function (seller_display_name $hook): void {
            $hook->set_name('Seller ' . $hook->paymentaccountid);
        });
        $this->assertSame('Seller 7', seller_account::seller_name(7));
    }

    /**
     * The fixed payment account comes from the hook; without callback there is none.
     */
    public function test_fixed_paymentaccountid(): void {
        $context = \context_system::instance();
        $this->assertNull(seller_account::fixed_paymentaccountid('mod_booking', 'option', 42, $context));

        $callback = static function (fixed_item_paymentaccount $hook) use ($context): void {
            if ($hook->context === $context && $hook->itemid === 42) {
                $hook->set_paymentaccountid(9);
            }
        };
        $this->redirectHook(fixed_item_paymentaccount::class, $callback);
        $this->assertSame(9, seller_account::fixed_paymentaccountid('mod_booking', 'option', 42, $context));
        $this->assertNull(seller_account::fixed_paymentaccountid('mod_booking', 'option', 43, $context));
    }

    /**
     * The booking fee is allowed unless the hook disallows it for the account.
     */
    public function test_booking_fee_allowed(): void {
        $this->assertTrue(seller_account::booking_fee_allowed(7));

        $this->redirectHook(booking_fee_allowed::class, static function (booking_fee_allowed $hook): void {
            if ($hook->paymentaccountid === 8) {
                $hook->disallow();
            }
        });
        $this->assertTrue(seller_account::booking_fee_allowed(7));
        $this->assertFalse(seller_account::booking_fee_allowed(8));
    }

    /**
     * The cart is paid through the account of its seller items; items of the cart itself are skipped.
     */
    public function test_cart_paymentaccountid_uses_seller_items(): void {
        set_config('allowchooseaccount', 1, 'local_shopping_cart');
        set_config('accountid', 1, 'local_shopping_cart');
        $accountid = $this->create_payment_account();
        $this->store_iteminfo(42, ['paymentaccountid' => $accountid]);
        $this->store_iteminfo(43, ['paymentaccountid' => $accountid]);

        $items = [
            ['componentname' => 'local_shopping_cart', 'area' => 'bookingfee', 'itemid' => 1, 'itemname' => 'Fee'],
            ['componentname' => 'mod_booking', 'area' => 'option', 'itemid' => 42, 'itemname' => 'Yoga'],
            ['componentname' => 'mod_booking', 'area' => 'option', 'itemid' => 43, 'itemname' => 'Pilates'],
        ];

        $this->assertSame($accountid, seller_account::cart_paymentaccountid($items));
    }

    /**
     * Without seller accounts the default payment account is used (as before).
     */
    public function test_cart_paymentaccountid_falls_back_to_default(): void {
        set_config('accountid', 5, 'local_shopping_cart');

        $items = [['componentname' => 'mod_booking', 'area' => 'option', 'itemid' => 42, 'itemname' => 'Yoga']];

        $this->assertSame(5, seller_account::cart_paymentaccountid($items));
    }

    /**
     * With a payment account required per item, a seller item without one stops the checkout.
     */
    public function test_cart_paymentaccountid_requires_item_account(): void {
        set_config('allowchooseaccount', 1, 'local_shopping_cart');
        set_config('requireitemaccount', 1, 'local_shopping_cart');

        $this->expect_cart_error('error:nopaymentaccount');
        seller_account::cart_paymentaccountid([
            ['componentname' => 'mod_booking', 'area' => 'option', 'itemid' => 42, 'itemname' => 'Yoga'],
        ]);
    }

    /**
     * An account that became invalid after adding the item (e.g. disabled) stops the checkout.
     */
    public function test_cart_paymentaccountid_refuses_invalid_account(): void {
        set_config('allowchooseaccount', 1, 'local_shopping_cart');
        $this->store_iteminfo(42, ['paymentaccountid' => $this->create_payment_account(['enabled' => 0])]);

        $this->expect_cart_error('error:nopaymentaccount');
        seller_account::cart_paymentaccountid([
            ['componentname' => 'mod_booking', 'area' => 'option', 'itemid' => 42, 'itemname' => 'Yoga'],
        ]);
    }

    /**
     * A cart can never pay two sellers.
     */
    public function test_cart_paymentaccountid_refuses_mixed_sellers(): void {
        set_config('allowchooseaccount', 1, 'local_shopping_cart');
        $this->store_iteminfo(42, ['paymentaccountid' => $this->create_payment_account()]);
        $this->store_iteminfo(43, ['paymentaccountid' => $this->create_payment_account()]);

        $this->expect_cart_error('error:paymentaccountsdonotmatch');
        seller_account::cart_paymentaccountid([
            ['componentname' => 'mod_booking', 'area' => 'option', 'itemid' => 42, 'itemname' => 'Yoga'],
            ['componentname' => 'mod_booking', 'area' => 'option', 'itemid' => 43, 'itemname' => 'Pilates'],
        ]);
    }

    /**
     * Without "allow different payment account" nothing is validated (behaviour as before).
     */
    public function test_cart_paymentaccountid_without_choosing_accounts(): void {
        $disabled = $this->create_payment_account(['enabled' => 0]);
        $this->store_iteminfo(42, ['paymentaccountid' => $disabled]);

        $this->assertSame($disabled, seller_account::cart_paymentaccountid([
            ['componentname' => 'mod_booking', 'area' => 'option', 'itemid' => 42, 'itemname' => 'Yoga'],
        ]));
    }

    /**
     * Expects a moodle_exception of local_shopping_cart with the given error code.
     *
     * @param string $errorcode
     */
    private function expect_cart_error(string $errorcode): void {
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string($errorcode, 'local_shopping_cart', 'Yoga'));
    }

    /**
     * Stores the item info of a booking option.
     *
     * @param int $itemid Booking option id.
     * @param array $json Item info values.
     */
    private function store_iteminfo(int $itemid, array $json): void {
        global $DB;
        $DB->insert_record('local_shopping_cart_iteminfo', (object)[
            'itemid' => $itemid,
            'componentname' => 'mod_booking',
            'area' => 'option',
            'json' => json_encode($json),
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
