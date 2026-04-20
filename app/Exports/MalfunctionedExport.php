<?php

namespace App\Exports;

use App\Models\Malfunctioned;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping; // Added for date/price formatting

class MalfunctionedExport implements FromCollection, WithHeadings, WithMapping
{
    // Store logged-in user id
    protected $user_id;

    public function __construct($user_id)
    {
        $this->user_id = $user_id;
    }

    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        // Fixed: Use $this->user_id to match your property
        return Malfunctioned::where('user_id', $this->user_id)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
    * Map the data for each row to make it readable.
    */
    public function map($item): array
    {
        return [
            $item->name,
            $item->quantity,
            number_format($item->selling_price, 2),
            number_format($item->total_cost, 2),
            $item->total_number_this_product_damaged,
            number_format($item->total_cost_for_all_damages, 2),
            $item->created_at->format('d/m/Y H:i'), // Readable Date
            $item->updated_at->format('d/m/Y H:i'), // Readable Date
        ];
    }

    /**
    * Define the headers for the Excel file.
    */
    public function headings(): array
    {
        return [
            'Product Name',
            'Unit Quantity',
            'Selling Price',
            'Unit Total Cost',
            'Total Qty Damaged',
            'Total Damage Loss',
            'Date Reported',
            'Last Updated'
        ];
    }
}
