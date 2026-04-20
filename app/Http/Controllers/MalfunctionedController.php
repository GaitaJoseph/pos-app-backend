<?php

namespace App\Http\Controllers;

use App\Models\Malfunctioned;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Psy\Exception\Exception;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\MalfunctionedExport;

class MalfunctionedController extends Controller
{   
     // 🔒 Access control
    protected function checkAccess()
    {
        if (Auth::user()->role_id != 1) {
            abort(403, 'You are not allowed to perform this action');
        }
         
    }
    //downloading excel file
     //exporting the file into excel format
    public function exportDamages()
    {
        $file_name = 'damages_' . Carbon::now()->format('Ymd_His') . '.xlsx';

        return Excel::download(
            new MalfunctionedExport(Auth::id()),
            $file_name
        );
    }

    // downloadind pdf
    public function downloadPdf(){
        $items=Malfunctioned::where('user_id',Auth::id())->orderBy('created_at','desc')->get();
        $pdf = Pdf::loadView('pdf.damages',compact('items'));
        $fileName = 'damages_'.Carbon::now()->format('Ymd_His').'.pdf';
        return $pdf->setPaper('a4','landscape')->download($fileName);
    }
    //viewing pdf
    public function viewPdf(){
        $items=Malfunctioned::where('user_id',Auth::id())->orderBy('created_at','desc')->get();
        $pdf = Pdf::loadView('pdf.damages',compact('items'));
        $fileName = 'damages_'.Carbon::now()->format('Ymd_His').'.pdf';
        return $pdf->setPaper('a4','landscape')->stream($fileName);
    }
    // Fetch all damaged products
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
                'name',
                'quantity', 
                'selling_price', 
                'total_cost',
                'total_number_this_product_damaged',
                'total_cost_for_all_damages',
            ];
        if (!in_array($sortBy, $allowedSorts)) {
            $sortBy = 'created_at';
        }
        $query = Malfunctioned::where('user_id', Auth::id());

         if(!empty($search)){
            $query ->where(function($p) use($search){
                $p->where( 'name', 'like', "%$search%")
                ->orWhere('created_at', 'like', "%$search%")
                ->orWhere('quantity', 'like', "%$search%")
                ->orWhere( 'selling_price', 'like', "%$search%")
                ->orWhere('total_cost', 'like', "%$search%")
                ->orWhere('total_number_this_product_damaged', 'like', "%$search%")
                ->orWhere( 'total_cost_for_all_damages', 'like', "%$search%");
            });
         } 

        $data = $query->paginate( $perPage);

        return response()->json([
            'status' => 200,
            'message' => "items fetched",
            'data' => $data 
        ]);
    }

    // Store a new damaged product record
    public function store(Request $request)
    {
        $this->checkAccess();
        $validate = $request->validate([
            'product_id' => "required|exists:products,id",
            'quantity' => "required|integer|min:1"
        ]);

        $product = Product::find($validate['product_id']);
        if (!$product) {
            return response()->json([
                'status' => 404,
                'message' => "item not found"
            ]);
        }

         if($product->quantity == 0){
             throw new Exception('Your store is empty');
         }  

        if ($validate['quantity'] > $product->quantity) {
            return response()->json([
                "status" => 400,
                "message" => "Damaged quantity exceeds stock"
            ]);
        }

        // Sum of all previous damages for this product
        $existingDamages = Malfunctioned::where('product_id', $validate['product_id'])->sum('quantity');
        $eachProductCumulativeDamages = $existingDamages + $validate['quantity'];

        // Total cost for all damages of this product
        $estimatedTotalCost = $eachProductCumulativeDamages * $product->sellingPrice;

        // Transaction ensures stock and damages table stay in sync
        DB::transaction(function() use ($validate, $product, $eachProductCumulativeDamages, $estimatedTotalCost) {
            $product->quantity -= $validate['quantity'];
            $product->save();

            Malfunctioned::create([
                "user_id" => Auth::id(),
                'product_id' => $product->id,
                'name' => $product->name,
                'quantity' => $validate['quantity'],
                'selling_price' => $product->sellingPrice,
                'total_cost' => $product->sellingPrice * $validate['quantity'],
                'total_number_this_product_damaged' => $eachProductCumulativeDamages,
                'total_cost_for_all_damages' => $estimatedTotalCost
            ]);
        });

        return response()->json([
            "status" => 200,
            "message" => "Damaged Goods Saved"
        ]);
    }

    // Update a damaged product record
    public function update(Request $request, $id)
    {
        $this->checkAccess();
        $data = $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);

        $damage = Malfunctioned::where("user_id", Auth::id())->lockForUpdate()->find($id);

        if (!$damage) {
            return response()->json([
                'status' => 404,
                'message' => 'Damaged record not found'
            ]);
        }

        $product = Product::findOrFail($damage->product_id);

        DB::transaction(function() use ($damage, $product, $data) {
            $availableStock = $product->quantity + $damage->quantity;

            if ($data['quantity'] > $availableStock) {
                throw new \Exception("Damaged quantity exceeds available stock");
            }

            // Adjust stock: rollback old damage and apply new
            $product->quantity = $availableStock - $data['quantity'];
            $product->save();

            $totalDamagedQty = Malfunctioned::where('product_id', $product->id)
                ->where('id', '!=', $damage->id)
                ->sum('quantity') + $data['quantity'];

            $damage->update([
                'quantity' => $data['quantity'],
                'selling_price' => $product->sellingPrice,
                'total_cost' => $product->sellingPrice * $data['quantity'],
                'total_number_this_product_damaged' => $totalDamagedQty,
                'total_cost_for_all_damages' => $totalDamagedQty * $product->sellingPrice,
            ]);
        });

        return response()->json([
            'status' => 200,
            'message' => 'Damaged goods updated successfully'
        ]);
    }

    // Delete a damaged product record
    public function destroy($id)
    {
      $this->checkAccess();  
      $damage = Malfunctioned::where("user_id", Auth::id())->lockForUpdate()->find($id);

        if (!$damage) {
            return response()->json([
                'status' => 404,
                'message' => 'Damaged record not found'
            ]);
        }

        $product = Product::findOrFail($damage->product_id);

        DB::transaction(function() use ($damage, $product) {
            $product->quantity += $damage->quantity;
            $product->save();

            $damage->delete();
        });

        return response()->json([
            'status' => 200,
            'message' => 'Damaged goods deleted successfully'
        ]);
    }
}
