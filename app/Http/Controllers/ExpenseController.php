<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Imports\ExpenseImport;
use App\Exports\ExpenseExport;
use Carbon\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;

class ExpenseController extends Controller
{
     // 🔒 Access control
    protected function checkAccess()
    {
        if (Auth::user()->role_id != 1) {
            abort(403, 'You are not allowed to perform this action');
        }
         
    }

    public function viewPdf(){
        $expenses = Expense::where('user_id', Auth::id())->orderBy('created_at', 'desc')->get();
        
        // Remove the extra $expenses argument
        $pdf = Pdf::loadView('pdf.expenses', compact('expenses'));
        
        $fileName = 'expenses_'.Carbon::now()->format('Ymd_His').'.pdf';
        return $pdf->setPaper('a4', 'landscape')->stream($fileName);
    }

    public function downloadPdf(){
        $expenses = Expense::where('user_id', Auth::id())->orderBy('created_at', 'desc')->get();
        
        // Remove the extra $expenses argument
        $pdf = Pdf::loadView('pdf.expenses', compact('expenses'));
        
        $fileName = 'expenses_'.Carbon::now()->format('Ymd_His').'.pdf';
        return $pdf->setPaper('a4', 'landscape')->download($fileName);
    }

    //exporting the file into excel format
    public function exportExpenses()
    {
        $file_name = 'expenses_' . Carbon::now()->format('Ymd_His') . '.xlsx';

        return Excel::download(
            new ExpenseExport(Auth::id()),
            $file_name
        );
    }

    //now importing csv/excel
    public function importExpenseCsv(Request $request){
        $this->checkAccess();
        // validating csv file being received
        $request->validate([
            'expense_csv' => "required|file|mimes:csv,xlsx,xls"
        ]);

        try {
            Excel::import(new ExpenseImport(Auth::id()),$request->file("expense_csv"));

            return response([
                "status" => 201,
                "message" => "file imported extracted and saved"
            ]);
        } catch (\Throwable $th) {
          return response([
                "status" => 500,
                "message"=> "Failed to import",
                "error" => $th->getMessage()
            ]);
        }
    }

    public function store(Request $request)
    {
        $this->checkAccess();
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


    public function index(Request $request){
        // Ensure $perPage is an integer and has a fallback
        $perPage = (int) $request->input('per_page', 10);

        //searching input
        $search = $request->input('search');


        // Safety check: if somehow it's 0 or negative, default to 10
        if ($perPage <= 0) {
            $perPage = 10;
        }
       
        $sortBy = $request->input('sort_by', 'created_at'); // Default sort
        $sortOrder = $request->input('sort_order', 'desc'); // Default order

         // Whitelist allowed columns for safety
        $allowedSorts = [
            "type", 
            "reason",
            "receiver",
            "required_amount", 
            "amount_paid", 
            "balance",
            "created_at"
            ];
        if (!in_array($sortBy, $allowedSorts)) {
            $sortBy = 'created_at';
        }
        $query = Expense::where('user_id', Auth::id());

         if(!empty($search)){
            $query ->where(function($p) use($search){
                $p->where('balance', 'like', "%$search%")
                ->orWhere('created_at', 'like', "%$search%")
                ->orWhere('amount_paid', 'like', "%$search%")
                ->orWhere('reason', 'like', "%$search%")
                ->orWhere('receiver', 'like', "%$search%")
                ->orWhere('type', 'like', "%$search%")
                ->orWhere('required_amount', 'like', "%$search%");
            });
         }      

              //getting the real expense
        $data =  $query->orderBy($sortBy, $sortOrder)
                                    ->paginate((int)$perPage);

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
            $this->checkAccess();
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
        $this->checkAccess();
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
