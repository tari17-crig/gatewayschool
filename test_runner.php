<?php

/**
 * Ernest Gateway Education Services - Main CLI Test Runner Entrypoint
 * Executes the entire 4-tier test suite and exits with code 0 on pass, 1 on fail.
 */

require_once __DIR__ . '/tests/run_tests.php';

$runner = new TestRunner();
$exitCode = $runner->run();
exit($exitCode);
