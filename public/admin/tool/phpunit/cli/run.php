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
 * Run PHPUnit tests, in parallel with ParaTest when the test site was initialised for it.
 *
 * The tests are run in parallel when the test site was initialised with:
 *   php admin/tool/phpunit/cli/init.php --parallel=N
 * Otherwise they are run in a single process, like vendor/bin/phpunit.
 *
 * @package    tool_phpunit
 * @copyright  2026 Huong Nguyen <huongnv13@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:ignore moodle.Files.MoodleInternal.MoodleInternalGlobalState
if (isset($_SERVER['REMOTE_ADDR'])) {
    die; // No access from web!
}

define('IGNORE_COMPONENT_CACHE', true);
define('CLI_SCRIPT', true);
define('ABORT_AFTER_CONFIG', true);

require_once(__DIR__ . '/../../../../config.php');
require_once(__DIR__ . '/../../../../lib/phpunit/bootstraplib.php');

// This script only waits for the test processes, which can take much longer than the default time limit.
set_time_limit(0);

$dirroot = realpath(__DIR__ . '/../../../../../');

$help = "
Run PHPUnit tests, in parallel when the test site was initialised for it.

Usage:
  php run.php [--processes=N | -p N] [--single-run] [PHPUNIT_OPTION]

Options:
-p, --processes=N  Use N parallel processes, at most the number the test site was initialised for.
                   By default all of them are used.
-s, --single-run   Run in a single process, even if the test site was initialised for parallel runs.
-h, --help         Print out this help

Any other option is passed on to PHPUnit (or ParaTest, which accepts the same options).

Tests that can not run in parallel (for example because they share an external service, like an LDAP server)
are marked with the 'noparallel' group. In a parallel run they are excluded from the parallel processes and then
run all together in a single process, after them. If --log-junit is used, the results of the second run are added to
the same file, so there is a single log for the whole run.

Initialise the test site for parallel runs with: php init.php --parallel=N
The main test site (php init.php) must be initialised too, as ParaTest uses it to load the tests.

Example from Moodle root directory:
\$ php public/admin/tool/phpunit/cli/run.php --testsuite core_dml_testsuite
";

$processes = 0;
$singlerun = false;
$passthrough = [];
$args = array_slice($_SERVER['argv'], 1);
for ($i = 0; $i < count($args); $i++) {
    $arg = $args[$i];
    if ($arg === '-h' || $arg === '--help') {
        echo $help;
        exit(0);
    }
    if ($arg === '-s' || $arg === '--single-run') {
        $singlerun = true;
        continue;
    }
    // The number of processes, like ParaTest accepts it: --processes=N, --processes N, -p N, -p=N and -pN.
    // All of them are handled here, as ParaTest would use more processes than the test sites that are initialised.
    if ($arg === '--processes' || $arg === '-p') {
        $value = $args[++$i] ?? '';
    } else if (preg_match('/^(?:--processes=|-p=?)(.*)$/', $arg, $matches)) {
        $value = $matches[1];
    } else {
        $passthrough[] = $arg;
        continue;
    }
    if (!ctype_digit($value) || (int) $value < 1) {
        phpunit_bootstrap_error(1, '--processes must be a positive integer.');
    }
    $processes = (int) $value;
}

$initialised = \core\test\phpunit\parallel\config::get_processes();
if (!$initialised && $processes > 1) {
    echo "The test site is not initialised for parallel runs, please use:\n";
    echo " php admin/tool/phpunit/cli/init.php --parallel={$processes}\n";
    exit(1);
}
if ($processes > $initialised && $initialised) {
    echo "Processes ({$processes}) is more than the test site was initialised for ({$initialised}).\n";
    exit(1);
}
$processes = $processes ?: $initialised;

$runner = new \core\test\phpunit\parallel\runner($dirroot);
if ($singlerun || $processes < 2) {
    exit($runner->run_single($passthrough));
}

exit($runner->run_parallel($processes, $passthrough));
