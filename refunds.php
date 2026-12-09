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
 * Open refunds while customer credits are disabled: retry through the gateway or confirm as paid back (#2637).
 *
 * @package    local_shopping_cart
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_shopping_cart\local\refund_manager;

require_once(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/local/shopping_cart/lib.php');
require_once($CFG->dirroot . '/user/lib.php');

require_login();
$context = context_system::instance();
require_capability('local/shopping_cart:cashier', $context);

$url = new moodle_url('/local/shopping_cart/refunds.php');
$PAGE->set_context($context);
$PAGE->set_url($url);
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('refunds:title', 'local_shopping_cart'));
$PAGE->set_heading(get_string('refunds:title', 'local_shopping_cart'));

$action = optional_param('action', '', PARAM_ALPHA);
if ($action !== '' && confirm_sesskey()) {
    $id = required_param('id', PARAM_INT);
    try {
        if ($action === 'retry') {
            $row = refund_manager::retry($id);
        } else if ($action === 'confirm') {
            $row = refund_manager::confirm_external($id, trim(optional_param('note', '', PARAM_TEXT)));
        } else {
            throw new moodle_exception('invalidparameter', 'debug');
        }
        $message = get_string('refunds:status_' . $row->status, 'local_shopping_cart');
        redirect($url, $message, null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (moodle_exception $e) {
        redirect($url, $e->getMessage(), null, \core\output\notification::NOTIFY_ERROR);
    }
}

$table = new html_table();
$table->head = [
    get_string('date'),
    get_string('user'),
    get_string('refunds:item', 'local_shopping_cart'),
    get_string('refunds:amount', 'local_shopping_cart'),
    get_string('status'),
    get_string('refunds:note', 'local_shopping_cart'),
    get_string('actions'),
];
$table->attributes['class'] = 'generaltable local_shopping_cart_refunds';
$rows = refund_manager::get_open();
$users = $rows ? user_get_users_by_id(array_unique(array_column($rows, 'userid'))) : [];
foreach ($rows as $row) {
    $user = $users[$row->userid] ?? null;
    $actions = '';
    if ($row->status === refund_manager::STATUS_FAILED) {
        $actions .= $OUTPUT->single_button(
            new moodle_url($url, ['action' => 'retry', 'id' => $row->id, 'sesskey' => sesskey()]),
            get_string('refunds:retry', 'local_shopping_cart'),
            'post'
        );
    }
    if (in_array($row->status, [refund_manager::STATUS_FAILED, refund_manager::STATUS_EXTERNAL_PENDING], true)) {
        $actions .= html_writer::start_tag('form', ['method' => 'post', 'action' => $url->out(false), 'class' => 'mt-1'])
            . html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()])
            . html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'action', 'value' => 'confirm'])
            . html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'id', 'value' => $row->id])
            . html_writer::empty_tag('input', [
                'type' => 'text',
                'name' => 'note',
                'class' => 'form-control form-control-sm mb-1',
                'placeholder' => get_string('refunds:noteplaceholder', 'local_shopping_cart'),
            ])
            . html_writer::tag('button', get_string('refunds:confirm', 'local_shopping_cart'), [
                'type' => 'submit',
                'class' => 'btn btn-secondary btn-sm',
            ])
            . html_writer::end_tag('form');
    }
    $table->data[] = [
        userdate($row->timecreated, get_string('strftimedatetimeshort', 'langconfig')),
        $user ? html_writer::link(new moodle_url('/user/profile.php', ['id' => $user->id]), fullname($user)) : $row->userid,
        format_string($row->itemname),
        format_float((float)$row->amount, 2) . ' ' . s($row->currency),
        get_string('refunds:status_' . $row->status, 'local_shopping_cart'),
        s((string)$row->lasterror),
        $actions,
    ];
}

echo $OUTPUT->header();
echo html_writer::tag('p', get_string('refunds:intro', 'local_shopping_cart'));
if ($rows) {
    echo html_writer::table($table);
} else {
    echo $OUTPUT->notification(get_string('refunds:none', 'local_shopping_cart'), 'info');
}
echo $OUTPUT->footer();
