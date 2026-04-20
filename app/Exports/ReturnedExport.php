<?php

namespace App\Exports;

use App\Models\Returned;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ReturnedExport implements FromCollection, WithHeadings, WithMapping
{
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
        return Returned::where('user_id', $this->user_id)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
    * Map the data for each row.
    */
    public function map($return): array
    {
        return [
            $return->buyer_phone ?? 'N/A',
            $return->quantity,
            number_format($return->selling_price, 2),
            number_format($return->total_cost, 2),
            $return->total_number_this_product_returned,
            number_format($return->total_cost_for_all_returned, 2),
            $return->created_at->format('d/m/Y H:i'),
            $return->updated_at->format('d/m/Y H:i'), 
        ];
    }

    /**
    * Table headers.
    */
    public function headings(): array
    {
        return [
            'Buyer Phone',
            'Original Quantity',
            'Selling Price',
            'Unit Total Cost',
            'Qty Returned',
            'Total Value Returned',
            'Date Created',
            'Date Last Updated', 
        ];
    }
}
