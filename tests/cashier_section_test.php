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
 * Tests of the additional section of the cashier's desk.
 *
 * @package local_shopping_cart
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_shopping_cart;

use advanced_testcase;
use filter_shortcodes\local\registry\plugin_registry;
use local_shopping_cart\local\cashier_section;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The setting additonalcashiersection needs a valid shortcode, otherwise the default is shown with a warning.
 *
 * @package local_shopping_cart
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \local_shopping_cart\local\cashier_section
 */
final class cashier_section_test extends advanced_testcase {
    /**
     * The check needs filter_shortcodes and a plugin that registers the shortcode of the default.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        if (
            !class_exists(plugin_registry::class)
            || empty((new plugin_registry())->get_handler('allbookingoptions'))
        ) {
            $this->markTestSkipped('filter_shortcodes with the shortcode allbookingoptions (mod_booking) is needed.');
        }
        // The filter is active on the site, the tests of the other states switch it off themselves.
        filter_set_global_state('shortcodes', TEXTFILTER_ON);
    }

    /**
     * A new site gets the default, which is valid.
     */
    public function test_default_is_valid(): void {
        $this->assertSame('[allbookingoptions search=1 sort=1 filter=1 all=1]', cashier_section::DEFAULTVALUE);
        set_config('additonalcashiersection', cashier_section::DEFAULTVALUE, 'local_shopping_cart');

        $this->assertFalse(cashier_section::is_invalid());
        $this->assertSame(cashier_section::DEFAULTVALUE, cashier_section::get_text());
        $this->assertSame('', cashier_section::get_warning());
    }

    /**
     * A value with a known shortcode is kept as it is, without a warning.
     *
     * @param string $value
     */
    #[DataProvider('valid_values_provider')]
    public function test_valid_value_is_kept(string $value): void {
        set_config('additonalcashiersection', $value, 'local_shopping_cart');

        $this->assertFalse(cashier_section::is_invalid());
        $this->assertSame($value, cashier_section::get_text());
        $this->assertSame('', cashier_section::get_warning());
    }

    /**
     * Values with a known shortcode.
     *
     * @return array
     */
    public static function valid_values_provider(): array {
        return [
            'other shortcode' => ['[courselist cmid=5]'],
            'shortcode without arguments' => ['[allbookingoptions]'],
            'shortcode in html' => ['<p>Please choose:</p><p>[allbookingoptions search=1 perpage=3]</p>'],
            'unknown and known shortcode' => ['[sic] [allbookingoptions all=1]'],
        ];
    }

    /**
     * A value without a known shortcode falls back to the default, with a warning that links to the setting.
     *
     * @param string $value
     */
    #[DataProvider('invalid_values_provider')]
    public function test_invalid_value_falls_back_to_default(string $value): void {
        set_config('additonalcashiersection', $value, 'local_shopping_cart');

        $this->assertTrue(cashier_section::is_invalid());
        $this->assertSame(cashier_section::DEFAULTVALUE, cashier_section::get_text());

        $warning = cashier_section::get_warning();
        $this->assertStringContainsString('local_shopping_cart | additonalcashiersection', $warning);
        $this->assertStringContainsString(
            '/admin/settings.php?section=local_shopping_cart_settings#admin-additonalcashiersection"',
            $warning
        );
    }

    /**
     * Values without a known shortcode.
     *
     * @return array
     */
    public static function invalid_values_provider(): array {
        return [
            'empty' => [''],
            'former default' => ['..'],
            'text only' => ['<p>Welcome to the cashier\'s desk</p>'],
            'unknown shortcode' => ['[notashortcodeofthissite all=1]'],
            'mistyped shortcode' => ['[allbokingoptions search=1]'],
            'name without brackets' => ['allbookingoptions search=1'],
        ];
    }

    /**
     * A value that was never stored (get_config returns false) is treated like an empty one.
     */
    public function test_missing_value_falls_back_to_default(): void {
        unset_config('additonalcashiersection', 'local_shopping_cart');
        $this->assertSame(cashier_section::DEFAULTVALUE, cashier_section::get_text());
        $this->assertNotSame('', cashier_section::get_warning());
    }

