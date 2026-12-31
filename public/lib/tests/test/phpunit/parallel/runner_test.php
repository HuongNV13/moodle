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

declare(strict_types=1);

namespace core\test\phpunit\parallel;

/**
 * Tests for the parallel run runner.
 *
 * @package    core
 * @category   test
 * @copyright  2026 Huong Nguyen <huongnv13@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(runner::class)]
final class runner_test extends \advanced_testcase {
    public function test_build_command(): void {
        $php = escapeshellarg(PHP_BINARY);
        $this->assertSame(
            "{$php} '/path/to/paratest' '--processes=4' '--filter' 'a b'",
            runner::build_command('/path/to/paratest', ['--processes=4', '--filter', 'a b']),
        );
    }

    /**
     * Data provider for {@see self::test_extract_groups()}.
     *
     * @return array[]
     */
    public static function extract_groups_provider(): array {
        return [
            'No group' => [['--testsuite', 'core'], ['--testsuite', 'core'], []],
            'Separate value' => [['--group', 'smoke', '--testsuite', 'core'], ['--testsuite', 'core'], ['smoke']],
            'Equals sign' => [['--group=smoke', '--filter', 'a'], ['--filter', 'a'], ['smoke']],
            'Several' => [['--group', 'a,b', '--group=c'], [], ['a', 'b', 'c']],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('extract_groups_provider')]
    public function test_extract_groups(
        array $args,
        array $expectedargs,
        array $expectedgroups,
    ): void {
        $this->assertSame([$expectedargs, $expectedgroups], runner::extract_groups($args));
    }

    public function test_remove_filter(): void {
        $this->assertSame(
            ['--testsuite', 'core', '--group', 'a'],
            runner::remove_filter(['--filter', 'x', '--testsuite', 'core', '--filter=y', '--group', 'a']),
        );
    }

    public function test_get_filter(): void {
        $filter = runner::get_filter([
            'core\\a_test::test_one',
            'mod_b\\c_test::test_two#size 1, a',
            'mod_b\\c_test::test_three#0',
        ]);

        $this->assertSame(1, preg_match($filter, 'core\\a_test::test_one'));
        // The list has method#name for a data set, the filter is matched with method with data set "name".
        $this->assertSame(1, preg_match($filter, 'mod_b\\c_test::test_two with data set "size 1, a"'));
        $this->assertSame(1, preg_match($filter, 'mod_b\\c_test::test_three with data set #0'));
        $this->assertSame(0, preg_match($filter, 'mod_b\\c_test::test_two with data set "size 1000, a"'));
        $this->assertSame(0, preg_match($filter, 'core\\a_test::test_one with data set "x"'));
        $this->assertSame(0, preg_match($filter, 'core\\a_test::test_one_more'));
        $this->assertSame(0, preg_match($filter, 'other\\a_test::test_one'));
    }

    /**
     * Data provider for {@see self::test_get_noparallel_junit_args()}.
     *
     * @return array[]
     */
    public static function get_noparallel_junit_args_provider(): array {
        return [
            'No log' => [['--testsuite', 'core'], ['--testsuite', 'core']],
            'Separate value' => [
                ['--log-junit', '/tmp/log.junit', '--testsuite', 'core'],
                ['--log-junit', '/tmp/log-noparallel.junit', '--testsuite', 'core'],
            ],
            'Equals sign' => [['--log-junit=/tmp/log.xml'], ['--log-junit=/tmp/log-noparallel.xml']],
            'No directory' => [['--log-junit=log.xml'], ['--log-junit=log-noparallel.xml']],
            'No extension' => [['--log-junit=/tmp/log'], ['--log-junit=/tmp/log-noparallel']],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('get_noparallel_junit_args_provider')]
    public function test_get_noparallel_junit_args(
        array $args,
        array $expected,
    ): void {
        $this->assertSame($expected, runner::get_noparallel_junit_args($args));
    }

    public function test_get_junit_path(): void {
        $this->assertNull(runner::get_junit_path(['--testsuite', 'core']));
        $this->assertSame('/tmp/log.junit', runner::get_junit_path(['--log-junit', '/tmp/log.junit']));
        $this->assertSame('/tmp/log.junit', runner::get_junit_path(['--testsuite', 'core', '--log-junit=/tmp/log.junit']));
    }

    public function test_merge_junit(): void {
        $dir = make_request_directory();
        $parallel = "{$dir}/log.junit";
        $noparallel = "{$dir}/log-noparallel.junit";
        file_put_contents($parallel, <<<XML
            <?xml version="1.0" encoding="UTF-8"?>
            <testsuites name="PHPUnit tests">
              <testsuite name="" tests="2" assertions="3" errors="0" failures="1" skipped="0" time="1.500000">
                <testsuite name="a\\one_test" file="/a/one_test.php"
                    tests="2" assertions="3" errors="0" failures="1" skipped="0" time="1.5">
                  <testcase name="test_a" class="a\\one_test" classname="a.one_test" file="/a/one_test.php" line="1"/>
                </testsuite>
              </testsuite>
            </testsuites>
            XML);
        file_put_contents($noparallel, <<<XML
            <?xml version="1.0" encoding="UTF-8"?>
            <testsuites>
              <testsuite name="phpunit.xml" tests="1" assertions="4" errors="0" failures="0" skipped="1" time="0.250000">
                <testsuite name="core_testsuite" tests="1" assertions="4" errors="0" failures="0" skipped="1" time="0.25">
                  <testsuite name="b\\two_test" file="/b/two_test.php"
                      tests="1" assertions="4" errors="0" failures="0" skipped="1" time="0.25">
                    <testcase name="test_b" class="b\\two_test" classname="b.two_test" file="/b/two_test.php" line="1"/>
                  </testsuite>
                </testsuite>
              </testsuite>
            </testsuites>
            XML);

        runner::merge_junit($parallel, $noparallel);

        $this->assertFileDoesNotExist($noparallel);
        $xml = simplexml_load_file($parallel);
        $this->assertSame(2, count($xml->xpath('//testsuite[@file]')));
        $this->assertSame(2, count($xml->xpath('//testcase')));
        $top = $xml->testsuite;
        $this->assertSame('3', (string) $top['tests']);
        $this->assertSame('7', (string) $top['assertions']);
        $this->assertSame('1', (string) $top['failures']);
        $this->assertSame('1', (string) $top['skipped']);
        $this->assertEqualsWithDelta(1.75, (float) $top['time'], 0.0001);
    }

    public function test_merge_junit_without_parallel_log(): void {
        $dir = make_request_directory();
        file_put_contents("{$dir}/log-noparallel.junit", '<testsuites/>');

        runner::merge_junit("{$dir}/log.junit", "{$dir}/log-noparallel.junit");

        $this->assertFileExists("{$dir}/log.junit");
        $this->assertFileDoesNotExist("{$dir}/log-noparallel.junit");
    }

    public function test_merge_junit_without_noparallel_log(): void {
        $dir = make_request_directory();
        file_put_contents("{$dir}/log.junit", '<testsuites/>');

        runner::merge_junit("{$dir}/log.junit", "{$dir}/log-noparallel.junit");

        $this->assertFileExists("{$dir}/log.junit");
    }
}
