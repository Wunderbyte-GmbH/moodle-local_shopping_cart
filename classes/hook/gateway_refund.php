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
 * Asks a payment gateway plugin to pay money back to the original payment method of a cart payment (#2637).
 *
 * Dispatched while customer credits are disabled. A callback that knows the payment answers with the outcome; without
 * an answer the refund has to be made outside the cart and a cashier confirms it. The same idempotency key must
 * return the same refund, never a second one.
 *
 * @package    local_shopping_cart
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Pays money back to the original payment method of a cart payment through the payment gateway.')]
#[\core\attribute\tags('payment', 'shopping_cart')]
final class gateway_refund {
    /** @var string Money is back with the customer. */
    public const STATUS_SUCCEEDED = 'succeeded';

    /** @var string Accepted by the gateway, the final status follows; ask again with the same key. */
    public const STATUS_PENDING = 'pending';

    /** @var string Refused or not reachable; may be retried. */
    public const STATUS_FAILED = 'failed';

    /** @var string The payment is disputed; no refund was made. */
    public const STATUS_DISPUTED = 'disputed';

    /** @var string|null Outcome, null without answer. */
    private ?string $status = null;

    /** @var string|null Refund id of the gateway. */
    private ?string $refundid = null;

    /** @var string|null Error of the gateway. */
    private ?string $error = null;

    /**
     * Constructor.
     *
     * @param int $paymentaccountid Payment account the cart was paid through.
     * @param string $component Component of the payable (local_shopping_cart).
     * @param string $paymentarea Payment area of the payable.
     * @param int $identifier Cart identifier of the purchase (item id of the payable).
     * @param int $amount Amount to pay back in cents.
     * @param string $currency ISO currency code.
     * @param string $reason Reason, for the gateway's records.
     * @param string $idempotencykey Key of this refund attempt.
     */
    public function __construct(
        /** @var int Payment account the cart was paid through. */
        public readonly int $paymentaccountid,
        /** @var string Component of the payable. */
        public readonly string $component,
        /** @var string Payment area of the payable. */
        public readonly string $paymentarea,
        /** @var int Cart identifier of the purchase. */
        public readonly int $identifier,
        /** @var int Amount to pay back in cents. */
        public readonly int $amount,
        /** @var string ISO currency code. */
        public readonly string $currency,
        /** @var string Reason. */
        public readonly string $reason,
        /** @var string Key of this refund attempt. */
        public readonly string $idempotencykey
    ) {
    }

    /**
     * Answers the refund.
     *
     * @param string $status STATUS_* constant.
     * @param string|null $refundid Refund id of the gateway.
     * @param string|null $error Error of the gateway.
     * @throws \coding_exception For an unknown status.
     */
    public function set_result(string $status, ?string $refundid = null, ?string $error = null): void {
        if (!in_array($status, [self::STATUS_SUCCEEDED, self::STATUS_PENDING, self::STATUS_FAILED, self::STATUS_DISPUTED], true)) {
            throw new \coding_exception("Unknown refund status '{$status}'.");
        }
        $this->status = $status;
        $this->refundid = $refundid;
        $this->error = $error;
    }

    /**
     * Whether a gateway answered.
     *
     * @return bool
     */
    public function is_answered(): bool {
        return $this->status !== null;
    }

    /**
     * Outcome, null without answer.
     *
     * @return string|null
     */
    public function get_status(): ?string {
        return $this->status;
    }

    /**
     * Refund id of the gateway.
     *
     * @return string|null
     */
    public function get_refundid(): ?string {
        return $this->refundid;
    }

    /**
     * Error of the gateway.
     *
     * @return string|null
     */
    public function get_error(): ?string {
        return $this->error;
    }
}
