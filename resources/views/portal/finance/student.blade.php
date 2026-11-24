<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Fees | NEXUS</title>
</head>
<body style="font-family:Arial;background:#f4f5f7;color:#20242b;margin:0">
<header style="background:#20242b;color:white;padding:20px 5%"><strong>NEXUS — My Fee Account</strong></header>
<main style="max-width:1000px;margin:35px auto;padding:20px">
    <h1>My fee account</h1>
    <p>{{ $student->user->name }} — {{ $student->user->username }}</p>
    @forelse($invoices as $invoice)
        <section style="background:white;border:1px solid #ddd;border-radius:12px;padding:22px;margin-bottom:18px">
            <h3>Challan: {{ $invoice->invoice_number }}</h3>
            <p>Due date: {{ $invoice->due_date->format('d M Y') }}</p>
            @foreach($invoice->items as $item)
                <p>{{ $item->description }} — PKR {{ number_format((float)$item->amount,2) }}</p>
            @endforeach
            @if((float)$invoice->discount_amount > 0)
                <p>Scholarship discount: PKR {{ number_format((float)$invoice->discount_amount,2) }}</p>
            @endif
            @if((float)$invoice->fine_amount > 0)
                <p>Fine: PKR {{ number_format((float)$invoice->fine_amount,2) }}</p>
            @endif
            <hr>
            <p>Total: PKR {{ number_format((float)$invoice->total_amount,2) }}</p>
            <p>Paid: PKR {{ number_format($invoice->paid_amount,2) }}</p>
            <strong>Outstanding: PKR {{ number_format($invoice->balance,2) }}</strong>
            <p>Status: {{ ucfirst($invoice->status) }}</p>
            @foreach($invoice->payments as $payment)
                <p>Receipt {{ $payment->receipt_number }} — PKR {{ number_format((float)$payment->amount,2) }}</p>
            @endforeach
        </section>
    @empty
        <p>No fee challans are currently available.</p>
    @endforelse
    <a href="{{ route('tenant.dashboard') }}">Back to dashboard</a>
</main>
</body>
</html>
