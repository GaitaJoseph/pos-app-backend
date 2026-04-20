<?php

namespace App\Imports;

use App\Models\Expense;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class ExpenseImport implements ToModel, WithHeadingRow
{

// getting user id fromcurrent session
    protected $userId;

    public function __construct($userId) {
        $this->userId = $userId;
    }

    //constructor for injecting what is contained in file csv

    public function model(array $row)
    {
        if(!isset($row['type'])){
            return null;
        }
        
        return new Expense([
            'user_id' => $this->userId, 
            'type' => $row['type'],
            'reason' => $row['reason'],
            'receiver' => $row['receiver'],
            'required_amount' => $row['required_amount'],
            'amount_paid' => $row['amount_paid'],
            'balance' => $row['balance'],
        ]);
    }
}