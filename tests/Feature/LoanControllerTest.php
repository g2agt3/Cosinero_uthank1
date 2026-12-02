<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LoanControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guests_can_view_loan_details_and_only_its_recorded_payments(): void
    {
        $this->withoutVite();
        $debtorId = $this->insertDebtor();
        $loanId = $this->insertLoan($debtorId);
        $otherLoanId = $this->insertLoan($debtorId);
        $paymentScheduleId = $this->insertPaymentSchedule($loanId);
        $secondPaymentScheduleId = $this->insertPaymentSchedule($loanId);
        $otherPaymentScheduleId = $this->insertPaymentSchedule($otherLoanId);
        $paymentId = $this->insertPayment(9001, '2026-11-01 10:30:00', '150.00', 'Ana Reyes');
        $otherPaymentId = $this->insertPayment(9002, '2026-11-02 10:30:00', '75.00', 'Other Payor');

        $this->insertPaymentAllocation($paymentId, $paymentScheduleId);
        $this->insertPaymentAllocation($paymentId, $secondPaymentScheduleId);
        $this->insertPaymentAllocation($otherPaymentId, $otherPaymentScheduleId);

        $response = $this->get(route('loans.show', $loanId));

        $this->assertCount(1, $response->viewData('payments'));

        $response->assertOk()
            ->assertViewIs('loans.show')
            ->assertSeeText('Ana Reyes')
            ->assertSeeText('Loan Details')
            ->assertSeeText('Date')
            ->assertSeeText('OR No')
            ->assertSeeText('Payee')
            ->assertSeeText('Amount')
            ->assertSeeText('Nov 1, 2026')
            ->assertSeeText('9001')
            ->assertSeeText('₱150.00')
            ->assertDontSeeText('9002')
            ->assertDontSeeText('Other Payor');
    }

    public function test_the_loan_view_returns_not_found_for_a_missing_loan(): void
    {
        $this->get(route('loans.show', 1))->assertNotFound();
    }

    private function insertDebtor(): int
    {
        return DB::table('debtors')->insertGetId([
            'fname' => 'Ana',
            'lname' => 'Reyes',
            'barangay' => 'Poblacion',
            'town' => 'Dauis',
            'province' => 'Bohol',
            'email' => 'ana@example.test',
            'cell_no' => '09000000001',
            'reference' => 'Leo Reyes',
            'reference_no' => '09000000002',
            'occupation' => 'Teacher',
            'credit_limit' => 30000,
        ]);
    }

    private function insertLoan(int $debtorId): int
    {
        return DB::table('loans')->insertGetId([
            'debtor_id' => $debtorId,
            'type' => 'monthly',
            'principal' => 1000,
            'terms' => 2,
            'interest_rate' => 12,
            'start_date' => '2026-10-01',
            'end_date' => '2026-12-01',
            'status' => 'approved',
            'release_date' => '2026-10-01',
        ]);
    }

    private function insertPaymentSchedule(int $loanId): int
    {
        return DB::table('payment_schedules')->insertGetId([
            'loan_id' => $loanId,
            'date' => '2026-11-01',
            'payable' => 75,
            'principal' => 50,
            'interest' => 25,
            'balance' => 0,
        ]);
    }

    private function insertPayment(int $receiptNumber, string $paidAt, string $amount, string $payor): int
    {
        return DB::table('payments')->insertGetId([
            'receipt_no' => $receiptNumber,
            'paid_at' => $paidAt,
            'method' => 'cash',
            'amount' => $amount,
            'payor' => $payor,
        ]);
    }

    private function insertPaymentAllocation(int $paymentId, int $paymentScheduleId): void
    {
        DB::table('paid_payment_schedules')->insert([
            'payment_id' => $paymentId,
            'payment_schedule_id' => $paymentScheduleId,
            'amount' => 75,
            'principal' => 50,
            'interest' => 25,
        ]);
    }
}
