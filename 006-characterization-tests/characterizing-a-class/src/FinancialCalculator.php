<?php declare(strict_types=1);

namespace App;

class FinancialCalculator
{
    /**
     * Calculates the monthly mortgage payment for a fixed-rate mortgage.
     *
     * The formula is: M = P [ i(1 + i)^n ] / [ (1 + i)^n – 1 ]
     * where:
     * M = Total monthly payment
     * P = Principal loan amount
     * i = Monthly interest rate (annual rate divided by 12)
     * n = Number of months (loan term in years multiplied by 12)
     *
     * @param float $principal The principal loan amount.
     * @param float $annualInterestRate The annual interest rate (e.g., 0.05 for 5%).
     * @param int $loanTermYears The loan term in years.
     * @return float The monthly mortgage payment.
     * @throws \InvalidArgumentException If inputs are invalid.
     */
    public function calculateMonthlyMortgagePayment(
        float $principal,
        float $annualInterestRate,
        int $loanTermYears
    ): float {
        if ($principal <= 0) {
            throw new \InvalidArgumentException('Principal must be greater than zero.');
        }

        if ($annualInterestRate < 0) {
            throw new \InvalidArgumentException('Annual interest rate cannot be negative.');
        }

        if ($loanTermYears <= 0) {
            throw new \InvalidArgumentException('Loan term must be greater than zero.');
        }

        $i = $annualInterestRate / 12;

        $n = $loanTermYears * 12;

        if ($i == 0) {
            return $principal / $n;
        }

        $powTerm = pow(1 + $i, $n);
        $monthlyPayment = ($principal * $i * $powTerm) / ($powTerm - 1);

        return round($monthlyPayment, 2);
    }
}
