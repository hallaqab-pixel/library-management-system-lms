<?php
/**
 * Scratch-Built Unit Test Runner (No Testing Framework)
 * Run from terminal: php tests/run_unit_tests.php
 */
require_once __DIR__ . '/../packages/CatalogManagement/CatalogControl.php';
require_once __DIR__ . '/../packages/CirculationManagement/Fine.php';

$passed = 0;
$failed = 0;

function assertEqual(string $testName, $expected, $actual): void
{
    global $passed, $failed;
    if ($expected === $actual) {
        echo "[PASS] $testName\n";
        $passed++;
    } else {
        echo "[FAIL] $testName (Expected: " . var_export($expected, true) . ", Got: " . var_export($actual, true) . ")\n";
        $failed++;
    }
}

echo "=== LMS Unit Test Suite ===\n";

// Test 1: Fine calculation on-time (0 overdue days)
$fine = new Fine(null, true);
assertEqual('Fine::calculateFine(0) returns 0.00', 0.00, $fine->calculateFine(0));

// Test 2: Fine calculation late (5 overdue days * $1.00)
assertEqual('Fine::calculateFine(5) returns 5.00', 5.00, $fine->calculateFine(5));

// Test 3: Fine calculation negative input safeguard
assertEqual('Fine::calculateFine(-3) returns 0.00', 0.00, $fine->calculateFine(-3));

// Test 4: CatalogControl::validateBookData accepts valid book input
$catalog = new CatalogControl(null, true);
$validBook = [
    'isbn'             => '978-0133943030',
    'title'            => 'Software Engineering',
    'author'           => 'Ian Sommerville',
    'category'         => 'Software Engineering',
    'total_copies'     => 4,
    'available_copies' => 4,
];
assertEqual('CatalogControl::validateBookData accepts valid input', true, $catalog->validateBookData($validBook));

// Test 5: CatalogControl::validateBookData rejects negative copies
$invalidBook = $validBook;
$invalidBook['total_copies'] = 0;
assertEqual('CatalogControl::validateBookData rejects zero total copies', false, $catalog->validateBookData($invalidBook));

// Test 6: CatalogControl::validateBookData rejects available > total
$overflowBook = $validBook;
$overflowBook['available_copies'] = 10;
assertEqual('CatalogControl::validateBookData rejects available > total', false, $catalog->validateBookData($overflowBook));

// Test 7: Password hash verification
$hash = password_hash('student123', PASSWORD_BCRYPT);
assertEqual('password_verify succeeds for matching password', true, password_verify('student123', $hash));
assertEqual('password_verify fails for wrong password', false, password_verify('wrongpass', $hash));

echo "\nSummary: $passed Passed, $failed Failed.\n";
exit($failed > 0 ? 1 : 0);