    /**
     * Without filter_shortcodes the warning names the missing plugin. Only admins get the link to it.
     */
    public function test_warning_for_missing_filter_plugin(): void {
        $marketplace = 'https://marketplace.moodle.com/plugins/filter_shortcodes';

        $admin = cashier_section::build_warning(cashier_section::FILTER_MISSING, false, true);
        $this->assertStringContainsString('filter_shortcodes', $admin);
        $this->assertStringContainsString('href="' . $marketplace . '"', $admin);

        $cashier = cashier_section::build_warning(cashier_section::FILTER_MISSING, false, false);
        $this->assertStringContainsString('filter_shortcodes', $cashier);
        $this->assertStringNotContainsString('<a ', $cashier);
        $this->assertStringNotContainsString('marketplace', $cashier);

        // The missing plugin comes first: the setting cannot be judged without it.
        $this->assertSame($admin, cashier_section::build_warning(cashier_section::FILTER_MISSING, true, true));
        $this->assertStringNotContainsString('#admin-additonalcashiersection', $admin);

        // With the plugin, there is no such warning.
        $this->assertSame('', cashier_section::build_warning(cashier_section::FILTER_ACTIVE, false, true));
        $invalid = cashier_section::build_warning(cashier_section::FILTER_ACTIVE, true, true);
        $this->assertStringNotContainsString('marketplace', $invalid);
    }

    /**
     * The filter is installed, but not active in the system context: the warning says so,
     * and only admins get the link to "Manage filters".
     *
     * @param int $state the global state of the filter
     */
    #[DataProvider('inactive_filter_states_provider')]
    public function test_warning_for_disabled_filter_plugin(int $state): void {
        set_config('additonalcashiersection', cashier_section::DEFAULTVALUE, 'local_shopping_cart');
        $this->setAdminUser();
        $this->assertSame(cashier_section::FILTER_ACTIVE, cashier_section::shortcodes_filter_state());
        $this->assertSame('', cashier_section::get_warning());

        filter_set_global_state('shortcodes', $state);
        $this->assertSame(cashier_section::FILTER_DISABLED, cashier_section::shortcodes_filter_state());

        $admin = cashier_section::get_warning();
        $this->assertStringContainsString('not enabled', $admin);
        $this->assertStringContainsString('/admin/filters.php"', $admin);
        // It is not the warning of the missing plugin or of the invalid value.
        $this->assertStringNotContainsString('marketplace', $admin);
        $this->assertStringNotContainsString('#admin-additonalcashiersection', $admin);

        $this->setUser($this->getDataGenerator()->create_user());
        $cashier = cashier_section::get_warning();
        $this->assertStringContainsString('not enabled', $cashier);
        $this->assertStringNotContainsString('<a ', $cashier);

        // The disabled filter comes before an invalid value.
        set_config('additonalcashiersection', '..', 'local_shopping_cart');
        $this->assertSame($cashier, cashier_section::get_warning());
    }

    /**
     * The global states in which the filter does not work at the cashier's desk.
     *
     * @return array
     */
    public static function inactive_filter_states_provider(): array {
        return [
            'disabled' => [TEXTFILTER_DISABLED],
            'off, but available' => [TEXTFILTER_OFF],
        ];
    }

    /**
     * The template of the cashier's desk shows the warning above the section.
     */
    public function test_template_shows_the_warning(): void {
        global $OUTPUT;

        set_config('additonalcashiersection', '..', 'local_shopping_cart');
        $html = $OUTPUT->render_from_template('local_shopping_cart/cashier', [
            'userid' => 2,
            'additonalcashiersection' => 'SECTIONCONTENT',
            'additonalcashiersectionwarning' => cashier_section::get_warning(),
        ]);
        $this->assertStringContainsString('data-region="additonalcashiersection-warning"', $html);
        $this->assertStringContainsString('#admin-additonalcashiersection', $html);
        $this->assertLessThan(strpos($html, 'SECTIONCONTENT'), strpos($html, 'additonalcashiersection-warning'));

        $html = $OUTPUT->render_from_template('local_shopping_cart/cashier', [
            'userid' => 2,
            'additonalcashiersection' => 'SECTIONCONTENT',
            'additonalcashiersectionwarning' => '',
        ]);
        $this->assertStringNotContainsString('additonalcashiersection-warning', $html);
    }
}
