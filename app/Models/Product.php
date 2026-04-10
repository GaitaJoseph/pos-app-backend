<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Category;

class Product extends Model
{
    protected $fillable = [
        "user_id",
        'category_id',
        'quantity',
        'name',
        'purchasingPrice',
        'sellingPrice',
        'size',
        'description',
        'supplier',
        'image',
        'amountPaidToSupplier'
       
    ];

    protected $appends = [
        'totalSalesEstimate',
        'totalExpense',
        'profitEstimate',
        'stock_status',
        'image_url',
        'balance'
    ];

    // Relationship with Category
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    //Relatioship with user
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    //Relationship with
    public function report()
    {
        return $this->hasMany(Report::class);
    }

    //Relationship with returned goods
    public function returned()
    {
        return $this->hasMany(Returned::class);
    }

    //relationship with Damaged goods
    public function malfunctioned()
    {
        return $this->hasMany(Malfunctioned::class);
    }

    //relationship with saleitem
    public function saleItems()
    {
        return $this->hasMany(SaleItem::class);
    }

    //amount you owe supplier
     public function getBalanceAttribute()
     {
        return ($this->totalExpense ?? 0) - ($this->amountPaidToSupplier ?? 0);
     }


    // Image accessor
    public function getImageUrlAttribute()
    {
        if (!$this->image) {
            return asset("place_holder.png");
        }

         return asset($this->image);
    }

    // Total Sales = sellingPrice * quantity
    public function getTotalSalesEstimateAttribute()
    {
        return round(($this->sellingPrice ?? 0) * ($this->quantity ?? 0), 2);
    }

    // Total Expense = purchasingPrice * quantity
    public function getTotalExpenseAttribute()
    {
        return round(($this->purchasingPrice ?? 0) * ($this->quantity ?? 0), 2);
    }

    // Profit = sales - expense
    public function getProfitEstimateAttribute()
    {
        return round($this->totalSalesEstimate - $this->totalExpense, 2);
    }

    // Stock status accessor (derived from quantity)
    public function getStockStatusAttribute()
    {
        if ($this->quantity <= 0) {
            return 'Out of Stock';
        }

        if ($this->quantity <= 5) {
            return 'Low Stock';
        }

        return 'In Stock';
    }
}
