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
 * Tests for the parallel run process.
 *
 * @package    core
 * @category   test
 * @copyright  2026 Huong Nguyen <huongnv13@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(process::class)]
final class process_test extends \advanced_testcase {
    /** @var string|false The original PARATEST environment variable. */
    private string|false $paratest;

    /** @var string|false The original TEST_TOKEN environment variable. */
    private string|false $token;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->paratest = getenv('PARATEST');
        $this->token = getenv('TEST_TOKEN');
    }

    #[\Override]
    protected function tearDown(): void {
        // The tests can be running in a process of a parallel run, so put the environment back.
        putenv($this->paratest === false ? 'PARATEST' : "PARATEST={$this->paratest}");
        putenv($this->token === false ? 'TEST_TOKEN' : "TEST_TOKEN={$this->token}");
        parent::tearDown();
    }

    /**
     * Set the environment of a process.
     *
     * @param string|null $paratest The value of PARATEST, null to remove it.
     * @param string|null $token The value of TEST_TOKEN, null to remove it.
     */
    private function set_environment(
        ?string $paratest,
        ?string $token,
    ): void {
        putenv($paratest === null ? 'PARATEST' : "PARATEST={$paratest}");
        putenv($token === null ? 'TEST_TOKEN' : "TEST_TOKEN={$token}");
    }

    /**
     * Data provider for {@see self::test_get_current()}.
     *
     * @return array[]
     */
    public static function get_current_provider(): array {
        return [
            'Not a parallel run' => [null, null, 0],
            'Both set' => ['1', '3', 3],
            'Token without ParaTest' => [null, '3', 0],
            'ParaTest without token' => ['1', null, 0],
            'Empty token' => ['1', '', 0],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('get_current_provider')]
    public function test_get_current(
        ?string $paratest,
        ?string $token,
        int $expected,
    ): void {
        $this->set_environment($paratest, $token);
        $this->assertSame($expected, process::get_current());
    }

    public function test_update_cfg_outside_a_parallel_run(): void {
        global $CFG;
        $this->resetAfterTest();

        $this->set_environment(null, null);
        // It is already set when the tests themselves run in a process of a parallel run.
        unset($CFG->phpunit_parallel_process);
        $CFG->phpunit_dataroot = '/path/to/dataroot';
        $CFG->phpunit_prefix = 'phpu_';

        process::update_cfg();

        $this->assertSame('/path/to/dataroot', $CFG->phpunit_dataroot);
        $this->assertSame('phpu_', $CFG->phpunit_prefix);
        $this->assertObjectNotHasProperty('phpunit_parallel_process', $CFG);
    }

    public function test_update_cfg(): void {
        global $CFG;
        $this->resetAfterTest();

        $this->set_environment('1', '2');
        $CFG->phpunit_dataroot = '/path/to/dataroot/';
        // The default behaviour must not depend on the config.php of the site running the tests.
        unset($CFG->phpunit_parallel_run);
        $CFG->phpunit_prefix = 'phpu_';

        process::update_cfg();

        $this->assertSame(2, $CFG->phpunit_parallel_process);
        $this->assertSame('/path/to/dataroot/phpunit/phpunitrun2', $CFG->phpunit_dataroot);
        $this->assertSame('phpu2_', $CFG->phpunit_prefix);
    }

    public function test_get_prefix(): void {
        $this->assertSame('phpu1_', process::get_prefix('phpu_', 1));
        $this->assertSame('phpu12_', process::get_prefix('phpu_', 12));
        $this->assertSame('t3_', process::get_prefix('t_', 3));
        // Without a trailing underscore, the prefix of the process must not start with the main prefix.
        $this->assertSame('w2_phpu_', process::get_prefix('phpu', 2));
    }

    public function test_update_cfg_with_overrides(): void {
        global $CFG;
        $this->resetAfterTest();

        $this->set_environment('1', '2');
        $CFG->phpunit_dataroot = '/path/to/dataroot';
        $CFG->phpunit_prefix = 'phpu_';
        $CFG->phpunit_dbname = 'main';
        $CFG->phpunit_parallel_run = [
            ['phpunit_dbname' => 'one'],
            ['phpunit_dataroot' => '/path/two', 'phpunit_prefix' => 'two_', 'phpunit_dbname' => 'two', 'unknown' => 'ignored'],
        ];

        process::update_cfg();

        $this->assertSame('/path/two', $CFG->phpunit_dataroot);
        $this->assertSame('two_', $CFG->phpunit_prefix);
        $this->assertSame('two', $CFG->phpunit_dbname);
        $this->assertObjectNotHasProperty('unknown', $CFG);
    }
}
