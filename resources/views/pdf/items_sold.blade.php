<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Sold Items Report</title>
    <style>
        body { font-family: 'Helvetica', sans-serif; font-size: 11px; color: #333; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #2c3e50; padding-bottom: 10px; }
        .header h1 { margin: 0; color: #2c3e50; font-size: 18px; }
        .sale-info { margin-bottom: 15px; font-weight: bold; }
        
        table { width: 100%; border-collapse: collapse; }
        th { background-color: #f8f9fa; border: 1px solid #ccc; padding: 8px; text-align: left; }
        td { border: 1px solid #eee; padding: 8px; }
        
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .footer { position: fixed; bottom: -20px; width: 100%; text-align: center; font-size: 9px; color: #777; }
        .total-row { background-color: #f2f2f2; font-weight: bold; }
    </style>
</head>
<body>

    <div class="header">
        <h1>SALE ITEMS BREAKDOWN</h1>
        <p>Generated on: {{ now()->format('d M, Y H:i A') }}</p>
    </div>

    <div class="sale-info">
        Reference Sale ID: #{{ $items->first()->sell_id ?? 'N/A' }}
        Date Created : {{ $items->first()->created_at ?? 'N/A' }}
        Date Last Updated : {{ $items->first()->updated_at ?? 'N/A' }}
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 50px;">#</th>
                <th>Item Name</th>
                <th class="text-right">Unit Price</th>
                <th class="text-center">Quantity</th>
                <th class="text-right">Sub-total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($items as $index => $item)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td><strong>{{ $item->item_name }}</strong></td>
                <td class="text-right">{{ number_format($item->unit_price, 2) }}</td>
                <td class="text-center">{{ $item->quantity }}</td>
                <td class="text-right">{{ number_format($item->sub_totals, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
    <tr class="total-row">
        <!-- Change colspan from 5 to 4 -->
        <td colspan="4" class="text-right">TOTAL AMOUNT:</td>
        <td class="text-right" style="font-size: 13px;">
            {{ number_format($items->sum('sub_totals'), 2) }}
        </td>
    </tr>
</tfoot>
    </table>

    <div class="footer">
        Page <script type="text/php">echo $PAGE_NUM;</script> of <script type="text/php">echo $PAGE_COUNT;</script>
    </div>

</body>
</html>
