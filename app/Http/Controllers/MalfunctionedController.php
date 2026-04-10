<?php

namespace App\Http\Controllers;

use App\Models\Malfunctioned;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Psy\Exception\Exception;

class MalfunctionedController extends Controller
{
    // Fetch all damaged products
    public function index()
    {
        $data = Malfunctioned::latest()->where('user_id', Auth::id())->get();

        return response()->json([
            'status' => 200,
            'message' => "items fetched",
            'data' => $data 
        ]);
    }

    // Store a new damaged product record
    public function store(Request $request)
    {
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
