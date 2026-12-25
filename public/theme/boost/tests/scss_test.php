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

namespace theme_boost;

/**
 * Unit tests for scss compilation.
 *
 * @package   theme_boost
 * @copyright 2016 onwards Ankit Agarwal
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class scss_test extends \advanced_testcase {
    /**
     * Test that boost can be compiled using SassC (the defacto implemention).
     */
    public function test_scss_compilation_with_sassc(): void {
        if (!defined('PHPUNIT_PATH_TO_SASSC')) {
            $this->markTestSkipped('Path to SassC not provided');
        }

        $this->resetAfterTest();
        set_config('pathtosassc', PHPUNIT_PATH_TO_SASSC);

        $this->assertNotEmpty(
            \theme_config::load('boost')->get_css_content_debug('scss', null, null)
        );
    }

    /**
     * Test that the design system primary tokens follow the brand colour.
     *
     * @dataProvider design_system_brand_colour_provider
     * @param string $setting The theme_boost setting used to set the brand colour.
     * @param string $value The value of that setting.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('design_system_brand_colour_provider')]
    public function test_design_system_tokens_follow_brand_colour(string $setting, string $value): void {
        $this->resetAfterTest();
        set_config($setting, $value, 'theme_boost');

        // The tints and shades of #c83264, mixed in the same proportions as the design system blue ramp.
        $this->assert_design_system_tokens([
            'bg-interactive-primary-default' => '#c83264',
            'bg-interactive-primary-default-light' => '#faebf0',
            'bg-interactive-primary-hover' => '#a02850',
            'bg-interactive-primary-active' => '#781e3c',
            'bg-interactive-primary-disabled' => '#e9adc1',
            'bg-feedback-primary-default' => '#c83264',
            'bg-feedback-primary-light' => '#faebf0',
            'bg-feedback-primary-subtle' => '#f4d6e0',
            'border-interactive-primary-default' => '#c83264',
            'border-interactive-primary-hover' => '#c83264',
            'border-interactive-primary-active' => '#a02850',
            'border-interactive-primary-disabled' => '#de84a2',
            'border-feedback-primary' => '#e9adc1',
            'text-link-primary-default' => '#c83264',
            'text-link-primary-hover' => '#a02850',
            'text-link-primary-disabled' => '#de84a2',
            'text-feedback-primary' => '#501428',
            'spinner-primary-track' => '#f4d6e0',
            'spinner-primary-indicator' => '#781e3c',
            'focus-default' => '#c83264',
        ]);
    }

    /**
     * Data provider for the ways a brand colour can be set.
     *
     * @return array
     */
    public static function design_system_brand_colour_provider(): array {
        return [
            'Brand colour setting' => ['brandcolor', '#c83264'],
            'Raw initial SCSS' => ['scsspre', '$primary: #c83264;'],
        ];
    }

    /**
     * Test that the design system primary tokens keep their own values when there is no brand colour.
     */
    public function test_design_system_tokens_without_brand_colour(): void {
        $this->resetAfterTest();
        set_config('brandcolor', '', 'theme_boost');

        $this->assert_design_system_tokens([
            'bg-interactive-primary-default' => '#0f6cbf',
            'bg-interactive-primary-hover' => '#0c5699',
            'bg-feedback-primary-light' => '#e7f0f9',
            'text-feedback-primary' => '#062b4c',
        ]);
    }

    /**
     * Assert the light mode values of design system custom properties in the compiled Boost CSS.
     *
     * A difference of one in a colour channel is accepted, as it comes from rounding.
     *
     * @param array $expected Hex colours, keyed by the custom property name without its "--mds-" prefix.
     */
    protected function assert_design_system_tokens(array $expected): void {
        $css = \theme_config::load('boost')->get_css_content_debug('scss', null, null);

        foreach ($expected as $token => $colour) {
            // The first declaration is the light mode one, on :root.
            $this->assertEquals(1, preg_match("/--mds-{$token}:\s*(#[0-9a-f]{6})\s*;/i", $css, $matches), $token);
            $this->assertEqualsWithDelta(
                array_map('hexdec', str_split(substr($colour, 1), 2)),
                array_map('hexdec', str_split(substr($matches[1], 1), 2)),
                1,
                "--mds-{$token} is {$matches[1]}, expected {$colour}",
            );
        }
    }
}
