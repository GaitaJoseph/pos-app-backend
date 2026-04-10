<?php

namespace App\Http\Controllers;

use App\Models\Sell;
use App\Models\Product;
use App\Models\SaleItem;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Exists;

class SellController extends Controller
{

    public function index()
    {
        try {
            $item = Sell::with("saleItems")
                ->where("user_id", Auth::id())
                ->latest()
                ->paginate(10);

            return response()->json([
                "status" => 200,
                "message" => "products fetched succesfully",
                "data" => $item,
            ]);
        } catch (Exception $e) {
            return response()->json([
                "status" => 422,
                "message" => "products fetch failed " . $e->getMessage(),
            ]);
        }
    }

    public function showSaleItems($id)
    {
        try {
            $items = SaleItem::where("user_id", Auth::id())
                ->where('sell_id', $id)
                ->get();

            return response()->json([
                'status' => 200,
                'message' => 'data fetched',
                'data' => $items,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status' => 422,
                'message' => $e->getMessage(),
            ]);
        }
    }

    // customers with their balances
    public function customerBalance()
{
    try {
        $customers = Sell::with('saleItems')
            ->select(
                'id',
                'buyer_name',
                'buyer_phone',
                'paid_amount',
                'balance',
                'created_at'
            )
            ->where('user_id', Auth::id())
            ->whereRaw('balance > 0')
            ->orderBy('created_at', 'asc')
            ->paginate(10);

        return response()->json([
            'status' => 200,
            'message' => 'Customers with balances fetched',
            'data' => $customers
        ]);
    } catch (Exception $e) {
        return response()->json([
            'status' => 422,
            'error' => true,
            'message' => $e->getMessage(),
        ], 422);
    }
}


    // function to store sales
    public function store(Request $request)
    {
        $data = $request->validate([
            "items" => "required|array|min:1",
            "items.*.product_id" => "required|exists:products,id",
            "items.*.quantity" => "required|integer|min:1",
           

            "discount" => "required|numeric|min:0",
            "cartTotal" => "required|numeric|min:0",
            "paidAmount" => "required|numeric|min:0",

            "paymentmethod" => "required|string",
            "buyerName" => "nullable|string",
            "buyerPhone" => "nullable|string",
            "buyerContact" => "nullable|string",
        ]);

        try {
            DB::transaction(function () use ($data) {

                $cartTotal = 0;
                $products = [];

                // STEP 1: Validate items + lock products
                foreach ($data['items'] as $item) {
                    $product = Product::where("user_id", Auth::id())
                        ->where("id", $item['product_id'])
                        ->lockForUpdate()
                        ->firstOrFail();

                    if ($item['quantity'] > $product->quantity) {
                        throw new Exception("Insufficient stock for {$product->name}");
                    }

                    $subTotal = (float)$product->sellingPrice * (float)$item['quantity'];
                    $cartTotal += $subTotal;

                    if ($data['discount'] > $cartTotal) {
                        throw new Exception("Discount cannot exceed cart total");
                    }

                    $products[$product->id] = $product;
                }

                // STEP 2: Validate cart totals
                if (abs($cartTotal - $data['cartTotal']) > 0.01) {
                    throw new Exception("Cart total mismatch");
                }

                $payable = $cartTotal - $data['discount'];

                if ($data['paidAmount'] > $payable) {
                    throw new Exception("Paid amount cannot exceed payable amount");
                }

                $balance = $payable - $data['paidAmount'];

                // STEP 3: Create Sale
                $sale = Sell::create([
                    "user_id" => Auth::id(),
                    "cart_total" => $cartTotal,
                    "discount" => $data['discount'],
                    "paid_amount" => $data['paidAmount'],
                    "balance" => $balance,
                    "paymentMethod" => $data['paymentmethod'],
                    "buyer_name" => $data['buyerName'] ?? "Not Available",
                    "buyer_phone" => $data['buyerPhone'] ?? "Not Available",
                    "buyer_contact" => $data['buyerContact'] ?? "Buyer",
                    "seller_name" => Auth::user()->email,
                ]);

                // STEP 4: Create Sale Items + reduce stock
                foreach ($data['items'] as $item) {
                    $product = $products[$item['product_id']];
                    $subTotal = $product->sellingPrice * $item['quantity'];

                    $product->decrement('quantity', $item['quantity']);

                    SaleItem::create([
                        "user_id" => Auth::id(),
                        "sell_id" => $sale->id,
                        "product_id" => $product->id,
                        "item_name" => $product->name,
                        "unit_price" => $product->sellingPrice,
                        "quantity" => $item['quantity'],
                        "sub_totals" => $subTotal,
                    ]);
                }
            });

            return response()->json([
                "status" => 200,
                "error" => false,
                "message" => "Sale saved successfully",
            ]);

        } catch (Exception $e) {
            return response()->json([
                "status" => 422,
                "error" => true,
                "message" => $e->getMessage(),
            ], 422);
        }
    }

