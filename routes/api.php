<?php

//routes/api.php 

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SellController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ReturnedController;
use App\Http\Controllers\MalfunctionedController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here we define JWT auth routes with cookie storage
|
*/

// Public routes
Route::middleware('throttle:3,1')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/password-reset-otp',[AuthController::class,'requestOtp']);
    Route::post('/password-reset',[AuthController::class, 'passwordReset']);
});

// Protected routes (require authentication)
Route::middleware(['auth:api', 'throttle:60,1'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    //category routes
    Route::post('/category',[CategoryController::class, 'store' ]);
    Route::get('/category',[CategoryController::class, 'index' ]);
    Route::delete('/category/{id}',[CategoryController::class, 'destroy' ]);
    Route::get('/category/{id}',[CategoryController::class, 'show' ]);
    Route::put('/category/{id}',[CategoryController::class, 'update' ]);


    //product routes
    Route::post("/product",[ProductController::class, "store"]);
    Route::get("/product",[ProductController::class, "index"]);
    Route::delete("/product/{id}",[ProductController::class, "destroy"]);
    Route::put("/product/{id}",[ProductController::class, "update"]);

   // make sale
    Route::put("/sell/reduce/balance/{id}",[SellController::class, "reduceBalance"]);
    Route::get("sell/balance",[SellController::class, "customerBalance"]); 

    Route::post("/sell",[SellController::class, 'store']);
    Route::get("/sell",[SellController::class, 'index']);

    Route::get("/sell/{id}",[SellController::class, 'showSaleItems']);
    Route::put("/sell/{id}",[SellController::class, 'update']);
    Route::delete("/sell/{id}",[SellController::class, 'destroy']);

    //return product
    Route::post("/return",[ReturnedController::class, "store"]);
    Route::get("/return",[ReturnedController::class, "index"]);
    Route::put("/return/{id}",[ReturnedController::class, 'update']);
    Route::delete("/return/{id}",[ReturnedController::class, "destroy"]);

    //damaged items 
    Route::post("/damage",[MalfunctionedController::class, "store"]);
    Route::get("/damage",[MalfunctionedController::class, "index"]);
    Route::delete("/damage/{id}",[MalfunctionedController::class, "destroy"]);
    Route::put("/damage/{id}",[MalfunctionedController::class, "update"]);

    //dasboard routes  getDailyReport
    Route::get('/today/items/sold',[ReportController::class, "getDailyTotalSales"]);
    Route::get('/daily/report',[ReportController::class, "getDailyReport"]);
    Route::get("/today/total/profit",[ReportController::class, "todaysProfit"]);
    Route::get("/cash/sell/today",[ReportController::class, "paymentMethodAmounts"]);
    Route::get("/current/stock/cost",[ReportController::class, "currentStockCost"]);
    Route::get("/original/stock/cost",[ReportController::class, "originalStockCost"]);
    Route::get("/damage/return/cost",[ReportController::class, "costOfDamagedAndReturnedGoods"]);
    Route::get('/stock/track',[ReportController::class, "stockTrack"]);
    Route::get('/notification',[ReportController::class, "notificationData"]);
    Route::get('/monthly/report',[ReportController::class, "monthlyReport"]);

    //expenses routes
    Route::get("/expense/balance",[ExpenseController::class, 'showWithBalance']); 
    Route::post('/expense',[ExpenseController::class, 'store']);
    Route::get('/expense',[ExpenseController::class, 'index']);
    Route::put('/expense/{id}',[ExpenseController::class, 'update']);
    Route::delete('/expense/{id}',[ExpenseController::class, 'destroy']);
    
});
