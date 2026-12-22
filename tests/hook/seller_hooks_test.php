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
 * Tests for the seller hooks of local_shopping_cart (payment account as seller key).
 *
 * @package    local_shopping_cart
 * @category   test
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_shopping_cart\hook;


/**
 * Tests for fixed_item_paymentaccount, validate_item_paymentaccount, seller_display_name and booking_fee_allowed.
 * @covers \local_shopping_cart\hook\fixed_item_paymentaccount
 * @covers \local_shopping_cart\hook\validate_item_paymentaccount
 * @covers \local_shopping_cart\hook\seller_display_name
 * @covers \local_shopping_cart\hook\booking_fee_allowed
 */
final class seller_hooks_test extends \advanced_testcase {
    /**
     * Without a callback no payment account is fixed; a callback sets one.
     */
    public function test_fixed_item_paymentaccount(): void {
        $context = \context_system::instance();
        $hook = new fixed_item_paymentaccount('mod_booking', 'option', 42, $context);

        $this->assertSame('mod_booking', $hook->component);
        $this->assertSame('option', $hook->area);
        $this->assertSame(42, $hook->itemid);
        $this->assertSame($context, $hook->context);
        $this->assertFalse($hook->is_fixed());
        $this->assertNull($hook->get_paymentaccountid());

        $hook->set_paymentaccountid(7);
        $this->assertTrue($hook->is_fixed());
        $this->assertSame(7, $hook->get_paymentaccountid());
    }

    /**
     * New items (id 0) and an unknown context are allowed.
     */
    public function test_fixed_item_paymentaccount_for_new_item_without_context(): void {
        $hook = new fixed_item_paymentaccount('mod_booking', 'option', 0, null);

        $this->assertSame(0, $hook->itemid);
        $this->assertNull($hook->context);
    }

    /**
     * Only positive payment account ids can be fixed.
     */
    public function test_fixed_item_paymentaccount_rejects_invalid_id(): void {
        $hook = new fixed_item_paymentaccount('mod_booking', 'option', 42, null);

        $this->expectException(\coding_exception::class);
        $hook->set_paymentaccountid(0);
    }

    /**
     * An account is valid until a callback says otherwise; the first reason is kept.
     */
    public function test_validate_item_paymentaccount(): void {
        $hook = new validate_item_paymentaccount(7, 'mod_booking', 'option', 42);

        $this->assertSame(7, $hook->paymentaccountid);
        $this->assertSame('mod_booking', $hook->component);
        $this->assertSame('option', $hook->area);
        $this->assertSame(42, $hook->itemid);
        $this->assertTrue($hook->is_valid());
        $this->assertNull($hook->get_reason());

        $hook->set_invalid('Account belongs to another course.');
        $hook->set_invalid('Second reason.');
        $this->assertFalse($hook->is_valid());
        $this->assertSame('Account belongs to another course.', $hook->get_reason());
    }

    /**
     * Without a callback there is no seller name; a callback names the seller.
     */
    public function test_seller_display_name(): void {
        $hook = new seller_display_name(7);

        $this->assertSame(7, $hook->paymentaccountid);
        $this->assertNull($hook->get_name());

        $hook->set_name('  Yoga Anna  ');
        $this->assertSame('Yoga Anna', $hook->get_name());

        // An empty name keeps the generic message.
        $hook->set_name('   ');
        $this->assertNull($hook->get_name());
    }

    /**
     * The booking fee is allowed until a callback disallows it.
     */
    public function test_booking_fee_allowed(): void {
        $hook = new booking_fee_allowed(7);

        $this->assertSame(7, $hook->paymentaccountid);
        $this->assertTrue($hook->is_allowed());

        $hook->disallow();
        $this->assertFalse($hook->is_allowed());
    }

    /**
     * Every hook has a label for Moodle's hook overview page.
     */
    public function test_hooks_are_described(): void {
        $classes = [
            fixed_item_paymentaccount::class,
            validate_item_paymentaccount::class,
            seller_display_name::class,
            booking_fee_allowed::class,
        ];
        foreach ($classes as $class) {
            $this->assertNotEmpty($this->label_of($class), $class);
        }
    }

    /**
     * Reads the label attribute of a hook class.
     *
     * @param string $class Hook class.
     * @return string
     */
    private function label_of(string $class): string {
        $attributes = (new \ReflectionClass($class))->getAttributes(\core\attribute\label::class);
        return $attributes ? (string)$attributes[0]->newInstance()->label : '';
    }
}
