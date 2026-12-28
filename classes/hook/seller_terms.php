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
 * Asks for the terms and conditions of the seller of a payment account, which the buyer accepts in the checkout.
 *
 * Without an answer there are no seller terms and the checkout works as before.
 *
 * @package    local_shopping_cart
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Provides the terms and conditions of the seller that the buyer accepts in the checkout.')]
#[\core\attribute\tags('payment', 'shopping_cart')]
final class seller_terms {
    /** @var array|null Terms set by a callback. */
    private ?array $terms = null;

    /**
     * Constructor.
     *
     * @param int $paymentaccountid Payment account of the cart (the seller key).
     */
    public function __construct(
        /** @var int Payment account of the cart (the seller key). */
        public readonly int $paymentaccountid
    ) {
    }

    /**
     * Sets the terms of the seller.
     *
     * @param string $reference Names exactly this text of this seller, e.g. seller and version. The buyer has to accept
     *      again when it changes; it is handed back with {@see seller_terms_accepted}.
     * @param string $sellername Plain text.
     * @param string $html The terms in the language of the buyer, safe HTML.
     * @param \moodle_url|null $url Page on which the terms can be read, if there is one.
     */
    public function set_terms(string $reference, string $sellername, string $html, ?\moodle_url $url = null): void {
        if (trim($reference) === '' || trim($html) === '') {
            throw new \coding_exception('Seller terms need a reference and a text.');
        }
        $this->terms = [
            'reference' => trim($reference),
            'sellername' => trim($sellername),
            'html' => $html,
            'url' => $url ? $url->out(false) : '',
        ];
    }

    /**
     * The terms, or null if the seller has none.
     *
     * @return array|null Keys reference, sellername, html, url.
     */
    public function get_terms(): ?array {
        return $this->terms;
    }
}
