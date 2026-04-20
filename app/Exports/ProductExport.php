<?php

namespace App\Exports;

use App\Models\Product;
use Illuminate\Container\Attributes\Auth;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithDrawings;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;

class ProductExport implements FromCollection,WithHeadings,WithMapping,WithDrawings
{
//getting id of the currently logged in user
protected $userId;

public function __construct($userId)
{
    $this->userId = $userId;
}


    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        return Product::with('category')
        ->where('user_id', $this->userId)
        ->orderBy('created_at', 'desc')
        ->get();
    }

        /**
    * This method maps the data for each row.
    * Here you can call your "appends" attributes.
    */
    public function map($product): array
    {
        return [
            $product->id,
            $product->name,
            $product->category->name ?? 'N/A', // Relationship
            $product->quantity,
            $product->purchasingPrice,
            $product->sellingPrice,
            $product->totalSalesEstimate, // From Appends
            $product->totalExpense,       // From Appends
            $product->profitEstimate,      // From Appends
            $product->stock_status,        // From Appends
            $product->balance,             // From Appends
            $product->supplier,
            '',
        ];
    }

     // This method handles the images
    public function drawings()
    {
        $drawings = [];
        $products = $this->collection();

        foreach ($products as $index => $product) {
            if ($product->image && file_exists(public_path($product->image))) {
                $drawing = new Drawing();
                $drawing->setName($product->name);
                $drawing->setDescription($product->description ?? '');
                $drawing->setPath(public_path($product->image)); // Path to your file
                $drawing->setHeight(50); // Set image height
                
                // Set the cell (e.g., Column M, Row starts at 2 because of headings)
                $drawing->setCoordinates('M' . ($index + 2)); 
                $drawings[] = $drawing;
            }
        }

        return $drawings;
    }

    public function headings():array{
        return [
            'ID',
            'Product Name',
            'Category',
            'Quantity',
            'Buying Price Per Product',
            'Selling Price Per Product',
            'Estimated Total Sales',
            'Estimated Total Expense',
            'Estimated Profit',
            'Stock Status',
            'Supplier Balance',
            'Supplier Name',
            'Image'
        ];
    }
}
