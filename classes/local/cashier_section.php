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
 * The additional section of the cashier's desk.
 *
 * @package local_shopping_cart
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_shopping_cart\local;

use context_system;
use filter_shortcodes\local\registry\plugin_registry;
use moodle_url;

/**
 * The additional section of the cashier's desk (setting additonalcashiersection): the list of the
 * items a cashier can put into the cart of a user. This list is made by a shortcode, so a value
 * without a shortcode leaves the cashier without anything to sell.
 *
 * @package local_shopping_cart
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cashier_section {
    /**
     * Default of the setting, also used when the stored value contains no valid shortcode.
     *
     * @var string
     */
    public const DEFAULTVALUE = '[allbookingoptions search=1 sort=1 filter=1 all=1]';

    /**
     * Where an admin gets the plugin filter_shortcodes.
     *
     * @var string
     */
    public const FILTERURL = 'https://marketplace.moodle.com/plugins/filter_shortcodes';

    /** @var string filter_shortcodes is not installed */
    public const FILTER_MISSING = 'missing';

    /** @var string filter_shortcodes is installed, but not active in the system context */
    public const FILTER_DISABLED = 'disabled';

    /** @var string filter_shortcodes is installed and active in the system context */
    public const FILTER_ACTIVE = 'active';

    /**
     * The text to show in the section, before it is formatted.
     *
     * @return string the stored value, or the default when the stored value is invalid
     */
    public static function get_text(): string {
        return self::is_invalid() ? self::DEFAULTVALUE : self::configured_value();
    }

    /**
     * Whether the stored value has to be replaced by the default: it contains no shortcode that is
     * known on this site. Without the plugin filter_shortcodes no value can be checked, so none is
     * called invalid: the value is shown as it is.
     *
     * @return bool
     */
    public static function is_invalid(): bool {
        return self::contains_valid_shortcode(self::configured_value()) === false;
    }

    /**
     * The warning to show above the section, empty when there is nothing to warn about. Only the
     * first one that applies is shown, as each of them has to be solved before the next one matters:
     * - filter_shortcodes is not installed, so no shortcode is turned into a list. Admins get a link
     *   to the plugin, as only they can install it.
     * - filter_shortcodes is installed, but not enabled. Admins get a link to "Manage filters".
     * - the stored value contains no valid shortcode, with a link to the setting.
     *
     * @return string HTML
     */
    public static function get_warning(): string {
        $filterstate = self::shortcodes_filter_state();
        return self::build_warning(
            $filterstate,
            $filterstate !== self::FILTER_MISSING && self::is_invalid(),
            has_capability('moodle/site:config', context_system::instance())
        );
    }

    /**
     * Builds the warning from the facts it depends on. It does not look at the site itself,
     * so every case can be tested, also the missing plugin on a site that has it.
     *
     * @param string $filterstate one of the FILTER_ constants
     * @param bool $invalid whether the stored value contains no valid shortcode
     * @param bool $canconfigure whether the user can install and enable plugins (gets the links to do so)
     * @return string HTML, empty when there is nothing to warn about
     */
    public static function build_warning(string $filterstate, bool $invalid, bool $canconfigure): string {
        if ($filterstate === self::FILTER_MISSING) {
            $warning = get_string('additonalcashiersection:nofilter', 'local_shopping_cart');
            if ($canconfigure) {
                $warning .= ' ' . get_string('additonalcashiersection:nofilterinstall', 'local_shopping_cart', self::FILTERURL);
            }
            return $warning;
        }
        if ($filterstate === self::FILTER_DISABLED) {
            $warning = get_string('additonalcashiersection:filterdisabled', 'local_shopping_cart');
            if ($canconfigure) {
                $url = new moodle_url('/admin/filters.php');
                $warning .= ' ' . get_string('additonalcashiersection:filterenable', 'local_shopping_cart', $url->out());
            }
            return $warning;
        }
        if (!$invalid) {
            return '';
        }
        $url = new moodle_url(
            '/admin/settings.php',
            ['section' => 'local_shopping_cart_settings'],
            'admin-additonalcashiersection'
        );
        return get_string('additonalcashiersection:invalid', 'local_shopping_cart', (object)[
            'url' => $url->out(),
            'default' => s(self::DEFAULTVALUE),
        ]);
    }

    /**
     * The state of the plugin filter_shortcodes for the cashier's desk: missing, installed but
     * not enabled, or active.
     *
     * The cashier's desk formats its text in the system context, so the filter has to be active
     * there. That is only the case with the state "On" in "Manage filters": "Disabled" switches it
     * off everywhere, and "Off, but available" only lets courses and activities switch it on.
     *
     * @return string one of the FILTER_ constants
     */
    public static function shortcodes_filter_state(): string {
        if (!self::shortcodes_filter_installed()) {
            return self::FILTER_MISSING;
        }
        $active = filter_get_active_in_context(context_system::instance());
        return isset($active['shortcodes']) ? self::FILTER_ACTIVE : self::FILTER_DISABLED;
    }

    /**
     * Whether the plugin filter_shortcodes is installed. It turns the shortcodes into their content,
     * and its registry knows which shortcodes exist.
     *
     * @return bool
     */
    public static function shortcodes_filter_installed(): bool {
        return class_exists(plugin_registry::class);
    }

    /**
     * Whether a text contains at least one shortcode that a plugin of this site has registered
     * (db/shortcodes.php), like [allbookingoptions ...] or [courselist ...]. Square brackets with
     * an unknown word, e.g. "[sic]" or a mistyped shortcode, do not count.
     *
     * @param string $text
     * @return bool|null null when filter_shortcodes is not installed, so nothing can be checked
     */
    public static function contains_valid_shortcode(string $text): ?bool {
        if (!self::shortcodes_filter_installed()) {
            return null;
        }
        // The name of a shortcode consists of lower case letters and digits (see filter_shortcodes_process_text()).
        if (!preg_match_all('~\[([a-z0-9]+)~', $text, $matches)) {
            return false;
        }
        $registry = new plugin_registry();
        foreach (array_unique($matches[1]) as $shortcode) {
            if (!empty($registry->get_handler($shortcode))) {
                return true;
            }
        }
        return false;
    }

    /**
     * The value of the setting as it is stored.
     *
     * @return string
     */
    private static function configured_value(): string {
        return (string)get_config('local_shopping_cart', 'additonalcashiersection');
    }
}
