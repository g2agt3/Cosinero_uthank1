<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class LoanController extends Controller
{
    public function index(): View
    {
        $loans = Loan::query()
            ->orderBy('id')
            ->with('debtor:id,fname,lname')
            ->withSum('paymentSchedules as totalbalance', 'balance')
            ->paginate(25);

        return view('loans.index', ['loans' => $loans]);
    }

    public function show(Loan $loan): View
    {
        $loan->load('debtor:id,fname,lname');

        $payments = Payment::query()
            ->whereHas('paidPaymentSchedules.paymentSchedule', function (Builder $query) use ($loan): void {
                $query->where('loan_id', $loan->id);
            })
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->get(['id', 'receipt_no', 'payor', 'amount', 'paid_at']);

        return view('loans.show', [
            'loan' => $loan,
            'payments' => $payments,
        ]);
    }
}
