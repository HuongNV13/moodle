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
 * All in one init script - PHP version.
 *
 * @package    tool_phpunit
 * @copyright  2012 Petr Skoda {@link http://skodak.org}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

if (isset($_SERVER['REMOTE_ADDR'])) {
    die; // No access from web!
}

// Force OPcache reset if used, we do not want any stale caches
// when preparing test environment.
if (function_exists('opcache_reset')) {
    opcache_reset();
}

define('IGNORE_COMPONENT_CACHE', true);

// It makes no sense to use BEHAT_CLI for this script (you cannot initialise PHPunit starting from
// the Behat environment), so in case user has set tne environment variable, disable it.
putenv('BEHAT_CLI=0');

require_once(__DIR__.'/../../../../lib/clilib.php');
require_once(__DIR__.'/../../../../lib/phpunit/bootstraplib.php');
require_once(__DIR__.'/../../../../lib/testing/lib.php');

$autoload = __DIR__ . '/../../../../../vendor/autoload.php';
if (file_exists($autoload)) {
    require_once($autoload);
}

list($options, $unrecognized) = cli_get_params(
    [
        'help'                 => false,
        'disable-composer'     => false,
        'composer-upgrade'     => true,
        'composer-self-update' => true,
        'parallel'             => 0,
        'process'              => 0,
    ],
    [
        'h' => 'help',
        'j' => 'parallel',
    ]
);

$help = "
Utilities to initialise the PHPUnit test site.

Usage:
  php init.php [--no-composer-self-update] [--no-composer-upgrade]
               [--parallel=N] [--help]

--no-composer-self-update
                    Prevent upgrade of the composer utility using its self-update command

--no-composer-upgrade
                    Prevent update development dependencies using composer

--disable-composer
                    A shortcut to disable composer self-update and dependency update
                    Note: Installation of composer and/or dependencies will still happen as required

-j, --parallel=N    Initialise N separate test sites, one for each process of a parallel run.
                    Process n uses its own data directory and database prefix, see
                    \$CFG->phpunit_parallel_run in config-dist.php.
                    run.php then runs the tests in parallel automatically. Initialising without
                    this option (or with 1) goes back to a single process.

-h, --help          Print out this help

Example from Moodle root directory:
\$ php admin/tool/phpunit/cli/init.php
";

if (!empty($options['help'])) {
    echo $help;
    exit(0);
}

if ((int) $options['process'] > 0) {
    // Internal: initialise only the test site of one parallel process, started by the --parallel option below.
    define('CLI_SCRIPT', true);
    define('ABORT_AFTER_CONFIG', true);
    require(__DIR__ . '/../../../../config.php');
    exit(\core\test\phpunit\parallel\initialiser::init_site((int) $options['process']));
}

echo "Initialising Moodle PHPUnit test environment...\n";

if ($options['disable-composer']) {
    // Disable self-update and upgrade easily.
    // Note: Installation will still occur regardless of this setting.
    $options['composer-self-update'] = false;
    $options['composer-upgrade'] = false;
}

// Install and update composer and dependencies as required.
testing_update_composer_dependencies($options['composer-self-update'], $options['composer-upgrade']);

chdir(__DIR__);

if ($options['parallel'] === true) {
    // A short option needs an equals sign, like -j=4, otherwise it has no value.
    phpunit_bootstrap_error(1, '--parallel needs a number of processes, for example --parallel=4 or -j=4.');
}
// Check the value before using it, as anything that is not a number would be taken as 0, which goes back to a single
// process and drops the test sites of the processes.
if (!is_int($options['parallel']) && !ctype_digit((string) $options['parallel'])) {
    phpunit_bootstrap_error(1, "--parallel must be a positive integer, '{$options['parallel']}' is not.");
}
$parallel = (int) $options['parallel'];
if ($parallel < 2) {
    // A single process is not run in parallel.
    $parallel = 0;
}

define('CLI_SCRIPT', true);
define('ABORT_AFTER_CONFIG', true);
require(__DIR__ . '/../../../../config.php');

// The test sites of the processes that are not needed any more (initialising 2 after 4, or going back to a single process)
// are dropped first, and the recorded number of processes is lowered to the ones that are left. The record must always
// tell how many test sites there may be, even if the initialisation fails, as util.php --drop relies on it.
$previous = \core\test\phpunit\parallel\config::get_processes();
if ($previous > $parallel) {
    $code = \core\test\phpunit\parallel\initialiser::drop_workers($previous, $parallel + 1);
    if ($code) {
        exit($code);
    }
    \core\test\phpunit\parallel\config::set_processes($parallel);
}

if ($parallel) {
    $code = \core\test\phpunit\parallel\initialiser::init_all($parallel);
} else {
    $code = \core\test\phpunit\parallel\initialiser::init_site(0);
}
if ($code) {
    exit($code);
}

passthru(\core\test\phpunit\parallel\initialiser::get_command('util', ['--buildconfig']), $code);

echo "\n";
echo "PHPUnit test environment setup complete.\n";
exit(0);
