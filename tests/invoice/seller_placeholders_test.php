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
 * Tests for the seller placeholders of receipts.
 *
 * @package    local_shopping_cart
 * @category   test
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_shopping_cart\invoice;

use local_shopping_cart\hook\seller_legal_data;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for seller_placeholders.
 */
#[CoversClass(seller_placeholders::class)]
#[CoversClass(seller_legal_data::class)]
final class seller_placeholders_test extends \advanced_testcase {
    /** @var string Template using all seller placeholders. */
    private const TEMPLATE = '[[seller_logo]]|[[seller_name]]|[[seller_address]]|[[seller_vatid]]|[[seller_vatnote]]|'
        . '[[seller_color]]|[[platform_note]]|[[invoice_number]]';

    /**
     * The seller of the sale's payment account fills the placeholders; other placeholders stay.
     */
    public function test_seller_data_from_hook(): void {
        $this->redirectHook(seller_legal_data::class, static function (seller_legal_data $hook): void {
            if ($hook->paymentaccountid === 7) {
                $hook->set_name('Yoga Anna & Co');
                $hook->set_address("Hauptstraße 1\n1010 Wien");
                $hook->set_vatid('ATU12345678');
                $hook->set_vatnote('Kleinunternehmer gemäß § 6 Abs. 1 Z 27 UStG');
                $hook->set_logourl('https://example.com/logo.png');
                $hook->set_color('#1a7f64');
                $hook->set_platformnote('Sold via sofabooking.com');
            }
        });

        $html = seller_placeholders::replace(self::TEMPLATE, [
            (object)['accountid' => null, 'area' => 'bookingfee'],
            (object)['accountid' => 7, 'area' => 'option'],
        ]);

        $parts = explode('|', $html);
        $this->assertStringContainsString('src="https://example.com/logo.png"', $parts[0]);
        $this->assertSame('Yoga Anna &amp; Co', $parts[1]);
        $this->assertSame('Hauptstraße 1<br>' . "\n" . '1010 Wien', $parts[2]);
        $this->assertSame('ATU12345678', $parts[3]);
        $this->assertSame('Kleinunternehmer gemäß § 6 Abs. 1 Z 27 UStG', $parts[4]);
        $this->assertSame('#1a7f64', $parts[5]);
        $this->assertSame('Sold via sofabooking.com', $parts[6]);
        $this->assertSame('[[invoice_number]]', $parts[7]);
    }

    /**
     * Without a seller (no callback or no account) the placeholders are emptied, so legacy receipts look as before.
     */
    public function test_placeholders_empty_without_seller(): void {
        $this->assertSame('|||||||[[invoice_number]]', seller_placeholders::replace(self::TEMPLATE, [(object)['accountid' => 7]]));
        $this->assertSame('|||||||[[invoice_number]]', seller_placeholders::replace(self::TEMPLATE, [(object)['price' => 1]]));
    }

    /**
     * A colour that is no plain CSS colour is dropped, so it cannot break the template.
     */
    public function test_invalid_color_is_dropped(): void {
        $this->redirectHook(seller_legal_data::class, static function (seller_legal_data $hook): void {
            $hook->set_color('red;" onload="x');
        });

        $this->assertSame('', seller_placeholders::replace('[[seller_color]]', [['accountid' => 3]]));
    }
}
