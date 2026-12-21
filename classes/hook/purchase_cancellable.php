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
 * Asks whether a paid purchase may be cancelled now, before anything is cancelled or paid back (#2651).
 *
 * A payment plugin blocks it, for example while the customer disputes the payment at the bank: the bank pays the
 * customer back itself, a refund now would pay twice.
 *
 * @package    local_shopping_cart
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Asks whether a paid purchase may be cancelled now, e.g. not while the payment is disputed.')]
#[\core\attribute\tags('payment', 'shopping_cart')]
final class purchase_cancellable {
    /** @var string|null Why the purchase cannot be cancelled, null if it can. */
    private ?string $message = null;

    /**
     * Constructor.
     *
     * @param int $paymentaccountid Payment account the cart was paid through, 0 if unknown.
     * @param int $identifier Cart identifier of the purchase.
     */
    public function __construct(
        /** @var int Payment account the cart was paid through. */
        public readonly int $paymentaccountid,
        /** @var int Cart identifier of the purchase. */
        public readonly int $identifier
    ) {
    }

    /**
     * Blocks the cancellation.
     *
     * @param string $message Shown to the person who tried to cancel.
     */
    public function block(string $message): void {
        $this->message = $message;
    }

    /**
     * Whether a plugin blocked the cancellation.
     *
     * @return bool
     */
    public function is_blocked(): bool {
        return $this->message !== null;
    }

    /**
     * Why the purchase cannot be cancelled.
     *
     * @return string|null
     */
    public function get_message(): ?string {
        return $this->message;
    }

    /**
     * Asks the plugins about a history row of the cart.
     *
     * @param \stdClass $history Row of local_shopping_cart_history with accountid and identifier.
     * @return string|null Why it cannot be cancelled, null if it can.
     */
    public static function blocked_reason(\stdClass $history): ?string {
        if (empty($history->identifier)) {
            return null;
        }
        $hook = new self((int)($history->accountid ?? 0), (int)$history->identifier);
        \core\di::get(\core\hook\manager::class)->dispatch($hook);
        return $hook->get_message();
    }
}
