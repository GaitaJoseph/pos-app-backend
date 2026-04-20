<?php

//routes/api.php 

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\MalfunctionedController;
use App\Http\Controllers\MyUserController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReturnedController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SellController;
use Illuminate\Support\Facades\Route;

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
    Route::post("/import-product-csv",[ProductController::class, 'importProductCsv']);
    Route::get("/export-product-csv",[ProductController::class, 'exportProductCsv']);

    //product pdfs
     Route::get("/download-product-pdf",[ProductController::class, 'downloadProductPdf']);
     Route::get("/view-product-pdf",[ProductController::class, 'viewProductPdf']);


    

  

   // make sale
    Route::put("/sell/reduce/balance/{id}",[SellController::class, "reduceBalance"]);
    Route::get("sell/balance",[SellController::class, "customerBalance"]); 
    Route::post("/sell",[SellController::class, 'store']);
    Route::get("/sell",[SellController::class, 'index']);
    Route::get("/sell/{id}",[SellController::class, 'showSaleItems']);
    Route::put("/sell/{id}",[SellController::class, 'update']);
    Route::delete("/sell/{id}",[SellController::class, 'destroy']);
    //pdfs
    Route::get('/view-sells-pdf', [SellController::class, 'viewSellsPdf']);
    Route::get('/download-sells-pdf', [SellController::class, 'downloadSellsPdf']);
    Route::get('/download-sell-excel',[SellController::class, 'downloadExcel']);
    Route::get('/download-sold_items_pdf/{id}',[SellController::class, 'viewPdfOfSoldItems']);
    
    // route to get best selling producst
    Route::get('/best-selling',[SellController::class, 'fastMovingItems']);
    Route::get('/static-items',[SellController::class, 'itemsNeverSold']);
    Route::get('/slow-selling',[SellController::class, 'slowMovingItems']);
    


    //return product
    Route::post("/return",[ReturnedController::class, "store"]);
    Route::get("/return",[ReturnedController::class, "index"]);
    Route::put("/return/{id}",[ReturnedController::class, 'update']);
    Route::delete("/return/{id}",[ReturnedController::class, "destroy"]);
     //returned pdfs
    Route::get("/download-returned-pdf",[ReturnedController::class, 'downloadReturnedPdf']);
    Route::get("/view-returned-pdf",[ReturnedController::class, 'viewReturnedPdf']);
    Route::get("/view-returned-excel",[ReturnedController::class, 'downloadExcel']);

    //damaged items 
    Route::post("/damage",[MalfunctionedController::class, "store"]);
    Route::get("/damage",[MalfunctionedController::class, "index"]);
    Route::delete("/damage/{id}",[MalfunctionedController::class, "destroy"]);
    Route::put("/damage/{id}",[MalfunctionedController::class, "update"]);
     //damages pdfs
    Route::get("/download-damages-pdf",[MalfunctionedController::class, 'downloadPdf']);
    Route::get("/view-damages-pdf",[MalfunctionedController::class, 'viewPdf']);
    Route::get("/view-damages-excel",[MalfunctionedController::class, 'exportDamages']);
    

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
    Route::post("/import-expense-csv",[ExpenseController::class, 'importExpenseCsv']);
    Route::get("/export-expenses",[ExpenseController::class, 'exportExpenses']);
    //Expenses pdfs
    Route::get("/download-expense-pdf",[ExpenseController::class, 'downloadPdf']);
    Route::get("/view-expense-pdf",[ExpenseController::class, 'viewPdf']);
   
        //user management api 
        // get my users
        Route::get('/my-users', [MyUserController::class, 'index']);
        // add user to my users
        Route::post('/my-users/{id}', [MyUserController::class, 'store']);
        // remove user from my users
        Route::delete('/my-users/{id}', [MyUserController::class, 'destroy']);
         // get all available users (not assigned)
        Route::get('/all-users', [MyUserController::class, 'allUsers']);
        // update user role
        Route::put('/my-users/{id}/role', [MyUserController::class, 'updateRole']);
        //getting roles
        Route::get('/roles', [RoleController::class, 'index']);
});
