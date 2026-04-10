<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ExpenseController extends Controller
{
    public function store(Request $request)
{
    $validate = $request->validate([
        "type" => "required|string",
        "reason" => "required|string",
        "receiver" => "required|string",
        "required_amount"  => "required|numeric|min:0",
        "amount_paid" => "required|numeric|min:0",
    ]);

    if ($validate["amount_paid"] > $validate["required_amount"]) {
        return response()->json([
            "status" => 419,
            "error" => true,
            "message" => 'Amount Paid should not be higher than required amount'
        ]);
    }

    $balance = $validate["required_amount"] - $validate["amount_paid"];

    Expense::create([
        "user_id" => Auth::id(),
        "type" => $validate['type'],
        "reason" => $validate["reason"],
        "receiver" => $validate["receiver"],
        "required_amount"  => $validate["required_amount"],
        "amount_paid" => $validate["amount_paid"],
        "balance" => $balance
    ]);

    return response()->json([
        "status" => 200,
        "message" => "Expense saved",
    ]);
}


    public function index(){
        $data = Expense::where('user_id', Auth::id())
               ->latest()
               ->get();


        return response()->json([
            "status" => 200,
            "message" => "expenses fetched",
            'data' => $data
        ]);
    }

    public function showWithBalance(){
        $data = Expense::where('user_id', Auth::id())
                         ->where('balance','>',0)
                         ->latest()
                         ->get();


        return response()->json([
            "status" => 200,
            "message" => "expense with balance fetched",
            'data' => $data
        ]);
    }    

    public function show($id){
        $data = Expense::where('user_id', Auth::id())
                        ->where('id',$id)
                        ->firstOrFail();


        return response()->json([
            "status" => 200,
            "message" => "expense fetched",
            'data' => $data
        ]);
    }

    public function update(Request $request,$id)
    {
          $validate = $request->validate([
            "type" => "sometimes|string",
            "reason" => "sometimes|string",
            "receiver" => "sometimes|string",
            "required_amount"  => "sometimes|numeric|min:0",
            "amount_paid" => "sometimes|numeric|min:0",
        ]);

        $expense = Expense::findOrFail($id);

        if ($expense->user_id !== Auth::id()) {
        abort(403, 'Unauthorized');
        }

           $required = $validate["required_amount"] ?? $expense->required_amount;
            $paid = $validate["amount_paid"] ?? $expense->amount_paid;

            if ($paid > $required) {
                return response()->json([
                    "error" => true,
                    "message" => 'Amount Paid should not be higher than required amount'
                ]);
            }



            if (isset($validate["type"])) {
                $expense->type = $validate["type"];
            }
            if (isset($validate["reason"])) {
                $expense->reason = $validate["reason"];
            }
            if (isset($validate["receiver"])) {
                $expense->receiver = $validate["receiver"];
            }
            if (isset($validate["required_amount"])) {
                $expense->required_amount = $validate["required_amount"];
            }
            if (isset($validate["amount_paid"])) {
                $expense->amount_paid = $validate["amount_paid"];
            }

            $expense->balance = $expense->required_amount - $expense->amount_paid;
            $expense->save();


             return response()->json([
            "status" => 200,
            "message" => "expenses edited",
        ]);
    }

    public function destroy($id)
    {
        $expense = Expense::findOrFail($id);

        if ($expense->user_id !== Auth::id()) {
        abort(403, 'Unauthorized');
}


        $expense->delete();

          return response()->json([
            "status" => 200,
            "message" => "expenses deleted",
        ]);
    }
}
