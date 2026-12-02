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
 * Asks for the tax profile of the seller of a payment account (country, VAT status, VAT ID).
 *
 * With a profile the cart taxes the sale as the seller's sale; without one the site's tax settings apply as before.
 *
 * @package    local_shopping_cart
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Provides the tax profile (country, VAT status, VAT ID) of the seller of a payment account.')]
#[\core\attribute\tags('payment', 'shopping_cart')]
final class seller_tax_profile {
    /** @var string Charges VAT normally. */
    public const STATUS_STANDARD = 'standard';

    /** @var string Small business exemption (e.g. AT § 6 Abs. 1 Z 27 UStG, DE § 19 UStG): no VAT charged. */
    public const STATUS_SMALLBUSINESS = 'smallbusiness';

    /** @var string Not registered for VAT: no VAT charged. */
    public const STATUS_NOTREGISTERED = 'notregistered';

    /** @var string|null Country of the seller (ISO 3166 alpha-2, upper case), null if not set. */
    private ?string $country = null;

    /** @var string VAT status, one of the STATUS_* constants. */
    private string $vatstatus = self::STATUS_STANDARD;

    /** @var string VAT ID of the seller. */
    private string $vatid = '';

    /** @var string Legal note on the VAT status for the receipt, e.g. the small business text. */
    private string $note = '';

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
     * Sets the tax profile of the seller.
     *
     * @param string $country Country of the seller (ISO 3166 alpha-2), e.g. "AT".
     * @param string $vatstatus One of the STATUS_* constants.
     * @param string $vatid VAT ID of the seller.
     * @param string $note Legal note on the VAT status for the receipt.
     */
    public function set_profile(string $country, string $vatstatus, string $vatid = '', string $note = ''): void {
        if (!in_array($vatstatus, [self::STATUS_STANDARD, self::STATUS_SMALLBUSINESS, self::STATUS_NOTREGISTERED], true)) {
            throw new \coding_exception('Unknown VAT status: ' . $vatstatus);
        }
        $this->country = strtoupper(trim($country));
        $this->vatstatus = $vatstatus;
        $this->vatid = trim($vatid);
        $this->note = trim($note);
    }

    /**
     * The profile, or null if no callback set one.
     *
     * @return array|null Keys country, vatstatus, vatid, note.
     */
    public function get_profile(): ?array {
        if ($this->country === null || $this->country === '') {
            return null;
        }
        return [
            'country' => $this->country,
            'vatstatus' => $this->vatstatus,
            'vatid' => $this->vatid,
            'note' => $this->note,
        ];
    }
}
