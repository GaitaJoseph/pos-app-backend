<?php

namespace App\Exports;

use App\Models\Expense;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ExpenseExport implements FromCollection,WithHeadings
{
    // ✅ store logged-in user id
    protected $user_id;

    public function __construct($user_id)
    {
        $this->user_id = $user_id;
    }

    /**
     * Return filtered data
     */
    public function collection()
    {
        return Expense::where('user_id', $this->user_id)
            ->orderBy('created_at', 'desc')
            ->get(['type',
                'reason',
                'receiver',
                'required_amount',
                'amount_paid',
                'balance',
                'created_at',
                'updated_at'
                ]);
    }

    public function headings(): array
    {
        return [
            'Type',
            'Reason',
            'Receiver',
            'Required Amount',
            'Amount Paid',
            'Balance',
            'Date Created',
            'Date Updated'
        ];
    }
}