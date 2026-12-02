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

namespace local_shopping_cart\form;

use local_shopping_cart\local\coupon;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once("$CFG->libdir/formslib.php");

use context;
use context_system;
use core_form\dynamic_form;
use local_shopping_cart\local\seller_account;
use moodle_exception;
use moodle_url;

/**
 * Dynamic add edit coupon form.
 * @copyright Wunderbyte GmbH <info@wunderbyte.at>
 * @package   local_shopping_cart
 * @author Georg Maißer
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class addedit_coupon extends dynamic_form {
    /**
     * Define the form fields.
     */
    protected function definition() {
        $mform = $this->_form;

        // Hidden ID for editing.
        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);

        // Context of the coupon page: system for admins, the seller's course for sellers (#2638).
        $mform->addElement('hidden', 'contextid');
        $mform->setType('contextid', PARAM_INT);
        $mform->setDefault('contextid', $this->get_context_for_dynamic_submission()->id);

        // Coupon code.
        $mform->addElement('text', 'coupon', get_string('coupon', 'local_shopping_cart'), ['maxlength' => 255]);
        $mform->setType('coupon', PARAM_RAW_TRIMMED);
        // The coupon column is varchar(255), so a longer code would fail on insert.
        $mform->addRule('coupon', null, 'maxlength', 255);

        // Discount type selector.
        $mform->addElement('select', 'discounttype', get_string('discounttype', 'local_shopping_cart'), [
            'percentage' => get_string('discountpercent', 'local_shopping_cart') . ' (%)',
            'absolute'   => get_string('discountabsolute', 'local_shopping_cart') .
                ' (' . get_string('absolute', 'local_shopping_cart') . ')',
        ]);
        $mform->setType('discounttype', PARAM_ALPHA);
        $mform->setDefault('discounttype', 'percentage');

        // Discount percentage.
        $mform->addElement(
            'float',
            'discountpercentage',
            get_string('discountpercent', 'local_shopping_cart') . ' (%)'
        );
        $mform->setType('discountpercentage', PARAM_FLOAT);
        $mform->setDefault('discountpercentage', 0);
        $mform->hideIf('discountpercentage', 'discounttype', 'neq', 'percentage');

        // Absolute discount.
        $mform->addElement(
            'float',
            'discountabsolute',
            get_string('discountabsolute', 'local_shopping_cart') .
            ' (' . get_string('absolute', 'local_shopping_cart') . ')'
        );
        $mform->setType('discountabsolute', PARAM_FLOAT);
        $mform->setDefault('discountabsolute', 0);
        $mform->hideIf('discountabsolute', 'discounttype', 'neq', 'absolute');

        // Currency (use Moodle core list).
        $currencies = get_string_manager()->get_list_of_currencies();
        $mform->addElement('select', 'currency', get_string('currency', 'moodle'), $currencies);
        $mform->setType('currency', PARAM_ALPHANUMEXT);
        $mform->setDefault('currency', 'EUR');
        $mform->hideIf('currency', 'discounttype', 'neq', 'absolute');

        // Maximum use count.
        $mform->addElement('text', 'maxnumber', get_string('maxnumber', 'local_shopping_cart'));
        $mform->setType('maxnumber', PARAM_INT);
        $mform->setDefault('maxnumber', 1);
        $mform->addHelpButton('maxnumber', 'maxnumber', 'local_shopping_cart');

        // Maximum use count per user.
        $mform->addElement('text', 'maxnumberperuser', get_string('maxnumberperuser', 'local_shopping_cart'));
        $mform->setType('maxnumberperuser', PARAM_INT);
        $mform->setDefault('maxnumberperuser', 0);
        $mform->addHelpButton('maxnumberperuser', 'maxnumberperuser', 'local_shopping_cart');

        // How usages are counted: per checkout or per discounted item.
        $mform->addElement(
            'select',
            'countmode',
            get_string('countmode', 'local_shopping_cart'),
            [
                coupon::COUNTMODE_CHECKOUT => get_string('countmodecheckout', 'local_shopping_cart'),
                coupon::COUNTMODE_ITEM => get_string('countmodeitem', 'local_shopping_cart'),
            ]
        );
        $mform->setType('countmode', PARAM_ALPHA);
        $mform->setDefault('countmode', coupon::COUNTMODE_CHECKOUT);
        $mform->addHelpButton('countmode', 'countmode', 'local_shopping_cart');

        // Active.
        $mform->addElement(
            'select',
            'active',
            get_string('active', 'moodle'),
            [
                1 => get_string('yes'),
                0 => get_string('no'),
            ]
        );
        $mform->setDefault('active', 1);
        $mform->setType('active', PARAM_INT);

        // Coupon type.
        $mform->addElement(
            'select',
            'coupontype',
            get_string('coupontype', 'local_shopping_cart'),
            [
                'couponoptin' => get_string('couponoptin', 'local_shopping_cart'),
                'couponoptout'   => get_string('couponoptout', 'local_shopping_cart'),
            ]
        );
        $mform->setType('coupontype', PARAM_ALPHA);
        // Opt-out is the safe default: an opt-in coupon has no effect at all until
        // items explicitly enable it in their item configuration.
        $mform->setDefault('coupontype', 'couponoptout');
        $mform->addHelpButton('coupontype', 'coupontype', 'local_shopping_cart');

        // Start time.
        $mform->addElement(
            'date_time_selector',
            'starttime',
            get_string('startdate', 'local_shopping_cart'),
            [
                'optional' => true,
            ]
        );
        $mform->setType('starttime', PARAM_INT);

        // End time.
        $mform->addElement(
            'date_time_selector',
            'endtime',
            get_string('enddate', 'local_shopping_cart'),
            [
                'optional' => true,
            ]
        );
        $mform->setType('endtime', PARAM_INT);

        // Admins can give a coupon to a seller; sellers' coupons always belong to themselves.
        if ($this->seller_costcenter() === null) {
            $mform->addElement('text', 'costcenter', get_string('couponcostcenter', 'local_shopping_cart'), ['maxlength' => 255]);
            $mform->setType('costcenter', PARAM_TEXT);
            $mform->addHelpButton('costcenter', 'couponcostcenter', 'local_shopping_cart');
        }
    }

    /**
     * Cost center of the seller managing coupons in a course, or null on the admin page.
     *
     * @return string|null
     * @throws moodle_exception If the course belongs to no seller.
     */
    private function seller_costcenter(): ?string {
        $context = $this->get_context_for_dynamic_submission();
        if ($context->contextlevel == CONTEXT_SYSTEM) {
            return null;
        }
        $costcenter = seller_account::costcenter_for_context($context);
        if ($costcenter === null) {
            throw new moodle_exception('nopermissions', 'error', '', get_string('managecoupons', 'local_shopping_cart'));
        }
        return $costcenter;
    }

    /**
     * Server-side validation.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        global $DB;

        $errors = parent::validation($data, $files);

        // The code is what users type in, so it must not be empty and must be unique.
        // A code is unique per cost center (seller); the site-wide coupons count as one cost center (#2638).
        $code = trim((string) ($data['coupon'] ?? ''));
        $costcenter = $this->seller_costcenter() ?? trim((string) ($data['costcenter'] ?? ''));
        if ($code === '') {
            $errors['coupon'] = get_string('required');
        } else if (
            $DB->record_exists_select(
                'local_shopping_cart_coupons',
                $DB->sql_equal('coupon', ':coupon', false) . ' AND id <> :id AND '
                    . ($costcenter === '' ? "(costcenter IS NULL OR costcenter = '')" : 'costcenter = :costcenter'),
                ['coupon' => $code, 'costcenter' => $costcenter, 'id' => (int) ($data['id'] ?? 0)]
            )
        ) {
            $errors['coupon'] = get_string('couponcodeexists', 'local_shopping_cart');
        }

        if ($data['discounttype'] === 'percentage') {
            if ($data['discountpercentage'] < 0 || $data['discountpercentage'] > 100) {
                $errors['discountpercentage'] = get_string('invalidpercentage', 'local_shopping_cart');
            }
        } else {
            if ($data['discountabsolute'] < 0) {
                $errors['discountabsolute'] = get_string('invalidabsolute', 'local_shopping_cart');
            }
        }

        if ((int) $data['maxnumber'] < 0) {
            $errors['maxnumber'] = get_string('invalidmaxnumber', 'local_shopping_cart');
        }
        if ((int) $data['maxnumberperuser'] < 0) {
            $errors['maxnumberperuser'] = get_string('invalidmaxnumber', 'local_shopping_cart');
        }

        if (
            !empty($data['endtime'])
            && !empty($data['starttime'])
            && $data['endtime'] < $data['starttime']
        ) {
            $errors['endtime'] = get_string('endbeforestart', 'local_shopping_cart');
        }

        return $errors;
    }

    /**
     * Process the form submission, used if form was submitted via AJAX
     *
     * This method can return scalar values or arrays that can be json-encoded, they will be passed to the caller JS.
     *
     * Submission data can be accessed as: $this->get_data()
     *
     * @return mixed
     */
    public function process_dynamic_submission() {

        global $USER;

        $data = $this->get_data();

        if ($data->discounttype === 'percentage') {
            $data->discountabsolute = 0;
            $data->currency = '';
        } else {
            $data->discountpercentage = 0;
        }

        coupon::add_edit_coupon(
            $data->id,
            $data->coupon,
            $data->discountpercentage,
            $data->discountabsolute,
            $data->currency,
            $data->maxnumber,
            $data->active,
            $data->starttime,
            $data->endtime,
            $USER->id,
            $data->coupontype,
            (int) $data->maxnumberperuser,
            $data->countmode,
            $this->seller_costcenter() ?? trim((string) ($data->costcenter ?? ''))
        );

        $data->reload = true;
        return $data;
    }

    /**
     * Load existing data.
     */
    public function set_data_for_dynamic_submission(): void {
        global $DB;

        $data = $this->_ajaxformdata ?? $this->_customdata ?? [];
        $id = $data['id'] ?? 0;
        if ($id) {
            $record = $DB->get_record('local_shopping_cart_coupons', ['id' => $id], '*', MUST_EXIST);
            $record->discounttype = ($record->discountabsolute > 0) ? 'absolute' : 'percentage';
            $record->contextid = $this->get_context_for_dynamic_submission()->id;
            $this->set_data($record);
        }
    }

    /**
     * Where the form submits to.
     */
    protected function get_page_url(): moodle_url {
        return new moodle_url('/local/shopping_cart/coupons.php', ['contextid' => $this->get_context_for_dynamic_submission()->id]);
    }

    /**
     * Returns form context
     *
     * If context depends on the form data, it is available in $this->_ajaxformdata or
     * by calling $this->optional_param()
     *
     * @return context
     */
    protected function get_context_for_dynamic_submission(): context {
        $contextid = (int)($this->_ajaxformdata['contextid'] ?? $this->_customdata['contextid'] ?? 0);
        return $contextid ? context::instance_by_id($contextid) : context_system::instance();
    }

    /**
     * Check access for dynamic submission.
     *
     * @return void
     */
    protected function check_access_for_dynamic_submission(): void {
        global $DB;

        require_capability('local/shopping_cart:editcoupons', $this->get_context_for_dynamic_submission());

        // Sellers can only edit their own coupons (#2638).
        $sellercostcenter = $this->seller_costcenter();
        $id = (int)($this->_ajaxformdata['id'] ?? $this->_customdata['id'] ?? 0);
        if ($sellercostcenter !== null && $id) {
            $owner = (string)$DB->get_field('local_shopping_cart_coupons', 'costcenter', ['id' => $id], MUST_EXIST);
            if ($owner !== $sellercostcenter) {
                throw new moodle_exception('nopermissions', 'error', '', get_string('managecoupons', 'local_shopping_cart'));
            }
        }
    }

    /**
     * Returns url to set in $PAGE->set_url() when form is being rendered or submitted via AJAX
     *
     * This is used in the form elements sensitive to the page url, such as Atto autosave in 'editor'
     *
     * If the form has arguments (such as 'id' of the element being edited), the URL should
     * also have respective argument.
     *
     * @return moodle_url
     */
    protected function get_page_url_for_dynamic_submission(): moodle_url {
        return $this->get_page_url();
    }
}
