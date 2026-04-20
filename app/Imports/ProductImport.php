<?php

namespace App\Imports;

use App\Models\Product;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class ProductImport implements ToModel,WithHeadingRow
{
    // getting user id fromcurrent session
    protected $userId;

    public function __construct($userId) {
        $this->userId = $userId;
    }
    /**
    * @param array $row
    *
    * @return \Illuminate\Database\Eloquent\Model|null
    */
    public function model(array $row)
    {
        return new Product([
        "user_id" => $this->userId,
        'category_id' => $row['category_id'],
        'quantity'=> $row['quantity'],
        'name'=> $row['name'],
        'purchasingPrice'=> $row['purchasingprice'],
        'sellingPrice'=> $row['sellingprice'],
        'amountPaidToSupplier'=> $row['amountpaidtosupplier'],
        'size'=> $row['size'],
        'description'=> $row['description'],
        'supplier'=> $row['supplier'],
        'image'=> $row['image'],
        ]);
    }
}
