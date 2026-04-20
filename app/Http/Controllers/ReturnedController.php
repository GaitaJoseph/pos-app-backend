<?php

namespace App\Http\Controllers;

use Exception;
use App\Models\Sell;
use App\Models\Product;
use App\Models\Returned;
use App\Models\SaleItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Exports\ReturnedExport;


class ReturnedController extends Controller
{
      // 🔒 Access control
    protected function checkAccess()
    {
        if (Auth::user()->role_id != 1) {
            abort(403, 'You are not allowed to perform this action');
        }
        
    }
    //exporting excel
    public function downloadExcel(){
       $fileName = "sell_".Carbon::now()->format('Ymd,His').'.xlsx';
        return Excel::download(new ReturnedExport(Auth::id()),$fileName);
    }

// download pdf 
    public function downloadReturnedPdf(){
        $returns = Returned::where("user_id",Auth::id())->orderBy('created_at','desc')->get();
        $pdf = Pdf::loadView('pdf.returns',compact('returns'));
        $fileName = 'returned_'.Carbon::now()->format('Ymd_His').'.pdf';
        return $pdf->setPaper('a4','landscape')->download($fileName);
    }

    // view pdf 
    public function viewReturnedPdf(){
        $returns = Returned::where("user_id",Auth::id())->orderBy('created_at','desc')->get();
        $pdf = Pdf::loadView('pdf.returns',compact('returns'));
        $fileName = 'returned_'.Carbon::now()->format('Ymd_His').'.pdf';
        return $pdf->setPaper('a4','landscape')->stream($fileName);
    }

    // this function fetches all the returns in pages 
    public function index(Request $request)
    {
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
                'buyer_phone' , 
                'quantity',    
                'selling_price',
                'total_cost',  
                'total_number_this_product_returned', 
                'total_cost_for_all_returned',
            ];
        if (!in_array($sortBy, $allowedSorts)) {
            $sortBy = 'created_at';
        }
        $query = Returned::where('user_id', Auth::id());

         if(!empty($search)){
            $query ->where(function($p) use($search){
                $p->where( 'buyer_phone', 'like', "%$search%")
                ->orWhere('created_at', 'like', "%$search%")
                ->orWhere('quantity', 'like', "%$search%")
                ->orWhere( 'selling_price', 'like', "%$search%")
                ->orWhere('total_cost', 'like', "%$search%")
                ->orWhere('total_number_this_product_returned', 'like', "%$search%")
                ->orWhere('total_cost_for_all_returned', 'like', "%$search%");
            });
         } 
        $data = $query->where( $sortBy,$sortOrder)->paginate( $perPage);

        return response()->json([
                'status' => 200,
                'message' => "items fetched ",
                'data' => $data 
                ]);

    }
    //
 public function store(Request $request)
 {
    $this->checkAccess();
    $data = $request->validate([
        'product_id'  => 'required|exists:products,id',
        'quantity'    => 'required|integer|min:1',
        'buyer_phone' => 'required|string',
    ]);

    DB::transaction(function () use ($data) {

        $product = Product::lockForUpdate()
            ->where("user_id", Auth::id())
            ->findOrFail($data['product_id']);

        // total sold to this buyer (FIXED)
        $totalSold = SaleItem::join('sells', 'sale_items.sell_id', '=', 'sells.id')
            ->where('sale_items.user_id', Auth::id())   // 👈 FIX
            ->where('sale_items.product_id', $product->id)
            ->where('sells.buyer_phone', $data['buyer_phone'])
            ->sum('sale_items.quantity');

        $alreadyReturned = Returned::where('product_id', $product->id)
            ->where('user_id', Auth::id())
            ->where('buyer_phone', $data['buyer_phone'])
            ->sum('quantity');

        if ($data['quantity'] > ($totalSold - $alreadyReturned)) {
            throw new Exception('Return quantity exceeds sold quantity');
        }

        // increase stock
        $product->increment('quantity', $data['quantity']);

        // recompute totals
        $totalReturnedQty =
            Returned::where('product_id', $product->id)
                ->where('user_id', Auth::id())
                ->sum('quantity')
            + $data['quantity'];

        Returned::create([
            'user_id' => Auth::id(),
            'product_id' => $product->id,
            'buyer_phone' => $data['buyer_phone'],
            'quantity' => $data['quantity'],
            'selling_price' => $product->sellingPrice,
            'total_cost' => $product->sellingPrice * $data['quantity'],
            'total_number_this_product_returned' => $totalReturnedQty,
            'total_cost_for_all_returned' => $totalReturnedQty * $product->sellingPrice,
        ]);
    });

    return response()->json([
        'status' => 200,
        'message' => 'Product returned and stock updated'
    ]);
}




  public function update(Request $request, $id)
    {
        $this->checkAccess();
        $data = $request->validate([
            'quantity' => 'sometimes|integer|min:1',
            'buyer_phone' => 'sometimes|string',
        ]);

        DB::transaction(function () use ($id, $data) {

            $returned = Returned:: where("user_id",Auth::id())->lockForUpdate()->findOrFail($id);
            $product  = Product::where("user_id",Auth::id())->lockForUpdate()->findOrFail($returned->product_id);

            // 🔹 calculate difference
            $difference = $data['quantity'] - $returned->quantity;

            // 🔹 adjust product stock
            if ($difference !== 0) {
                $product->quantity += $difference;
                $product->save();

            }

            // 🔹 recompute totals
            $totalReturnedQty = Returned::where('product_id', $product->id)
                                        ->where("user_id",Auth::id())
                                        ->where('id', '!=', $returned->id)
                                        ->sum('quantity') + $data['quantity'];

            $returned->update([
                'buyer_phone' => $data['buyer_phone'],
                'quantity' => $data['quantity'],
                'selling_price' => $product->sellingPrice,
                'total_cost' => $product->sellingPrice * $data['quantity'],
                'total_number_this_product_returned' => $totalReturnedQty,
                'total_cost_for_all_returned' => $totalReturnedQty * $product->sellingPrice,
            ]);
        });

        return response()->json([
            'status' => 200,
            'message' => 'Returned goods updated successfully'
        ]);
    }



    public function destroy($id)
    {
        $this->checkAccess();
        $returned = Returned::where("user_id",Auth::id())->findOrFail($id);
        $product  = Product::where("user_id",Auth::id())->findOrFail($returned->product_id);

        DB::transaction(function () use ($returned, $product) {

            // rollback returned quantity from product stock
            $product->quantity -= $returned->quantity;
            $product->save();

            // delete return record
            $returned->delete();
        });

        return response()->json([
            'status' => 200,
            'message' => 'Returned goods deleted successfully'
        ]);
    }

}
