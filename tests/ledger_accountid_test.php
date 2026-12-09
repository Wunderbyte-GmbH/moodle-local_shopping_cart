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
 * Tests for the payment account (seller) written to the ledger of a sale.
 *
 * @package    local_shopping_cart
 * @category   test
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_shopping_cart;

use local_shopping_cart\hook\fixed_item_paymentaccount;
use local_shopping_cart\local\seller_account;
use PHPUnit\Framework\Attributes\CoversClass;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/local/shopping_cart/lib.php');

/**
 * Tests that a sold item's ledger row names its seller, found in the sandbox test (#2905).
 */
#[CoversClass(shopping_cart::class)]
#[CoversClass(seller_account::class)]
final class ledger_accountid_test extends \advanced_testcase {
    /** @var int Buyer. */
    private int $userid;

    /**
     * Buyer, and no seller hook that fixes accounts.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $this->userid = (int)$user->id;
        $this->redirectHook(fixed_item_paymentaccount::class, static function (): void {
        });
    }

    /**
     * An online sale is booked to the account of the gateway payment, even if the item names another one.
     */
    public function test_gateway_payment_account_wins(): void {
        $this->store_item_account(5, 11);
        $this->store_payment(600, 22);

        $this->assertSame(22, $this->ledger_accountid($this->sale(5, 600)));
    }

    /**
     * A sale without gateway payment (cashier, credits) is booked to the item's account.
     */
    public function test_without_payment_item_account(): void {
        $this->store_item_account(5, 11);

        $this->assertSame(11, $this->ledger_accountid($this->sale(5, 601)));
    }

    /**
     * Items of the cart itself (booking fee, credits used) carry no seller account.
     */
    public function test_cart_items_have_no_account(): void {
        $this->store_payment(602, 22);
        $sale = $this->sale(5, 602);
        $sale->componentname = 'local_shopping_cart';
        $sale->area = 'bookingfee';

        $this->assertNull($this->ledger_accountid($sale));
    }

    /**
     * An account given by the caller (subscription renewal) is kept, and the checkout event names it.
     */
    public function test_given_account_is_kept(): void {
        $this->store_payment(603, 22);
        $sale = $this->sale(5, 603);
        $sale->accountid = 33;
        $sink = $this->redirectEvents();

        $this->assertSame(33, $this->ledger_accountid($sale));
        $events = array_values(array_filter(
            $sink->get_events(),
            static fn($event) => $event instanceof event\checkout_completed
        ));
        $this->assertCount(1, $events);
        $this->assertSame(33, $events[0]->other['accountid']);
    }

    /**
     * A successful sale of a booking option.
     *
     * @param int $itemid Item id.
     * @param int $identifier Cart identifier.
     * @return \stdClass
     */
    private function sale(int $itemid, int $identifier): \stdClass {
        return (object)[
            'userid' => $this->userid,
            'itemid' => $itemid,
            'itemname' => 'Yoga',
            'price' => 25,
            'currency' => 'EUR',
            'componentname' => 'mod_booking',
            'area' => 'option',
            'identifier' => $identifier,
            'payment' => LOCAL_SHOPPING_CART_PAYMENT_METHOD_ONLINE,
            'paymentstatus' => LOCAL_SHOPPING_CART_PAYMENT_SUCCESS,
            'usermodified' => $this->userid,
        ];
    }

    /**
     * Writes the sale to the ledger and returns the stored account.
     *
     * @param \stdClass $sale
     * @return int|null
     */
    private function ledger_accountid(\stdClass $sale): ?int {
        global $DB;
        shopping_cart::add_record_to_ledger_table($sale);
        $accountid = $DB->get_field(
            'local_shopping_cart_ledger',
            'accountid',
            ['identifier' => $sale->identifier, 'itemid' => $sale->itemid],
            MUST_EXIST
        );
        return $accountid === null ? null : (int)$accountid;
    }

    /**
     * Stores the payment account of a booking option.
     *
     * @param int $itemid Option id.
     * @param int $paymentaccountid Payment account.
     */
    private function store_item_account(int $itemid, int $paymentaccountid): void {
        global $DB;
        $DB->insert_record('local_shopping_cart_iteminfo', (object)[
            'itemid' => $itemid,
            'componentname' => 'mod_booking',
            'area' => 'option',
            'json' => json_encode(['paymentaccountid' => $paymentaccountid]),
            'usermodified' => 0,
            'timecreated' => time(),
            'timemodified' => time(),
        ]);
    }

    /**
     * Stores a gateway payment of a cart.
     *
     * @param int $identifier Cart identifier.
     * @param int $paymentaccountid Payment account the money went to.
     */
    private function store_payment(int $identifier, int $paymentaccountid): void {
        global $DB;
        $DB->insert_record('payments', (object)[
            'component' => 'local_shopping_cart',
            'paymentarea' => 'main',
            'itemid' => $identifier,
            'userid' => $this->userid,
            'amount' => '25',
            'currency' => 'EUR',
            'accountid' => $paymentaccountid,
            'gateway' => 'stripe',
            'timecreated' => time(),
            'timemodified' => time(),
        ]);
    }
}
