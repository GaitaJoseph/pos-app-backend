<?php

namespace App\Exports;

use App\Models\Sell;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class SellExport implements FromCollection,WithHeadings,WithMapping
{
     // user id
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
        return Sell::where('user_id',$this->user_id)->orderBy('created_at','desc')->get(
            [
            "buyer_name",
            "buyer_phone", 
            "buyer_contact",
            "cart_total",
            "discount" ,
            "paid_amount",
            "balance", 
            "paymentMethod",
            "seller_name",
            "created_at",
            "updated_at",
            ]
        );
    }

     // This ensures your dates and numbers look professional in Excel
    public function map($sell): array
    {
        return [
            $sell->buyer_name ?? 'Walk-in',
            $sell->buyer_phone,
            $sell->buyer_contact,
            number_format($sell->cart_total, 2),
            number_format($sell->discount, 2),
            number_format($sell->paid_amount, 2),
            number_format($sell->balance, 2),
            strtoupper($sell->paymentMethod),
            $sell->seller_name,
            $sell->created_at->format('d/m/Y H:i'),
            $sell->updated_at->format('d/m/Y H:i'),
        ];
    }

    public function headings():array{
        return [
            "Buyer Name",
            "Buyer Phone",
            "Buyer Contact",
            "Cart Total",
            "Discount",
            "Paid Amount",
            "Balance",
            "Payment Method",
            "Seller Name",
            "Date Created",
            "Date Updated"
        ];
    }
}