    //function to reduce balance 
    public function reduceBalance(Request $request,$id){
        try {
            $validate = $request->validate([
                "balancePaid" => 'required|numeric|min:1'

            ]);

            $sell = Sell::where('user_id', Auth::id())
            ->where('id', $id)
            ->firstOrFail();


            $required_balance =  $sell->balance;

            if($validate["balancePaid"] > $required_balance){
                throw new Exception("balance paid more than required balance");
            }

            $sell->increment("paid_amount",$validate["balancePaid"]);
           
            $newBalance = $sell->cart_total - $sell->discount - $sell->paid_amount;

            $sell->update([
                "balance" => $newBalance
            ]);

             return response()->json([
                "status" => 200,
                "error" => false,
                "message" => "Amount paid updated",
            ], 200);

        } catch (\Throwable $th) {
              return response()->json([
                "status" => 422,
                "error" => true,
                "message" => $th->getMessage(),
            ], 422);
        }
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate([
            "items" => "required|array|min:1",
            "items.*.product_id" => "required|exists:products,id",
            "items.*.quantity" => "required|integer|min:1",

            "discount" => "required|numeric|min:0",
            "cartTotal" => "required|numeric|min:0",
            "paidAmount" => "required|numeric|min:0",

            "paymentmethod" => "required|string",
            "buyerName" => "nullable|string",
            "buyerPhone" => "nullable|string",
            "buyerContact" => "nullable|string",
        ]);

        try {
            DB::transaction(function () use ($data, $id) {

                /** ------------------------------------
                 * 1️⃣ Fetch sale + lock
                 * -----------------------------------*/
                $sale = Sell::with('saleItems')
                    ->where("user_id", Auth::id())
                    ->lockForUpdate()
                    ->findOrFail($id);

                /** ------------------------------------
                 * 2️⃣ Restore previous stock
                 * -----------------------------------*/
                foreach ($sale->saleItems as $oldItem) {
                    $product = Product::lockForUpdate()
                        ->where("user_id", Auth::id())
                        ->find($oldItem->product_id);

                    if ($product) {
                        $product->increment('quantity', $oldItem->quantity);
                    }
                }

                /** ------------------------------------
                 * 3️⃣ Delete old sale items
                 * -----------------------------------*/
                $sale->saleItems()->delete();

                /** ------------------------------------
                 * 4️⃣ Re-add items + deduct stock
                 * -----------------------------------*/
                $cartTotal = 0;

                foreach ($data['items'] as $item) {
                    $product = Product::lockForUpdate()
                        ->where("user_id", Auth::id())
                        ->findOrFail($item['product_id']);

                    if ($item['quantity'] > $product->quantity) {
                        throw new Exception("Insufficient stock for {$product->name}");
                    }

                    $subTotal = (float)$product->sellingPrice * (int)$item['quantity'];

                    $product->decrement('quantity', $item['quantity']);

                    $sale->saleItems()->create([
                        "user_id"    => Auth::id(),               // ✅ FIXED
                        "sell_id"    => $sale->id,
                        "product_id" => $product->id,
                        "item_name"  => $product->name,
                        "unit_price" => $product->sellingPrice,
                        "quantity"   => $item['quantity'],
                        "sub_totals" => $subTotal,                // ✅ FIXED
                    ]);

                    $cartTotal += $subTotal;
                }

                /** ------------------------------------
                 * 5️⃣ Validate totals
                 * -----------------------------------*/
                if (abs($cartTotal - $data['cartTotal']) > 0.01) {
                    throw new Exception("Cart total mismatch");
                }

                if ($data['discount'] > $cartTotal) {
                    throw new Exception("Discount cannot exceed cart total");
                }

                $payable = $cartTotal - $data['discount'];

                if ($data['paidAmount'] > $payable) {
                    throw new Exception("Paid amount cannot exceed payable amount");
                }

                $balance = $payable - $data['paidAmount'];

                /** ------------------------------------
                 * 6️⃣ Update sale record
                 * -----------------------------------*/
                $sale->update([
                    "cart_total"    => $cartTotal,
                    "discount"      => $data['discount'],
                    "paid_amount"   => $data['paidAmount'],
                    "balance"       => $balance,
                    "paymentMethod" => $data['paymentmethod'],
                    "buyer_name"    => $data['buyerName'] ?? "Not Available",
                    "buyer_phone"   => $data['buyerPhone'] ?? "Not Available",
                    "buyer_contact" => $data['buyerContact'] ?? "Buyer",
                    "seller_name"   => Auth::user()->email,
                ]);
            });

            return response()->json([
                "status"  => 200,
                "error"   => false,
                "message" => "Sale updated successfully",
            ]);

        } catch (Exception $e) {
            return response()->json([
                "status"  => 422,
                "error"   => true,
                "message" => $e->getMessage(),
            ], 422);
        }
    }

    public function destroy($id)
    {
        try {
            DB::transaction(function () use ($id) {

                $sale = Sell::with('saleItems')
                    ->where("user_id", Auth::id())
                    ->findOrFail($id);

                foreach ($sale->saleItems as $item) {
                    $product = Product::lockForUpdate()
                        ->where("user_id", Auth::id())
                        ->find($item->product_id);

                    if ($product) {
                        $product->increment('quantity', $item->quantity);
                    }
                }

                $sale->saleItems()->delete();
                $sale->delete();
            });

            return response()->json([
                "status" => 200,
                "error" => false,
                "message" => "Sale deleted successfully",
            ]);

        } catch (Exception $e) {
            return response()->json([
                "status" => 422,
                "error" => true,
                "message" => $e->getMessage(),
            ], 422);
        }
    }
}
