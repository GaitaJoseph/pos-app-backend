<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Expense Report</title>
    <style>
        body { font-family: sans-serif; font-size: 11px; color: #333; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #444; padding-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; }
        th { background-color: #f2f2f2; border: 1px solid #ccc; padding: 8px; text-align: left; }
        td { border: 1px solid #ccc; padding: 6px; }
        .text-right { text-align: right; }
        .total-row { font-weight: bold; background-color: #eee; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Expense Report</h1>
        <p>Generated: {{ date('d M Y, H:i') }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Type</th>
                <th>Reason</th>
                <th>Receiver</th>
                <th class="text-right">Required Amount</th>
                <th class="text-right">Amount Paid</th>
                <th class="text-right">Balance</th>
                <th>Date Created</th>
                 <th>Date Updated</th>
            </tr>
        </thead>
        <tbody>
            @foreach($expenses as $expense)
            <tr>
                <td>{{ $expense->type }}</td>
                <td>{{ $expense->reason }}</td>
                <td>{{ $expense->receiver }}</td>
                <td class="text-right">{{ number_format($expense->required_amount, 2) }}</td>
                <td class="text-right">{{ number_format($expense->amount_paid, 2) }}</td>
                <td class="text-right">{{ number_format($expense->balance, 2) }}</td>
                <td>{{ $expense->created_at->format('d/m/Y(H:i)') }}</td>
                <td>{{ $expense->updated_at->format('d/m/Y(H:i)') }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="total-row">
                <td colspan="3" class="text-right">TOTALS:</td>
                <td class="text-right">{{ number_format($expenses->sum('required_amount'), 2) }}</td>
                <td class="text-right">{{ number_format($expenses->sum('amount_paid'), 2) }}</td>
                <td class="text-right">{{ number_format($expenses->sum('balance'), 2) }}</td>
                <td></td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
