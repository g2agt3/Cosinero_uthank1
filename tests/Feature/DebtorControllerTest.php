<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DebtorControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guests_can_browse_debtors_and_find_the_view_link(): void
    {
        $this->withoutVite();
        $debtorId = $this->insertDebtor();

        $response = $this->get(route('debtors.index'));

        $response->assertOk()
            ->assertSeeText('Reyes, Ana')
            ->assertSee(route('debtor.show', $debtorId));
    }

    public function test_guests_see_an_empty_state_when_there_are_no_debtors(): void
    {
        $this->withoutVite();

        $this->get(route('debtors.index'))
            ->assertOk()
            ->assertSeeText('No debtors to display.');
    }

    public function test_guests_can_view_debtor_details_and_only_their_loans(): void
    {
        $this->withoutVite();
        $debtorId = $this->insertDebtor();
        $otherDebtorId = $this->insertDebtor('other@example.test', 'Other', 'Debtor');
        $loanId = $this->insertLoan($debtorId, 'monthly');
        $this->insertLoan($otherDebtorId, 'weekly');

        $response = $this->get(route('debtor.show', $debtorId));

        $response->assertOk()
            ->assertViewIs('debtors.show');

        $this->assertCount(1, $response->viewData('loans'));

        $response->assertSeeText('Ana Reyes')
            ->assertSeeText('Ana Reyes')
            ->assertSeeText('ana@example.test')
            ->assertSeeText('Poblacion, Dauis, Bohol')
            ->assertSeeText('₱30,000.00')
            ->assertSeeText('Loans')
            ->assertSeeText('Monthly')
            ->assertSee(route('loans.show', $loanId))
            ->assertDontSeeText('Weekly');
    }

    public function test_guests_see_an_empty_loan_state_on_a_debtor_with_no_loans(): void
    {
        $this->withoutVite();
        $debtorId = $this->insertDebtor();

        $this->get(route('debtors.show', $debtorId))
            ->assertOk()
            ->assertSeeText('No loans recorded for this debtor.');
    }

    public function test_the_view_page_returns_not_found_for_a_missing_debtor(): void
    {
        $this->get(route('debtors.show', 1))->assertNotFound();
    }

    private function insertDebtor(
        string $email = 'ana@example.test',
        string $firstName = 'Ana',
        string $lastName = 'Reyes',
    ): int {
        return DB::table('debtors')->insertGetId([
            'fname' => $firstName,
            'lname' => $lastName,
            'barangay' => 'Poblacion',
            'town' => 'Dauis',
            'province' => 'Bohol',
            'email' => $email,
            'cell_no' => '09000000001',
            'reference' => 'Leo Reyes',
            'reference_no' => '09000000002',
            'occupation' => 'Teacher',
            'credit_limit' => 30000,
        ]);
    }

    private function insertLoan(int $debtorId, string $type): int
    {
        return DB::table('loans')->insertGetId([
            'debtor_id' => $debtorId,
            'type' => $type,
            'principal' => 1000,
            'terms' => 12,
            'interest_rate' => 12,
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'status' => 'approved',
            'release_date' => '2026-01-01',
        ]);
    }
}
