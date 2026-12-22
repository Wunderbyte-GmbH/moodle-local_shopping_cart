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
 * Tests for the cart name shown in Stripe Checkout.
 *
 * @package    local_shopping_cart
 * @category   test
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_shopping_cart;

use local_shopping_cart\local\cartstore;
use local_shopping_cart\local\purchase_name;
use paygw_stripe\hook\purchase_description as stripe_purchase_description;
use PHPUnit\Framework\Attributes\CoversClass;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/local/shopping_cart/lib.php');

/**
 * The cart is named by its items instead of "local_shopping_cart / main / <id>" (#2905).
 */
#[CoversClass(purchase_name::class)]
final class purchase_name_test extends \advanced_testcase {
    /**
     * Reset after each test.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
    }

    /**
     * One item: its name.
     */
    public function test_one_item(): void {
        $this->assertSame('Yoga Basics', purchase_name::from_items([$this->item('Yoga Basics')]));
    }

    /**
     * Several items: the first, and how many more.
     */
    public function test_several_items(): void {
        $name = purchase_name::from_items([$this->item('Yoga Basics'), $this->item('Pilates'), $this->item('Tai Chi')]);
        $this->assertSame(get_string('purchasenamemore', 'local_shopping_cart', (object)[
            'name' => 'Yoga Basics',
            'more' => 2,
        ]), $name);
    }

    /**
     * Fees do not count while something else is in the cart, and are used if nothing else is.
     */
    public function test_fees_only_without_other_items(): void {
        $fee = $this->item('Booking fee', 'local_shopping_cart', 'bookingfee');
        $this->assertSame('Yoga Basics', purchase_name::from_items([$fee, $this->item('Yoga Basics')]));
        $this->assertSame('Booking fee', purchase_name::from_items([$fee]));
    }

    /**
     * Markup is removed, empty names are skipped, an unnamed cart has no name.
     */
    public function test_plain_text_and_empty_names(): void {
        $this->assertSame('Yoga', purchase_name::from_items([$this->item(''), $this->item('<b>Yoga</b>')]));
        $this->assertNull(purchase_name::from_items([$this->item(' ')]));
        $this->assertNull(purchase_name::from_items([]));
    }

    /**
     * Stripe asks through its hook and gets the name of the cart charged for the identifier.
     */
    public function test_stripe_hook_names_the_cart(): void {
        if (!class_exists(stripe_purchase_description::class)) {
            $this->markTestSkipped('The Stripe gateway (paygw_stripe) with the purchase_description hook is not installed.');
        }
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $account = $this->getDataGenerator()->get_plugin_generator('core_payment')->create_payment_account(['name' => 'Stripe']);
        set_config('accountid', $account->get('id'), 'local_shopping_cart');
        shopping_cart::add_item_to_cart('local_shopping_cart', 'main', 1, -1);
        $cartstore = cartstore::instance((int)$user->id);
        $data = $cartstore->get_localized_data();
        $cartstore->get_expanded_checkout_data($data);
        $itemname = (string)reset($data['items'])['itemname'];

        $hook = new stripe_purchase_description('local_shopping_cart', 'main', (int)$data['identifier']);
        purchase_name::stripe_purchase_description($hook);

        $this->assertNotSame('', $itemname);
        $this->assertSame($itemname, $hook->get_description());
    }

    /**
     * Other components and unknown carts get no answer.
     */
    public function test_stripe_hook_ignores_others(): void {
        if (!class_exists(stripe_purchase_description::class)) {
            $this->markTestSkipped('The Stripe gateway (paygw_stripe) with the purchase_description hook is not installed.');
        }
        $this->setUser($this->getDataGenerator()->create_user());
        $other = new stripe_purchase_description('mod_example', 'main', 1);
        purchase_name::stripe_purchase_description($other);
        $this->assertNull($other->get_description());

        $unknown = new stripe_purchase_description('local_shopping_cart', 'main', 987654);
        purchase_name::stripe_purchase_description($unknown);
        $this->assertNull($unknown->get_description());
    }

    /**
     * A cart item.
     *
     * @param string $name
     * @param string $component
     * @param string $area
     * @return array
     */
    private function item(string $name, string $component = 'mod_booking', string $area = 'option'): array {
        return ['itemname' => $name, 'componentname' => $component, 'area' => $area];
    }
}
