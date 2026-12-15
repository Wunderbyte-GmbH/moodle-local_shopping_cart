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

/**
 * Tests of the title line of the cashier's desk.
 *
 * @package local_shopping_cart
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_shopping_cart\output;

use advanced_testcase;

/**
 * The title line of the cashier's desk (cashier.php) names the selected user: full name and e-mail address.
 *
 * @package local_shopping_cart
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \local_shopping_cart\output\cashier
 */
final class cashier_title_test extends advanced_testcase {
    /**
     * The cashier's desk lists the history of the user, which needs a payment account.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        /** @var \core_payment_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('core_payment');
        $account = $generator->create_payment_account(['name' => 'Test account']);
        set_config('accountid', $account->get('id'), 'local_shopping_cart');
    }

    /**
     * The data of the page holds the full name, and the template shows it above the e-mail address.
     */
    public function test_title_shows_full_name_and_email(): void {
        global $OUTPUT;

        $user = $this->getDataGenerator()->create_user([
            'firstname' => 'Donald',
            'lastname' => 'Duck',
            'email' => 'donald.duck@example.com',
        ]);

        $data = (new cashier((int)$user->id, 1))->returnaslist();
        $this->assertSame('Donald Duck', $data['name']);
        $this->assertSame('donald.duck@example.com', $data['useremail']);

        $html = $OUTPUT->render_from_template('local_shopping_cart/cashier', $data);
        // The name is the heading, the e-mail address stands in its own line below.
        $this->assertMatchesRegularExpression(
            '~<h2[^>]*>Donald Duck</h2>\s*<p>donald\.duck@example\.com</p>~',
            $html
        );
    }

    /**
     * The name follows the site setting "Full name format".
     */
    public function test_title_follows_the_full_name_format(): void {
        set_config('fullnamedisplay', 'lastname firstname');
        $user = $this->getDataGenerator()->create_user(['firstname' => 'Donald', 'lastname' => 'Duck']);

        $data = (new cashier((int)$user->id))->returnaslist();
        $this->assertSame('Duck Donald', $data['name']);
    }
}
