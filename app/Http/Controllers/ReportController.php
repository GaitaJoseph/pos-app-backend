<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Malfunctioned;
use Carbon\Carbon;
use App\Models\Sell;
use App\Models\Product;
use App\Models\Returned;
use App\Models\SaleItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReportController extends Controller
{
    public function getDailyReport(Request $request)
    {
        $userDate = $request->validate([
            "date" => "nullable|date"
        ]);

        $date = $userDate['date'] ?? Carbon::today();

        $start = Carbon::parse($date)->startOfDay();
        $end   = Carbon::parse($date)->endOfDay();

        $todaySales = Sell::where("user_id", Auth::id())
            ->whereBetween("created_at", [$start, $end])
            ->get();

        return response()->json([
            "status" => 200,
            "message" => "report fetched successfully",
            "day_start" => $start,
            "day_end" => $end,
            "salesCount" => $todaySales->count(),
            "data" => [
                "cart_total"  => $todaySales->sum('cart_total'),
                "paid_amount" => $todaySales->sum('paid_amount'),
                "discount"    => $todaySales->sum('discount'),
            ]
        ]);
    }

    public function getMonthlyReport(Request $request)
    {
        $userDate = $request->validate([
            "date" => "required|date"
        ]);

        $date = $userDate['date'] ?? Carbon::now();

        $now   = Carbon::parse($date);
        $start = $now->copy()->startOfMonth();
        $end   = $now->copy()->endOfMonth();

        $monthlyReport = Sell::where("user_id", Auth::id())
            ->whereBetween("created_at", [$start, $end])
            ->get();

        return response()->json([
            "status" => 200,
            "message" => "monthly report fetched successfully",
            "month_start" => $start,
            "month_end" => $end,
            "monthly_sales_count" => $monthlyReport->count(),
            "data" => [
                "cart_total"  => $monthlyReport->sum('cart_total'),
                "paid_amount" => $monthlyReport->sum('paid_amount'),
                "discount"    => $monthlyReport->sum('discount'),
            ]
        ]);
    }

    public function getDailyTotalSales(Request $request)
    {
        $userDate = $request->validate([
            "date" => "nullable|date"
        ]);

        $date = $userDate['date'] ?? Carbon::today();

        $sales = SaleItem::where("user_id", Auth::id())
            ->whereDate("created_at", $date)
            ->sum('quantity');

        return response()->json([
            "status" => 200,
            "message" => "fetched succesful",
            "data" => $sales,
        ]);
    }

    public function getHighestSoldProductsToday(Request $request)
    {
        $userDate = $request->validate([
            "date" => "nullable|date"
        ]);

        $date = $userDate['date'] ?? Carbon::today();

        $sales = SaleItem::where("user_id", Auth::id())
            ->whereDate("created_at", $date)
            ->selectRaw("product_id, item_name, SUM(quantity) as totals")
            ->groupBy("product_id", "item_name")
            ->orderByDesc("totals")
            ->limit(3)
            ->get();

        return response()->json([
            "status" => 200,
            "message" => "fetched succesful",
            "data" => $sales,
        ]);
    }

    public function getLowestSoldProductToday(Request $request)
    {
        $userDate = $request->validate([
            "date" => "nullable|date"
        ]);

        $date = $userDate['date'] ?? Carbon::today();

        $sales = SaleItem::where("user_id", Auth::id())
            ->whereDate("created_at", $date)
            ->selectRaw("product_id, item_name, SUM(quantity) as totals")
            ->groupBy("product_id", "item_name")
            ->orderByAsc("totals")
            ->limit(3)
            ->get();

        return response()->json([
            "status" => 200,
            "message" => "fetched succesful",
            "data" => $sales,
        ]);
    }

    public function totalDiscountToday(Request $request)
    {
        $userDate = $request->validate([
            "date" => "nullable|date"
        ]);

        $date = $userDate['date'] ?? Carbon::today();

        $discount = Sell::where("user_id", Auth::id())
            ->whereDate("created_at", $date)
            ->sum('discount');

        return response()->json([
            "status" => 200,
            "message" => "fetched succesful",
            "data" => $discount,
        ]);
    }

    public function paymentMethodAmounts(Request $request)
    {
        $userDate = $request->validate([
            "date" => "nullable|date"
        ]);

        $date = $userDate['date'] ?? Carbon::today();

        $cash_paid = Sell::where("user_id", Auth::id())
            ->whereDate("created_at", $date)
            ->where("paymentMethod","Cash-Payment")
            ->sum('paid_amount');

        $mpesa_paid = Sell::where("user_id", Auth::id())
            ->whereDate("created_at", $date)
            ->where("paymentMethod","M-pesa")
            ->sum('paid_amount');    

        return response()->json([
            "status" => 200,
            "message" => "fetched succesful",
            "data" => [
                        "mpesa" => $mpesa_paid,
                        "cash" =>  $cash_paid, 
                      ],
        ]);
    }

    public function todaysProfit(Request $request)
    {
        $userDate = $request->validate([
            "date" => "nullable|date"
        ]);

        $date = $userDate['date'] ?? Carbon::today();

        $data = SaleItem::where("sale_items.user_id", Auth::id())
            ->whereDate("sale_items.created_at", $date)
            ->join("products", "sale_items.product_id", "=", "products.id")
            ->selectRaw("
                COALESCE(SUM(sale_items.quantity * products.sellingPrice), 0) AS todays_sales,
                COALESCE(SUM(sale_items.quantity * products.purchasingPrice), 0) AS purchasing_cost
            ")
            ->first();

        $profit = $data->todays_sales - $data->purchasing_cost;

        return response()->json([
            "status" => 200,
            "message" => "profit successfuly fetched",
            "data" => $profit,
        ]);
    }

    public function getMonthlyProfit(Request $request)
    {
        $userDate = $request->validate([
            "date" => "required|date"
        ]);

        $date = $userDate['date'] ?? Carbon::now();

        $now   = Carbon::parse($date);
        $start = $now->copy()->startOfMonth();
        $end   = $now->copy()->endOfMonth();

        $data = SaleItem::where("sale_items.user_id", Auth::id())
            ->whereBetween("sale_items.created_at", [$start, $end])
            ->join("products", "sale_items.product_id", "=", "products.id")
            ->selectRaw("
                COALESCE(SUM(sale_items.quantity * products.sellingPrice), 0) AS monthly_sales,
                COALESCE(SUM(sale_items.quantity * products.purchasingPrice), 0) AS monthly_products_cost
            ")
            ->first();

        $profit = $data->monthly_sales - $data->monthly_products_cost;

        return response()->json([
            "status" => 200,
            "message" => "profit successfuly fetched",
            "data" => $profit,
        ]);
    }

 

   

    public function productsNotSoldToday(Request $request)
    {
        $userDate = $request->validate([
            "date" => "nullable|date"
        ]);

        $date = $userDate['date'] ?? Carbon::today();

        $salesProductIds = SaleItem::where("user_id", Auth::id())
            ->whereDate("created_at", $date)
            ->distinct()
            ->pluck("product_id");

        $product = Product::where("user_id", Auth::id())
            ->whereNotIn("id", $salesProductIds)
            ->get(["name", "quantity"]);

        return response()->json([
            "status" => 200,
            "message" => "fetched succesful",
            "data" => $product,
        ]);
    }

    public function currentStockCost(){
        $product = Product::where("user_id", Auth::id())
                            ->selectRaw("SUM(purchasingPrice * quantity) as totalProductsCost")
                            ->value('totalProductsCost');

        return response()->json([
            'status' => 200,
            'message' => "expense fetched",
            'data' => round($product ?? 0, 2)
        ]);                    
    }

    public function originalStockCost()
{
    $totalPurchaseCost = Product::where("user_id", Auth::id())
        ->selectRaw("COALESCE(SUM(amountPaidToSupplier), 0) as total")
        ->value("total");

    return response()->json([
        'status' => 200,
        'message' => "Total stock purchase cost fetched",
        'data' => round($totalPurchaseCost, 2),
    ]);
}

public function costOfDamagedAndReturnedGoods(){
    $damaged = Malfunctioned::where("malfunctioneds.user_id",Auth::id())
                            ->join("products", "malfunctioneds.product_id","=","products.id")
                            ->selectRaw("COALESCE(SUM(products.purchasingPrice * malfunctioneds.quantity),0) as damageCost")
                            ->value("damageCost");
    $returned = Returned::where("returneds.user_id",Auth::id())
                            ->join("products", "returneds.product_id","=","products.id")
                            ->selectRaw("COALESCE(SUM(products.purchasingPrice * returneds.quantity),0) as returnedCost")
                            ->value("returnedCost");
                            
     return response()->json([
        'status' => 200,
        'message' => "total damage and returns fetched",
        'data' => [
                    "damage" => round($damaged ?? 0,2),
                    "return" => round($returned ?? 0,2),
                  ]
    ]);                       
}

public function stockTrack(){
    $out_of_stock = Product::where('user_id',Auth::id())
                    ->where("quantity", "=", 0)
                    ->count();
    $low_on_stock =  Product::where('user_id',Auth::id())
                    ->whereBetween("quantity",[1, 5] )
                    ->count();  
    $in_stock = Product::where('user_id',Auth::id())
                        ->where("quantity", ">" , 5)
                        ->count();
    $product_count = Product::where('user_id',Auth::id())
                            ->count();

    return response()->json([
        'status' => 200,
        'message' => "Stock levels fetched",
        'data' => [
            "low_stocked" => $low_on_stock,
            "out_of_stock" => $out_of_stock,
            "in_stock" =>  $in_stock,
            "product_count" => $product_count,
        ]
    ]);                            
}

public function notificationData (){
    $product = Product::where('user_id',Auth::id())
                        ->where('quantity','=',0)
                        ->get(['name','image']);
    $low_product = Product::where('user_id',Auth::id())
                            ->whereBetween('quantity',[1,5])
                            ->get(['name', 'quantity','image']);

     return response()->json([
        'status' => 200,
        'message' => "Stock levels fetched",
        'data' => [
            "outOfStock" => $product ,
            "lowlyStocked" => $low_product,
        ],
    ]);                         
}

public function monthlyReport()
{
    $start = Carbon::now()->startOfMonth();
    $end   = Carbon::now()->endOfMonth();

    $monthly_total_amount = Sell::where('user_id', Auth::id())
        ->whereBetween('created_at', [$start, $end])
        ->selectRaw('COALESCE(SUM(paid_amount), 0) as totalAmountReceived')
        ->value('totalAmountReceived');

    $monthly_total_discount = Sell::where('user_id', Auth::id())
        ->whereBetween('created_at', [$start, $end])
        ->selectRaw('COALESCE(SUM(discount), 0) as totalDiscountReceived')
        ->value('totalDiscountReceived');

    $amount_am_owed = Sell::where('user_id', Auth::id())
        ->whereBetween('created_at', [$start, $end])
        ->selectRaw('COALESCE(SUM(balance), 0) as totalBalance')
        ->value('totalBalance');
    
    $cost_of_sold_stock = SaleItem::where("sale_items.user_id", Auth::id())
    ->whereBetween("sale_items.created_at", [$start, $end])
    ->join("products","sale_items.product_id","=","products.id")
    ->selectRaw("
        COALESCE(SUM(sale_items.quantity * products.purchasingPrice), 0)
        AS stockCost
    ")
    ->value("stockCost");
 
                                    
    $cost_of_damaged_stock = Malfunctioned::where("malfunctioneds.user_id", Auth::id())
    ->whereBetween("malfunctioneds.created_at", [$start, $end])
    ->join("products","malfunctioneds.product_id","=","products.id")
    ->selectRaw("
        COALESCE(SUM(malfunctioneds.quantity * products.purchasingPrice), 0)
        AS damageCost
    ")
    ->value("damageCost");
    
    $expense = Expense::where("user_id", Auth::id())
                        ->whereBetween("created_at", [$start, $end])
                        ->selectRaw("COALESCE(SUM(required_amount),0) as totalExpense")
                        ->value("totalExpense");

    $myDebt = Expense::where("user_id", Auth::id())
                        ->whereBetween("created_at", [$start, $end])
                        ->selectRaw("COALESCE(SUM(required_amount - amount_paid),0) as totalExpense")
                        ->value("totalExpense");
               
                                    
    $profit =$monthly_total_amount + $amount_am_owed - $monthly_total_discount- $cost_of_sold_stock- $cost_of_damaged_stock-$expense;
                            

    return response()->json([
        'status' => 200,
        'message' => 'Monthly report fetched',
        'data' => [
            'total_received' => round($monthly_total_amount, 2),
            'total_discount' => round($monthly_total_discount, 2),
            'total_owed' => round($amount_am_owed, 2),
            "profit" => round($profit,2),
            "my_debt" => round($myDebt,2)
        ]
    ]);
}

}
