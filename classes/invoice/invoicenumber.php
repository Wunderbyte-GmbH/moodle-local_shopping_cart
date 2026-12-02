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
 * Creat invoices with ERPNext using this class
 *
 * @package local_shopping_cart
 * @author David Bogner
 * @copyright 2023 Wunderbyte GmbH
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_shopping_cart\invoice;

use core\event\base;
use local_shopping_cart\hook\invoice_number_sequence;
use moodle_exception;
use stdClass;

/**
 * Class invoice. To handle task linked to managing the invoice numbers.
 *
 * @author Georg Maißer
 * @copyright 2024 Wunderbyte GmbH
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class invoicenumber {
    /** @var string Sequence key of invoices without an own cost center sequence. */
    private const SITE_SEQUENCE = '';

    /** @var string Invoice of a purchase. */
    public const TYPE_INVOICE = 'invoice';

    /** @var string Cancellation invoice (Storno) of a purchase. */
    public const TYPE_CANCELLATION = 'cancellation';

    /** @var int Seconds to wait for the sequence lock. */
    private const LOCK_TIMEOUT = 30;

    /**
     * Save invoice number to db (observer of payment_confirmed).
     *
     * @param base $event
     * @return void
     */
    public static function save_invoice_number(base $event): void {
        $eventdata = $event->get_data();
        $identifier = (int)$eventdata['other']['identifier'];

        self::assign($identifier, self::costcenter_of_purchase($identifier));
    }

    /**
     * Assigns the next invoice number of the cost center's sequence to a purchase, once.
     *
     * Cost centers with an own sequence (setting invoicenumbercostcenters or hook invoice_number_sequence) number
     * their invoices separately; all others share the site sequence (setting startinvoicenumber). Numbers are given
     * under a lock, so they are unique and gapless per sequence.
     *
     * @param int $identifier Cart identifier of the purchase.
     * @param string $costcenter Cost center of the purchase.
     * @return string The invoice number of the purchase.
     */
    public static function assign(int $identifier, string $costcenter): string {
        return self::issue($identifier, $costcenter, self::TYPE_INVOICE, null);
    }

    /**
     * Assigns a cancellation invoice number to a cancellation, if the cancelled purchase has an invoice number.
     *
     * The cancellation takes the next number of the same sequence; the original invoice is never changed.
     *
     * @param int $identifier Cart identifier of the cancellation.
     * @param int $originalidentifier Cart identifier of the cancelled purchase.
     * @return string The cancellation invoice number, or '' if the purchase has no invoice number.
     */
    public static function assign_cancellation(int $identifier, int $originalidentifier): string {
        global $DB;

        $original = $DB->get_record('local_shopping_cart_invoices', ['identifier' => $originalidentifier]);
        if (!$original || empty($original->invoiceid)) {
            return '';
        }
        return self::issue($identifier, (string)($original->costcenter ?? ''), self::TYPE_CANCELLATION, $originalidentifier);
    }

    /**
     * Returns the invoice number of the purchase a cancellation invoice refers to.
     *
     * @param int $identifier Cart identifier of the cancellation.
     * @return string '' if the identifier is no numbered cancellation.
     */
    public static function get_original_invoicenumber(int $identifier): string {
        global $DB;

        $originalidentifier = $DB->get_field('local_shopping_cart_invoices', 'originalidentifier', ['identifier' => $identifier]);
        return $originalidentifier ? self::get_invoicenumber_by_identifier((int)$originalidentifier) : '';
    }

    /**
     * Issues the next number of the cost center's sequence to a purchase or cancellation, once.
     *
     * @param int $identifier Cart identifier.
     * @param string $costcenter Cost center.
     * @param string $type TYPE_INVOICE or TYPE_CANCELLATION.
     * @param int|null $originalidentifier Cancellations: identifier of the cancelled purchase.
     * @return string The invoice number.
     */
    private static function issue(int $identifier, string $costcenter, string $type, ?int $originalidentifier): string {
        global $DB;

        $existing = self::get_invoicenumber_by_identifier($identifier);
        if ($existing !== '') {
            return $existing;
        }

        [$key, $prefix, $start] = self::sequence_for($costcenter);

        $lockfactory = \core\lock\lock_config::get_lock_factory('local_shopping_cart_invoicenumber');
        $lock = $lockfactory->get_lock('sequence_' . sha1($key), self::LOCK_TIMEOUT);
        if (!$lock) {
            throw new moodle_exception('error:invoicenumberlocked', 'local_shopping_cart');
        }

        try {
            // Another process may have numbered this purchase while we waited for the lock.
            $existing = self::get_invoicenumber_by_identifier($identifier);
            if ($existing !== '') {
                return $existing;
            }

            $transaction = $DB->start_delegated_transaction();
            $sequence = self::load_sequence($key, $prefix, $start);
            $invoiceid = $prefix . $sequence->nextnumber;

            $DB->insert_record('local_shopping_cart_invoices', (object)[
                'identifier' => $identifier,
                'invoiceid' => $invoiceid,
                'costcenter' => $costcenter,
                'invoicetype' => $type,
                'originalidentifier' => $originalidentifier,
                'timecreated' => time(),
            ]);

            $sequence->nextnumber++;
            $sequence->timemodified = time();
            $DB->update_record('local_shopping_cart_invoiceseq', $sequence);
            $transaction->allow_commit();
        } finally {
            $lock->release();
        }

        return $invoiceid;
    }

    /**
     * Returns the sequence key, prefix and first number for a cost center.
     *
     * @param string $costcenter
     * @return array [sequence key, prefix, first number]
     */
    private static function sequence_for(string $costcenter): array {
        if ($costcenter !== '') {
            $lines = self::costcenter_sequences_from_setting();
            if (isset($lines[$costcenter])) {
                return [$costcenter, $lines[$costcenter]['prefix'], $lines[$costcenter]['start']];
            }

            $hook = new invoice_number_sequence($costcenter);
            \core\di::get(\core\hook\manager::class)->dispatch($hook);
            if ($hook->is_set()) {
                return [$costcenter, (string)$hook->get_prefix(), $hook->get_start()];
            }
        }

        $startinvoicenumber = (string)get_config('local_shopping_cart', 'startinvoicenumber');
        [$prefix, $start] = self::return_prefix_and_number($startinvoicenumber);
        return [self::SITE_SEQUENCE, $prefix, (int)$start];
    }

    /**
     * Reads the setting invoicenumbercostcenters: one line "costcenter|prefix|first number" per cost center.
     *
     * @return array Keyed by cost center: ['prefix' => string, 'start' => int].
     */
    private static function costcenter_sequences_from_setting(): array {
        $setting = (string)get_config('local_shopping_cart', 'invoicenumbercostcenters');
        $sequences = [];
        foreach (preg_split('/\R/', $setting) as $line) {
            $parts = array_map('trim', explode('|', $line));
            if (count($parts) < 2 || $parts[0] === '') {
                continue;
            }
            $sequences[$parts[0]] = [
                'prefix' => $parts[1],
                'start' => isset($parts[2]) && is_numeric($parts[2]) ? max(0, (int)$parts[2]) : 1,
            ];
        }
        return $sequences;
    }

    /**
     * Loads the sequence row (call under the lock); creates or restarts it when its prefix changed.
     *
     * A new or restarted sequence continues after the highest existing number with that prefix, compared as
     * numbers, so invoices issued before the sequence existed are never numbered twice.
     *
     * @param string $key Sequence key.
     * @param string $prefix Prefix of the invoice numbers.
     * @param int $start First number.
     * @return stdClass Sequence record.
     */
    private static function load_sequence(string $key, string $prefix, int $start): stdClass {
        global $DB;

        $sequence = $DB->get_record('local_shopping_cart_invoiceseq', ['costcenter' => $key]);
        if ($sequence && $sequence->prefix === $prefix) {
            $sequence->nextnumber = max((int)$sequence->nextnumber, $start);
            return $sequence;
        }

        $nextnumber = max($start, self::highest_number_with_prefix($prefix) + 1);
        if ($sequence) {
            $sequence->prefix = $prefix;
            $sequence->nextnumber = $nextnumber;
            return $sequence;
        }

        $sequence = (object)[
            'costcenter' => $key,
            'prefix' => $prefix,
            'nextnumber' => $nextnumber,
            'timemodified' => time(),
        ];
        $sequence->id = $DB->insert_record('local_shopping_cart_invoiceseq', $sequence);
        return $sequence;
    }

    /**
     * Highest number of the existing invoices with exactly this prefix, compared as numbers.
     *
     * @param string $prefix
     * @return int 0 if there is none.
     */
    private static function highest_number_with_prefix(string $prefix): int {
        global $DB;

        $params = [];
        $where = '';
        if ($prefix !== '') {
            $where = 'WHERE ' . $DB->sql_like('invoiceid', ':prefix');
            $params['prefix'] = $DB->sql_like_escape($prefix) . '%';
        }
        $invoiceids = $DB->get_fieldset_sql("SELECT invoiceid FROM {local_shopping_cart_invoices} $where", $params);

        $highest = 0;
        foreach ($invoiceids as $invoiceid) {
            [$invoiceprefix, $number] = self::return_prefix_and_number((string)$invoiceid);
            if ($invoiceprefix === $prefix) {
                $highest = max($highest, (int)$number);
            }
        }
        return $highest;
    }

    /**
     * Cost center of a purchase: the first non-empty cost center of its ledger rows.
     *
     * @param int $identifier
     * @return string
     */
    private static function costcenter_of_purchase(int $identifier): string {
        global $DB;

        $costcenters = $DB->get_fieldset_select(
            'local_shopping_cart_ledger',
            'costcenter',
            'identifier = :identifier AND costcenter IS NOT NULL',
            ['identifier' => $identifier]
        );
        foreach ($costcenters as $costcenter) {
            if ((string)$costcenter !== '') {
                return (string)$costcenter;
            }
        }
        return '';
    }

    /**
     * Function to use regex to return prefix & number.
     *
     * @param mixed $invoicenumber
     *
     * @return array
     *
     */
    private static function return_prefix_and_number($invoicenumber): array {
        $pattern = '/^(.*\D)?(\d+)$/';
        preg_match($pattern, (string)$invoicenumber, $matches);

        // If we have a prefix, we attribute it.
        if (!empty($matches[1])) {
            $prefix = $matches[1];
        }
        $number = empty($matches[2]) ? 0 : $matches[2];

        return [$prefix ?? '', $number];
    }

    /**
     * Returns the invoicenumber linked to the identifier.
     *
     * @param int $identifier
     *
     * @return string
     *
     */
    public static function get_invoicenumber_by_identifier(int $identifier): string {
        global $DB;

        $invoicenumber = $DB->get_field('local_shopping_cart_invoices', 'invoiceid', ['identifier' => $identifier]);

        return $invoicenumber ? (string)$invoicenumber : '';
    }
}
