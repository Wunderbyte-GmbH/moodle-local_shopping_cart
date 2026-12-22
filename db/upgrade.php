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
 * Plugin upgrade steps are defined here.
 *
 * @package     local_shopping_cart
 * @category    upgrade
 * @copyright   2021 Wunderbyte GmbH<info@wunderbyte.at>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Execute local_shopping_cart upgrade from the given old version.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_local_shopping_cart_upgrade($oldversion) {
    global $DB, $CFG;

    require_once($CFG->dirroot . '/local/shopping_cart/db/upgradelib.php');

    $dbman = $DB->get_manager();

    if ($oldversion < 2022050400) {
        // Define table local_shopping_cart_credits to be created.
        $table = new xmldb_table('local_shopping_cart_credits');

        // Adding fields to table local_shopping_cart_credits.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('credits', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('currency', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('balance', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        // Adding keys to table local_shopping_cart_credits.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);

        // Conditionally launch create table for local_shopping_cart_credits.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2022050400, 'local', 'shopping_cart');
    }

    if ($oldversion < 2022071600) {
        // Define field id to be added to local_shopping_cart_history.
        $table = new xmldb_table('local_shopping_cart_history');
        $field = new xmldb_field('canceluntil', XMLDB_TYPE_INTEGER, '10', null, null, null, null, null);

        // Conditionally launch add field id.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2022071600, 'local', 'shopping_cart');
    }

    if ($oldversion < 2022072100) {
        // Changing type of field price on table local_shopping_cart_history to number.
        $table = new xmldb_table('local_shopping_cart_history');
        $field = new xmldb_field('price', XMLDB_TYPE_NUMBER, '10, 2', null, null, null, null, 'itemname');

        // Launch change of type for field price.
        $dbman->change_field_type($table, $field);

        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2022072100, 'local', 'shopping_cart');
    }

    if ($oldversion < 2022072500) {
        // Changing type of field credits on table local_shopping_cart_credits to number.
        $table = new xmldb_table('local_shopping_cart_credits');

        $credits = new xmldb_field('credits', XMLDB_TYPE_NUMBER, '10, 2', null, XMLDB_NOTNULL, null, null, 'userid');
        // Launch change of type for field credits.
        $dbman->change_field_type($table, $credits);
        // Launch change of precision for field credits.
        $dbman->change_field_precision($table, $credits);

        $balance = new xmldb_field('balance', XMLDB_TYPE_NUMBER, '10, 2', null, XMLDB_NOTNULL, null, null, 'currency');
        // Launch change of type for field balance.
        $dbman->change_field_type($table, $balance);
        // Launch change of precision for field balance.
        $dbman->change_field_precision($table, $balance);

        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2022072500, 'local', 'shopping_cart');
    }

    if ($oldversion < 2022081400) {
        // Define field discount to be added to local_shopping_cart_history.
        $table = new xmldb_table('local_shopping_cart_history');
        $field = new xmldb_field('discount', XMLDB_TYPE_NUMBER, '10, 2', null, null, null, null, 'price');

        // Conditionally launch add field discount.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2022081400, 'local', 'shopping_cart');
    }

    if ($oldversion < 2022081500) {
        // Define table local_shopping_cart_ledger to be created.
        $table = new xmldb_table('local_shopping_cart_ledger');

        // Adding fields to table local_shopping_cart_ledger.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('itemid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('itemname', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('price', XMLDB_TYPE_NUMBER, '10, 2', null, null, null, null);
        $table->add_field('discount', XMLDB_TYPE_NUMBER, '10, 2', null, null, null, null);
        $table->add_field('credits', XMLDB_TYPE_NUMBER, '10, 2', null, null, null, null);
        $table->add_field('fee', XMLDB_TYPE_NUMBER, '10, 2', null, null, null, null);
        $table->add_field('currency', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('componentname', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('identifier', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('payment', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('paymentstatus', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('accountid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('canceluntil', XMLDB_TYPE_INTEGER, '10', null, null, null, null);

        // Adding keys to table local_shopping_cart_ledger.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);

        // Conditionally launch create table for local_shopping_cart_ledger.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2022081500, 'local', 'shopping_cart');
    }

    if ($oldversion < 2022101000) {
        // Define field id to be added to local_shopping_cart_history.
        $table = new xmldb_table('local_shopping_cart_history');
        $field = new xmldb_field('serviceperiodstart', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', 'canceluntil');

        // Conditionally launch add field serviceperiodstart.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('serviceperiodend', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', 'serviceperiodstart');

        // Conditionally launch add field serviceperiodend.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2022101000, 'local', 'shopping_cart');
    }
    if ($oldversion < 2022110300) {
        // Changing type of field itemid on table local_shopping_cart_history to int.
        $table = new xmldb_table('local_shopping_cart_history');
        $field = new xmldb_field('itemid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null, 'userid');

        // Launch change of type for field itemid.
        $dbman->change_field_type($table, $field);

        // Define index idxuse (not unique) to be added to local_shopping_cart_history.
        $table = new xmldb_table('local_shopping_cart_history');
        $index = new xmldb_index('userid', XMLDB_INDEX_NOTUNIQUE, ['userid']);

        // Conditionally launch add index idxuse.
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Define index usepay (not unique) to be added to local_shopping_cart_history.
        $table = new xmldb_table('local_shopping_cart_history');
        $index = new xmldb_index('usepay', XMLDB_INDEX_NOTUNIQUE, ['userid', 'paymentstatus']);

        // Conditionally launch add index usepay.
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Define index identifier (not unique) to be added to local_shopping_cart_history.
        $table = new xmldb_table('local_shopping_cart_history');
        $index = new xmldb_index('identifier', XMLDB_INDEX_NOTUNIQUE, ['identifier']);

        // Conditionally launch add index identifier.
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Define index idxuse (not unique) to be added to local_shopping_cart_history.
        $table = new xmldb_table('local_shopping_cart_credits');
        $index = new xmldb_index('userid', XMLDB_INDEX_NOTUNIQUE, ['userid']);

        // Conditionally launch add index idxuse.
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Define index userid (not unique) to be added to local_shopping_cart_ledger.
        $table = new xmldb_table('local_shopping_cart_ledger');
        $index = new xmldb_index('userid', XMLDB_INDEX_NOTUNIQUE, ['userid']);

        // Conditionally launch add index userid.
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Define index itemid (not unique) to be added to local_shopping_cart_ledger.
        $table = new xmldb_table('local_shopping_cart_ledger');
        $index = new xmldb_index('itemid', XMLDB_INDEX_NOTUNIQUE, ['itemid']);

        // Conditionally launch add index userid.
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Define index identifier (not unique) to be added to local_shopping_cart_ledger.
        $table = new xmldb_table('local_shopping_cart_ledger');
        $index = new xmldb_index('identifier', XMLDB_INDEX_NOTUNIQUE, ['identifier']);

        // Conditionally launch add index userid.
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2022110300, 'local', 'shopping_cart');
    }

    if ($oldversion < 2022112900) {
        // Add tax information to history and ledger tables.

        $historytable = new xmldb_table('local_shopping_cart_history');
        $ledgertable = new xmldb_table('local_shopping_cart_ledger');

        $taxfield = new xmldb_field('tax', XMLDB_TYPE_NUMBER, '10, 2', null, null, null, null, 'price');
        $taxpercentagefield = new xmldb_field('taxpercentage', XMLDB_TYPE_NUMBER, '5, 4', null, null, null, null, 'tax');
        $taxcategoryfield = new xmldb_field('taxcategory', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'taxpercentage');

        // Add new fields to local_shopping_cart_history table.
        if (!$dbman->field_exists($historytable, $taxfield)) {
            $dbman->add_field($historytable, $taxfield);
        }
        if (!$dbman->field_exists($historytable, $taxpercentagefield)) {
            $dbman->add_field($historytable, $taxpercentagefield);
        }
        if (!$dbman->field_exists($historytable, $taxcategoryfield)) {
            $dbman->add_field($historytable, $taxcategoryfield);
        }

        // Add new fields to local_shopping_cart_ledger table.
        if (!$dbman->field_exists($ledgertable, $taxfield)) {
            $dbman->add_field($ledgertable, $taxfield);
        }
        if (!$dbman->field_exists($ledgertable, $taxpercentagefield)) {
            $dbman->add_field($ledgertable, $taxpercentagefield);
        }
        if (!$dbman->field_exists($ledgertable, $taxcategoryfield)) {
            $dbman->add_field($ledgertable, $taxcategoryfield);
        }

        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2022112900, 'local', 'shopping_cart');
    }

    if ($oldversion < 2022120400) {
        // Define index userid-currency (not unique) to be added to local_shopping_cart_credits.
        $table = new xmldb_table('local_shopping_cart_credits');
        $index = new xmldb_index('userid-currency', XMLDB_INDEX_NOTUNIQUE, ['userid, currency']);

        // Conditionally launch add index userid.
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2022120400, 'local', 'shopping_cart');
    }

    if ($oldversion < 2022120700) {
        $historytable = new xmldb_table('local_shopping_cart_history');
        $taxfield = new xmldb_field('tax', XMLDB_TYPE_NUMBER, '10, 3', null, null, null, null, 'price');

        // Add new fields to local_shopping_cart_history table.
        if ($dbman->field_exists($historytable, $taxfield)) {
            $dbman->change_field_precision($historytable, $taxfield);
        }
        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2022120700, 'local', 'shopping_cart');
    }

    if ($oldversion < 2022120701) {
        $table = new xmldb_table('local_shopping_cart_ledger');
        $taxfield = new xmldb_field('tax', XMLDB_TYPE_NUMBER, '10, 3', null, null, null, null, 'price');

        // Add new fields to local_shopping_cart_history table.
        if ($dbman->field_exists($table, $taxfield)) {
            $dbman->change_field_precision($table, $taxfield);
        }
        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2022120701, 'local', 'shopping_cart');
    }

    if ($oldversion < 2022121500) {
        // Define field area to be added to local_shopping_cart_history.
        $table = new xmldb_table('local_shopping_cart_history');
        $field = new xmldb_field('area', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'serviceperiodend');

        // Conditionally launch add field area.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define field area to be added to local_shopping_cart_ledger.
        $table = new xmldb_table('local_shopping_cart_ledger');
        $field = new xmldb_field('area', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'canceluntil');

        // Conditionally launch add field area.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2022121500, 'local', 'shopping_cart');
    }

    if ($oldversion < 2023052200) {
        // Define table local_shopping_cart_id to be created.
        $table = new xmldb_table('local_shopping_cart_id');

        // Adding fields to table local_shopping_cart_id.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');

        // Adding keys to table local_shopping_cart_id.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        // Conditionally launch create table for local_shopping_cart_id.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2023052200, 'local', 'shopping_cart');
    }

    if ($oldversion < 2023061600) {
        // Define field annotation to be added to local_shopping_cart_ledger.
        $table = new xmldb_table('local_shopping_cart_ledger');
        $field = new xmldb_field('annotation', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'area');

        // Conditionally launch add field annotation.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2023061600, 'local', 'shopping_cart');
    }

    if ($oldversion < 2023090601) {
        // Define the table structure.
        $table = new xmldb_table('local_shopping_cart_invoices');

        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $table->add_field('identifier', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, 0);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, 0);
        $table->add_field('invoiceid', XMLDB_TYPE_CHAR, '255', null, null, null, null);

        // Define keys.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('identifier', XMLDB_INDEX_UNIQUE, ['identifier']);

        // Create the table.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // MOODLE has been upgraded to the required version.
        upgrade_plugin_savepoint(true, 2023090601, 'local', 'shopping_cart');
    }

    if ($oldversion < 2023101100) {
        // Define field usecredit to be added to local_shopping_cart_history.
        $table = new xmldb_table('local_shopping_cart_history');
        $field = new xmldb_field('address_billing', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'area');
        $field = new xmldb_field('usecredit', XMLDB_TYPE_INTEGER, '1', null, null, null, null, 'discount');

        // Conditionally launch add field usecredit.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('address_shipping', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'area');

        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2023101100, 'local', 'shopping_cart');
    }

    if ($oldversion < 2023102300) {
        // Define field costcenter to be added to local_shopping_cart_ledger and to local_shopping_cart_history.
        $scledger = new xmldb_table('local_shopping_cart_ledger');
        $schistory = new xmldb_table('local_shopping_cart_history');
        $costcenter = new xmldb_field('costcenter', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'componentname');

        // Conditionally launch add field costcenter.
        if (!$dbman->field_exists($scledger, $costcenter)) {
            $dbman->add_field($scledger, $costcenter);
        }
        if (!$dbman->field_exists($schistory, $costcenter)) {
            $dbman->add_field($schistory, $costcenter);
        }
        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2023102300, 'local', 'shopping_cart');
    }

    if ($oldversion < 2024032000) {
        // Define field schistoryid to be added to local_shopping_cart_ledger.
        $table = new xmldb_table('local_shopping_cart_ledger');
        $field = new xmldb_field('schistoryid', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'annotation');

        // Conditionally launch add field schistoryid.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define field address_* to be added to local_shopping_cart_ledger.
        $table = new xmldb_table('local_shopping_cart_ledger');
        $field = new xmldb_field('address_billing', XMLDB_TYPE_TEXT, null, null, null, null, null, 'area');
        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2024032000, 'local', 'shopping_cart');
    }

    if ($oldversion < 2024042400) {
        // Define table local_shopping_cart_iteminfo to be created.
        $table = new xmldb_table('local_shopping_cart_iteminfo');

        // Adding fields to table local_shopping_cart_iteminfo.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('itemid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('componentname', XMLDB_TYPE_CHAR, '120', null, XMLDB_NOTNULL, null, null);
        $table->add_field('area', XMLDB_TYPE_CHAR, '120', null, XMLDB_NOTNULL, null, null);
        $table->add_field('json', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        // Adding keys to table local_shopping_cart_iteminfo.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        // Conditionally launch create table for local_shopping_cart_iteminfo.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $index = new xmldb_index(
            'itemid-componentname-area',
            XMLDB_INDEX_UNIQUE,
            ['itemid', 'componentname', 'area']
        );

        // Conditionally launch add index idxuse.
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2024042400, 'local', 'shopping_cart');
    }

    if ($oldversion < 2024042401) {
        // Define field schistoryid to be added to local_shopping_cart_ledger.
        $table = new xmldb_table('local_shopping_cart_iteminfo');
        $field = new xmldb_field('allowinstallment', XMLDB_TYPE_INTEGER, '1', null, null, null, null, 'area');

        // Conditionally launch add field schistoryid.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define field installments to be added to local_shopping_cart_history.
        $table = new xmldb_table('local_shopping_cart_history');
        $field = new xmldb_field('installments', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'area');

        // Conditionally launch add field installments.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('address_shipping', XMLDB_TYPE_TEXT, null, null, null, null, null, 'address_billing');

        $field = new xmldb_field('json', XMLDB_TYPE_TEXT, null, null, null, null, null, 'installments');

        // Conditionally launch add field json.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2024042401, 'local', 'shopping_cart');
    }

    if ($oldversion < 2024052900) {
        // This is just to fix some erronous entries in the ledger, due to minor previous bugs.
        fix_ledger_bug();

        upgrade_plugin_savepoint(true, 2024052900, 'local', 'shopping_cart');
    }

    if ($oldversion < 2024052902) {
        // Define table local_shopping_cart_address to be created.
        $table = new xmldb_table('local_shopping_cart_address');

        // Adding fields to table local_shopping_cart_address.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('name', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('state', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('address', XMLDB_TYPE_CHAR, '1000', null, null, null, null);
        $table->add_field('address2', XMLDB_TYPE_CHAR, '1000', null, null, null, null);
        $table->add_field('city', XMLDB_TYPE_CHAR, '1000', null, null, null, null);
        $table->add_field('zip', XMLDB_TYPE_CHAR, '100', null, null, null, null);
        $table->add_field('phone', XMLDB_TYPE_CHAR, '100', null, null, null, null);

        // Adding keys to table local_shopping_cart_address.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        // Adding indexes to table local_shopping_cart_address.
        $table->add_index('userid', XMLDB_INDEX_NOTUNIQUE, ['userid']);

        // Conditionally launch create table for local_shopping_cart_address.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2024052902, 'local', 'shopping_cart');
    }

    if ($oldversion < 2024052903) {
        // Define field address_billing to be added to local_shopping_cart_history.
        $tablehistory = new xmldb_table('local_shopping_cart_history');
        $tableledger = new xmldb_table('local_shopping_cart_ledger');
        $fieldbilling = new xmldb_field('address_billing', XMLDB_TYPE_CHAR, '10', null, null, null, null, 'json');
        $fieldshipping = new xmldb_field('address_shipping', XMLDB_TYPE_CHAR, '10', null, null, null, null, 'address_billing');
        $fieldtaxcountrycode = new xmldb_field('taxcountrycode', XMLDB_TYPE_CHAR, '5', null, null, null, null, 'taxcategory');

        if (!$dbman->field_exists($tablehistory, $fieldtaxcountrycode)) {
            $dbman->add_field($tablehistory, $fieldtaxcountrycode);
        }
        if (!$dbman->field_exists($tableledger, $fieldtaxcountrycode)) {
            $dbman->add_field($tableledger, $fieldtaxcountrycode);
        }
        if (!$dbman->field_exists($tablehistory, $fieldbilling)) {
            $dbman->add_field($tablehistory, $fieldbilling);
        }
        if (!$dbman->field_exists($tablehistory, $fieldshipping)) {
            $dbman->add_field($tablehistory, $fieldshipping);
        }

        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2024052903, 'local', 'shopping_cart');
    }

    if ($oldversion < 2024052906) {
        // Define field id to be added to local_shopping_cart_history.
        $tablehistory = new xmldb_table('local_shopping_cart_history');
        $tableledger = new xmldb_table('local_shopping_cart_ledger');
        $field = new xmldb_field('vatnumber', XMLDB_TYPE_CHAR, '20', null, null, null, null, 'schistoryid');

        // Conditionally launch add field id.
        if (!$dbman->field_exists($tablehistory, $field)) {
            $dbman->add_field($tablehistory, $field);
        }
        // Conditionally launch add field id.
        if (!$dbman->field_exists($tableledger, $field)) {
            $dbman->add_field($tableledger, $field);
        }

        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2024052906, 'local', 'shopping_cart');
    }

    if ($oldversion < 2024081505) {
        // As there was a problem with commit history, we repeat the adding of these fields.
        // Define field address_billing to be added to local_shopping_cart_history.
        $tablehistory = new xmldb_table('local_shopping_cart_history');
        $tableledger = new xmldb_table('local_shopping_cart_ledger');
        $fieldbilling = new xmldb_field('address_billing', XMLDB_TYPE_CHAR, '10', null, null, null, null, 'taxcountrycode');
        $fieldshipping = new xmldb_field('address_shipping', XMLDB_TYPE_CHAR, '10', null, null, null, null, 'address_billing');
        $fieldtaxcountrycode = new xmldb_field('taxcountrycode', XMLDB_TYPE_CHAR, '5', null, null, null, null, 'taxcategory');

        if (!$dbman->field_exists($tablehistory, $fieldtaxcountrycode)) {
            $dbman->add_field($tablehistory, $fieldtaxcountrycode);
        }
        if (!$dbman->field_exists($tablehistory, $fieldbilling)) {
            $dbman->add_field($tablehistory, $fieldbilling);
        }
        if (!$dbman->field_exists($tablehistory, $fieldshipping)) {
            $dbman->add_field($tablehistory, $fieldshipping);
        }
        if (!$dbman->field_exists($tableledger, $fieldtaxcountrycode)) {
            $dbman->add_field($tableledger, $fieldtaxcountrycode);
        }
        if (!$dbman->field_exists($tableledger, $fieldbilling)) {
            $dbman->add_field($tableledger, $fieldbilling);
        }
        if (!$dbman->field_exists($tableledger, $fieldshipping)) {
            $dbman->add_field($tableledger, $fieldshipping);
        }

        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2024081505, 'local', 'shopping_cart');
    }

    if ($oldversion < 2024082800) {
        // Define field costcenter to be added to local_shopping_cart_credits.
        $table = new xmldb_table('local_shopping_cart_credits');
        $field = new xmldb_field('costcenter', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'timemodified');

        // Conditionally launch add field costcenter.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2024082800, 'local', 'shopping_cart');
    }

    if ($oldversion < 2024120201) {
        // As there was a problem with commit history, we repeat the adding of these fields.
        // Define field address_billing to be added to local_shopping_cart_history.
        $tablehistory = new xmldb_table('local_shopping_cart_history');
        $tableledger = new xmldb_table('local_shopping_cart_ledger');
        $fieldbilling = new xmldb_field('address_billing', XMLDB_TYPE_CHAR, '10', null, null, null, null, 'taxcountrycode');
        $fieldshipping = new xmldb_field('address_shipping', XMLDB_TYPE_CHAR, '10', null, null, null, null, 'address_billing');
        $fieldtaxcountrycode = new xmldb_field('taxcountrycode', XMLDB_TYPE_CHAR, '5', null, null, null, null, 'taxcategory');

        if (!$dbman->field_exists($tablehistory, $fieldtaxcountrycode)) {
            $dbman->add_field($tablehistory, $fieldtaxcountrycode);
        }
        if (!$dbman->field_exists($tablehistory, $fieldbilling)) {
            $dbman->add_field($tablehistory, $fieldbilling);
        }
        if (!$dbman->field_exists($tablehistory, $fieldshipping)) {
            $dbman->add_field($tablehistory, $fieldshipping);
        }
        if (!$dbman->field_exists($tableledger, $fieldtaxcountrycode)) {
            $dbman->add_field($tableledger, $fieldtaxcountrycode);
        }
        if (!$dbman->field_exists($tableledger, $fieldbilling)) {
            $dbman->add_field($tableledger, $fieldbilling);
        }
        if (!$dbman->field_exists($tableledger, $fieldshipping)) {
            $dbman->add_field($tableledger, $fieldshipping);
        }

        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2024120201, 'local', 'shopping_cart');
    }

    if ($oldversion < 2025030501) {
        // Define table local_shopping_cart_reserv to be created.
        $table = new xmldb_table('local_shopping_cart_reserv');

        // Adding fields to table local_shopping_cart_reserv.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('json', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('expirationtime', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        // Adding keys to table local_shopping_cart_reserv.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        // Conditionally launch create table for local_shopping_cart_reserv.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2025030501, 'local', 'shopping_cart');
    }

    if ($oldversion < 2025031201) {
        // Define field identifier to be added to local_shopping_cart_reserv.
        $table = new xmldb_table('local_shopping_cart_reserv');
        $field = new xmldb_field('identifier', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'expirationtime');

        // Conditionally launch add field identifier.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2025031201, 'local', 'shopping_cart');
    }

    if ($oldversion < 2025052102) {
        $table1 = new xmldb_table('local_shopping_cart_address');
        // Add company name to address table.
        $field1 = new xmldb_field('company', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'phone');
        // Conditionally launch add field identifier.
        if (!$dbman->field_exists($table1, $field1)) {
            $dbman->add_field($table1, $field1);
        }

        // Define field id to be added to local_shopping_cart_history.
        $tablehistory = new xmldb_table('local_shopping_cart_history');
        $tableledger = new xmldb_table('local_shopping_cart_ledger');

        $field = new xmldb_field('vatnumber', XMLDB_TYPE_CHAR, '24', null, null, null, null, 'address_shipping');

        // Conditionally launch add field id.
        if (!$dbman->field_exists($tablehistory, $field)) {
            $dbman->add_field($tablehistory, $field);
        }

        $field = new xmldb_field('vatnumber', XMLDB_TYPE_CHAR, '24', null, null, null, null, 'schistoryid');
        // Conditionally launch add field id.
        if (!$dbman->field_exists($tableledger, $field)) {
            $dbman->add_field($tableledger, $field);
        }

        $field = new xmldb_field('vatnumber', XMLDB_TYPE_CHAR, '24', null, null, null, null, null);
        // Conditionally launch change field precision.
        if (!$dbman->field_exists($tablehistory, $field)) {
            $dbman->change_field_precision($tablehistory, $field);
        }

        $field = new xmldb_field('vatnumber', XMLDB_TYPE_CHAR, '24', null, null, null, null, null);
        // Conditionally launch change field precision.
        if (!$dbman->field_exists($tableledger, $field)) {
            $dbman->change_field_precision($tableledger, $field);
        }

        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2025052102, 'local', 'shopping_cart');
    }

    if ($oldversion < 2025052103) {
        // We lost sometimes addresses on our way from history to ledger. fix this.
        fix_missing_addresses();

        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2025052103, 'local', 'shopping_cart');
    }

    if ($oldversion < 2025081000) {
        // The install.xml file was different from changes done in upgrade.php!
        // Change length of vatnumber from 20 to 24.
        $table = new xmldb_table('local_shopping_cart_ledger');
        $field = new xmldb_field('vatnumber', XMLDB_TYPE_CHAR, '24', null, null, null, null, 'address_shipping');
        if ($dbman->field_exists($table, $field)) {
            $dbman->change_field_precision($table, $field);
        }

        // Add taxcountrycode was not install.xml until this upgrade.
        $field = new xmldb_field('taxcountrycode', XMLDB_TYPE_CHAR, '5', null, null, null, null, 'taxcategory');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Change allowinstallment to allow NULL.
        $table = new xmldb_table('local_shopping_cart_iteminfo');
        $field = new xmldb_field('allowinstallment', XMLDB_TYPE_INTEGER, '1', null, null, null, null, 'area');
        if ($dbman->field_exists($table, $field)) {
            $dbman->change_field_notnull($table, $field);
        }

        $table = new xmldb_table('local_shopping_cart_address');

        $field = new xmldb_field('name', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null, 'userid');
        if ($dbman->field_exists($table, $field)) {
            $DB->execute("UPDATE {local_shopping_cart_address} SET name = '' WHERE name IS NULL");
            $dbman->change_field_notnull($table, $field);
        }

        $field = new xmldb_field('state', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null, 'name');
        if ($dbman->field_exists($table, $field)) {
            $DB->execute("UPDATE {local_shopping_cart_address} SET state = '' WHERE state IS NULL");
            $dbman->change_field_precision($table, $field);
            $dbman->change_field_notnull($table, $field);
        }

        $field = new xmldb_field('address', XMLDB_TYPE_CHAR, '1000', null, XMLDB_NOTNULL, null, null, 'state');
        if ($dbman->field_exists($table, $field)) {
            $DB->execute("UPDATE {local_shopping_cart_address} SET address = '' WHERE address IS NULL");
            $dbman->change_field_notnull($table, $field);
        }

        $field = new xmldb_field('address2', XMLDB_TYPE_CHAR, '1000', null, XMLDB_NOTNULL, null, null, 'address');
        if ($dbman->field_exists($table, $field)) {
            $DB->execute("UPDATE {local_shopping_cart_address} SET address2 = '' WHERE address2 IS NULL");
            $dbman->change_field_precision($table, $field);
            $dbman->change_field_notnull($table, $field);
        }

        $field = new xmldb_field('city', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null, 'address2');
        if ($dbman->field_exists($table, $field)) {
            $DB->execute("UPDATE {local_shopping_cart_address} SET city = '' WHERE city IS NULL");
            $dbman->change_field_notnull($table, $field);
        }

        $field = new xmldb_field('zip', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, null, 'city');
        if ($dbman->field_exists($table, $field)) {
            $DB->execute("UPDATE {local_shopping_cart_address} SET zip = '' WHERE zip IS NULL");
            $dbman->change_field_precision($table, $field);
            $dbman->change_field_notnull($table, $field);
        }

        $field = new xmldb_field('phone', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, null, 'zip');
        if ($dbman->field_exists($table, $field)) {
            $DB->execute("UPDATE {local_shopping_cart_address} SET phone = '' WHERE phone IS NULL");
            $dbman->change_field_precision($table, $field);
            $dbman->change_field_notnull($table, $field);
        }

        // Mark upgrade savepoint.
        upgrade_plugin_savepoint(true, 2025081000, 'local', 'shopping_cart');
    }

    if ($oldversion < 2025081901) {
        // Define field nritems to be added to local_shopping_cart_history.
        $table = new xmldb_table('local_shopping_cart_history');
        $field = new xmldb_field('nritems', XMLDB_TYPE_INTEGER, '10', null, null, null, '1', 'vatnumber');

        // Conditionally launch add field nritems.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('multipliable', XMLDB_TYPE_INTEGER, '1', null, null, null, '0', 'nritems');

        // Conditionally launch add field multipliable.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define field nritems to be added to local_shopping_cart_ledger.
        $table = new xmldb_table('local_shopping_cart_ledger');
        $field = new xmldb_field('nritems', XMLDB_TYPE_INTEGER, '10', null, null, null, '1', 'vatnumber');

        // Conditionally launch add field nritems.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('multipliable', XMLDB_TYPE_INTEGER, '1', null, null, null, '0', 'nritems');

        // Conditionally launch add field multipliable.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2025081901, 'local', 'shopping_cart');
    }

    if ($oldversion < 2026071501) {
        // The reservations table is read/written on every cart interaction with
        // "WHERE userid = ? AND identifier IS NULL" (and once via identifier only),
        // but had no index besides the primary key, causing full table scans.
        $table = new xmldb_table('local_shopping_cart_reserv');

        $index = new xmldb_index('userid-identifier', XMLDB_INDEX_NOTUNIQUE, ['userid', 'identifier']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        $index = new xmldb_index('userid', XMLDB_INDEX_NOTUNIQUE, ['userid']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        $index = new xmldb_index('identifier', XMLDB_INDEX_NOTUNIQUE, ['identifier']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2026071501, 'local', 'shopping_cart');
    }

    if ($oldversion < 2026073001) {
        local_shopping_cart_create_coupon_and_guest_tables();

        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2026073001, 'local', 'shopping_cart');
    }

    if ($oldversion < 2026082700) {
        /* A site whose plugin version was already above 2026073001 when the coupons were introduced
        (the USI release line, 2026081802) never ran the step that creates the coupon and guest
        tables. Create them first, idempotently, so that the field change below finds its table
        instead of failing with a ddl_table_missing_exception. */
        local_shopping_cart_create_coupon_and_guest_tables();

        // The coupons table was created with discountpercentage as number(3, 1), which caps the
        // value at 99.9. A 100 % coupon (booking becomes free) therefore could not be stored.
        // Widen the precision to (4, 1). The field carries no index, so it can be changed directly.
        $table = new xmldb_table('local_shopping_cart_coupons');
        $field = new xmldb_field('discountpercentage', XMLDB_TYPE_NUMBER, '4, 1', null, null, null, '0', 'coupon');

        if ($dbman->field_exists($table, $field)) {
            $dbman->change_field_precision($table, $field);
        }

        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2026082700, 'local', 'shopping_cart');
    }

    if ($oldversion < 2026090300) {
        /* The step above is skipped on sites that come from the USI release line: their plugin
        version (2026081802) was already higher than its savepoint when coupons and guest checkout
        were introduced, so they would never get the tables. The statements are idempotent, so
        running them once more costs nothing on every other site. */
        local_shopping_cart_create_coupon_and_guest_tables();

        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2026090300, 'local', 'shopping_cart');
    }

    if ($oldversion < 2026091700) {
        // Coupons get a per-user usage limit and a counting mode (per checkout or per item).
        $table = new xmldb_table('local_shopping_cart_coupons');
        $field = new xmldb_field('maxnumberperuser', XMLDB_TYPE_INTEGER, '8', null, null, null, '0', 'maxnumber');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('countmode', XMLDB_TYPE_CHAR, '20', null, null, null, 'checkout', 'maxnumberperuser');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Usages are counted in the ledger, overall and per user, so both lookups need an index.
        $table = new xmldb_table('local_shopping_cart_ledger');
        $index = new xmldb_index('couponuser', XMLDB_INDEX_NOTUNIQUE, ['coupon', 'userid']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2026091700, 'local', 'shopping_cart');
    }

    if ($oldversion < 2026091701) {
        // A cancelled purchase gives its coupon usage back, found through the history entry.
        $table = new xmldb_table('local_shopping_cart_ledger');
        $index = new xmldb_index('schistoryid', XMLDB_INDEX_NOTUNIQUE, ['schistoryid', 'paymentstatus']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2026091701, 'local', 'shopping_cart');
    }

    if ($oldversion < 2026092200) {
        // Webhook endpoints the cart registers at a payment provider (one per payment account).
        $table = new xmldb_table('local_shopping_cart_gwwebhooks');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('accountid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('gateway', XMLDB_TYPE_CHAR, '50', null, XMLDB_NOTNULL, null, null);
        $table->add_field('webhookid', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('secret', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('accountgateway', XMLDB_INDEX_UNIQUE, ['accountid', 'gateway']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Recurring payments the provider collected for subscriptions bought through the cart.
        $table = new xmldb_table('local_shopping_cart_renewals');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('identifier', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('accountid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('gateway', XMLDB_TYPE_CHAR, '50', null, XMLDB_NOTNULL, null, null);
        $table->add_field('subscriptionid', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('externalinvoiceid', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('amount', XMLDB_TYPE_NUMBER, '10, 2', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('currency', XMLDB_TYPE_CHAR, '10', null, null, null, null);
        $table->add_field('periodstart', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('periodend', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('status', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, null);
        $table->add_field('invoicestatus', XMLDB_TYPE_CHAR, '20', null, null, null, null);
        $table->add_field('erpinvoiceid', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('externalinvoice', XMLDB_INDEX_UNIQUE, ['gateway', 'externalinvoiceid']);
        $table->add_index('identifier', XMLDB_INDEX_NOTUNIQUE, ['identifier']);
        $table->add_index('userid', XMLDB_INDEX_NOTUNIQUE, ['userid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2026092200, 'local', 'shopping_cart');
    }

    // The three steps below belong to the marketplace payments (Wunderbyte-GmbH/Wunderbyte-GmbH#2627). They were
    // developed as 2026120201, 2026120202 and 2026120900, i.e. not above the released 2.2.3 (2026120900), so a
    // site on 2.2.3 would have skipped them. All of them check what exists and are safe to run twice.
    if ($oldversion < 2026122200) {
        // Invoice numbers per cost center (#2634).
        $table = new xmldb_table('local_shopping_cart_invoices');
        $fields = [
            new xmldb_field('costcenter', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'invoiceid'),
            new xmldb_field('invoicetype', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'invoice', 'costcenter'),
            new xmldb_field('originalidentifier', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'invoicetype'),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }

        $table = new xmldb_table('local_shopping_cart_invoiceseq');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('costcenter', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('prefix', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('nextnumber', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('costcenter', XMLDB_INDEX_UNIQUE, ['costcenter']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2026122200, 'local', 'shopping_cart');
    }

    if ($oldversion < 2026122201) {
        // Coupons of a seller (#2638): owner cost center, code unique per cost center.
        $table = new xmldb_table('local_shopping_cart_coupons');
        $field = new xmldb_field('costcenter', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'timemodified');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        // The same code may now exist once per cost center, so the code itself is no longer unique.
        // A unique index on code + cost center would exceed Moodle's index length; the coupon form checks it.
        $index = new xmldb_index('coupon_idx', XMLDB_INDEX_UNIQUE, ['coupon']);
        if ($dbman->index_exists($table, $index)) {
            $dbman->drop_index($table, $index);
        }
        $index = new xmldb_index('coupon_idx', XMLDB_INDEX_NOTUNIQUE, ['coupon']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2026122201, 'local', 'shopping_cart');
    }

    // For further information please read {@link https://docs.moodle.org/dev/Upgrade_API}.
    //
    // You will also have to create the db/install.xml file by using the XMLDB Editor.
    // Documentation for the XMLDB Editor can be found at {@link https://docs.moodle.org/dev/XMLDB_editor}.

    if ($oldversion < 2026122202) {
        // Refunds through the payment gateway while credits are disabled (#2637).
        $table = new xmldb_table('local_shopping_cart_ledger');
        $fields = [
            new xmldb_field('refundid', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'multipliable'),
            new xmldb_field('parentledgerid', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'refundid'),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        if (!$dbman->table_exists('local_shopping_cart_refund')) {
            $dbman->install_one_table_from_xmldb_file(
                $CFG->dirroot . '/local/shopping_cart/db/install.xml',
                'local_shopping_cart_refund'
            );
        }

        // Shopping_cart savepoint reached.
        upgrade_plugin_savepoint(true, 2026122202, 'local', 'shopping_cart');
    }

    return true;
}
