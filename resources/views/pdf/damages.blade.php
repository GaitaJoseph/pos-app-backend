<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Damaged Goods Report</title>
    <style>
        body { font-family: 'Helvetica', sans-serif; font-size: 11px; color: #333; margin: 0; }
        .header { text-align: center; margin-bottom: 25px; border-bottom: 2px solid #c0392b; padding-bottom: 10px; }
        .header h1 { margin: 0; color: #c0392b; text-transform: uppercase; }
        
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th { background-color: #f8f9fa; border: 1px solid #ccc; padding: 10px; text-align: left; font-weight: bold; }
        td { border: 1px solid #eee; padding: 8px; vertical-align: middle; }
        
        .text-right { text-align: right; }
        .footer { position: fixed; bottom: -20px; width: 100%; text-align: center; font-size: 9px; color: #777; }
        .summary-row { background-color: #fdf2f2; font-weight: bold; border-top: 2px solid #ccc; }
    </style>
</head>
<body>

    <div class="header">
        <h1>Damaged Goods / Malfunctions Report</h1>
        <p>User: {{ Auth::user()->name }} | Date Generated: {{ now()->format('d M, Y H:i A') }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Product Name</th>
                <th class="text-right">Unit Qty</th>
                <th class="text-right">Selling Price</th>
                <th class="text-right">Unit Total Cost</th>
                <th class="text-right">Qty Damaged</th>
                <th class="text-right">Total Loss (Damage Cost)</th>
                <th>Date Reported</th>
            </tr>
        </thead>
        <tbody>
            @foreach($items as $item)
            <tr>
                <td><strong>{{ $item->name }}</strong></td>
                <td class="text-right">{{ $item->quantity }}</td>
                <td class="text-right">{{ number_format($item->selling_price, 2) }}</td>
                <td class="text-right">{{ number_format($item->total_cost, 2) }}</td>
                <td class="text-right" style="color: #c0392b;">{{ $item->total_number_this_product_damaged }}</td>
                <td class="text-right font-bold">{{ number_format($item->total_cost_for_all_damages, 2) }}</td>
                <td>{{ $item->created_at->format('d/m/Y') }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="summary-row">
                <td colspan="4" class="text-right">GRAND TOTALS:</td>
                <td class="text-right">{{ $items->sum('total_number_this_product_damaged') }}</td>
                <td class="text-right" style="font-size: 13px;">{{ number_format($items->sum('total_cost_for_all_damages'), 2) }}</td>
                <td></td>
            </tr>
        </tfoot>
    </table>

    <div class="footer">
        Page <script type="text/php">echo $PAGE_NUM;</script> of <script type="text/php">echo $PAGE_COUNT;</script>
    </div>

</body>
</html>
