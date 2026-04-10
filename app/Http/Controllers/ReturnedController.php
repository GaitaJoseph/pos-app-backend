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

class ReturnedController extends Controller
{

    public function index()
    {
        $data = Returned::latest()->where("user_id",Auth::id())->get();

        return response()->json([
                'status' => 200,
                'message' => "items fetched ",
                'data' => $data 
                ]);

    }
    //
 public function store(Request $request)
{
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
