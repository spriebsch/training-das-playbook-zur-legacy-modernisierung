<?php declare(strict_types=1);

require_once __DIR__ . '/src/FinancialCalculator.php';

use App\FinancialCalculator;

$calculator = new FinancialCalculator();

$principal = 250000;
$interestRate = 0.045; // 4.5%
$years = 30;

try {
    $monthlyPayment = $calculator->calculateMonthlyMortgagePayment($principal, $interestRate, $years);

    echo "--- Mortgage Payment Calculation ---\n";
    echo "Principal:       " . number_format($principal, 2) . " EUR\n";
    echo "Interest Rate:   " . ($interestRate * 100) . "%\n";
    echo "Loan Term:       $years years\n";
    echo "------------------------------------\n";
    echo "Monthly Payment: " . number_format($monthlyPayment, 2) . " EUR\n";
    echo "------------------------------------\n";
} catch (\InvalidArgumentException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
