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

namespace local_shopping_cart\hook;

/**
 * Asks for the legal data of the seller of a payment account, printed on the receipt.
 *
 * Without an answer the seller placeholders of the receipt stay empty (receipts as before).
 *
 * @package    local_shopping_cart
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Provides the legal data (name, address, VAT ID, logo) of the seller printed on receipts.')]
#[\core\attribute\tags('payment', 'shopping_cart')]
final class seller_legal_data {
    /** @var array<string, string> Values set by callbacks. */
    private array $data = [
        'name' => '',
        'address' => '',
        'vatid' => '',
        'vatnote' => '',
        'logourl' => '',
        'color' => '',
        'platformnote' => '',
    ];

    /**
     * Constructor.
     *
     * @param int $paymentaccountid Payment account of the sale (the seller key).
     */
    public function __construct(
        /** @var int Payment account of the sale (the seller key). */
        public readonly int $paymentaccountid
    ) {
    }

    /**
     * Sets the legal name of the seller.
     *
     * @param string $name
     */
    public function set_name(string $name): void {
        $this->data['name'] = trim($name);
    }

    /**
     * Sets the postal address of the seller, one line per line break.
     *
     * @param string $address
     */
    public function set_address(string $address): void {
        $this->data['address'] = trim($address);
    }

    /**
     * Sets the VAT ID of the seller.
     *
     * @param string $vatid
     */
    public function set_vatid(string $vatid): void {
        $this->data['vatid'] = trim($vatid);
    }

    /**
     * Sets a note on the VAT status, e.g. the small business exemption text.
     *
     * @param string $vatnote
     */
    public function set_vatnote(string $vatnote): void {
        $this->data['vatnote'] = trim($vatnote);
    }

    /**
     * Sets the URL of the seller's logo.
     *
     * @param string $logourl
     */
    public function set_logourl(string $logourl): void {
        $this->data['logourl'] = trim($logourl);
    }

    /**
     * Sets the brand colour of the seller as CSS colour, e.g. "#1a7f64".
     *
     * @param string $color
     */
    public function set_color(string $color): void {
        $this->data['color'] = trim($color);
    }

    /**
     * Sets the note about the platform, e.g. "Sold via sofabooking.com".
     *
     * @param string $platformnote
     */
    public function set_platformnote(string $platformnote): void {
        $this->data['platformnote'] = trim($platformnote);
    }

    /**
     * All values; empty strings for values no callback set.
     *
     * @return array<string, string> Keys name, address, vatid, vatnote, logourl, color, platformnote.
     */
    public function get_data(): array {
        return $this->data;
    }
}
