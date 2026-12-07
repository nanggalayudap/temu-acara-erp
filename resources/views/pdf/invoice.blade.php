<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $invoice->invoice_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #18181B; line-height: 1.5; }
        .header { border-bottom: 2px solid #0F766E; padding-bottom: 10px; margin-bottom: 16px; }
        .title { font-size: 16px; font-weight: bold; color: #0F766E; }
        .mono { font-family: DejaVu Sans Mono, monospace; }
        table { width: 100%; border-collapse: collapse; margin: 12px 0; }
        th, td { border: 1px solid #D4D4D8; padding: 6px 8px; text-align: left; }
        th { background-color: #F4F4F5; font-weight: bold; }
        .text-right { text-align: right; }
        .qr-box { margin-top: 20px; border: 1px solid #D4D4D8; padding: 10px; width: 260px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">TEMU ACARA — INVOICE TAGIHAN</div>
        <div class="mono">Nomor Invoice: {{ $invoice->invoice_number }} | Status: {{ $invoice->status->label() }}</div>
        <div class="mono">Ref. Perjanjian: {{ $invoice->agreement->agreement_number }} | Termin: {{ $invoice->type->label() }}</div>
    </div>

    <table>
        <tr>
            <th width="25%">Pelanggan</th>
            <td width="25%">{{ $invoice->customer->name }} ({{ $invoice->customer->email }})</td>
            <th width="25%">Tanggal Terbit</th>
            <td width="25%" class="mono">{{ $invoice->issue_date?->format('d M Y') ?? '-' }}</td>
        </tr>
        <tr>
            <th>Acara</th>
            <td>{{ $invoice->agreement->order->event_name }}</td>
            <th>Jatuh Tempo</th>
            <td class="mono">{{ $invoice->due_date->format('d M Y') }}</td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th>Keterangan</th>
                <th class="text-right">Nominal</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Subtotal ({{ $invoice->type->label() }})</td>
                <td class="text-right mono">{{ \App\Shared\Support\Money::formatIdr($invoice->subtotal) }}</td>
            </tr>
            <tr>
                <td>Pajak</td>
                <td class="text-right mono">{{ \App\Shared\Support\Money::formatIdr($invoice->tax_amount) }}</td>
            </tr>
            <tr>
                <th>Total Tagihan</th>
                <th class="text-right mono">{{ \App\Shared\Support\Money::formatIdr($invoice->total_amount) }}</th>
            </tr>
            <tr>
                <td>Sudah Dibayar (Terverifikasi)</td>
                <td class="text-right mono">{{ \App\Shared\Support\Money::formatIdr($invoice->paid_amount) }}</td>
            </tr>
            <tr>
                <th>Sisa Tagihan</th>
                <th class="text-right mono">{{ \App\Shared\Support\Money::formatIdr($invoice->balance_due) }}</th>
            </tr>
        </tbody>
    </table>

    @if ($invoice->notes)
        <p><strong>Catatan:</strong> {{ $invoice->notes }}</p>
    @endif

    @if ($invoice->void_reason)
        <p><strong>Alasan Void:</strong> {{ $invoice->void_reason }}</p>
    @endif

    <div class="qr-box">
        <img src="{{ $qrDataUri }}" alt="QR Verifikasi Invoice" width="110" height="110"><br>
        <strong>Verifikasi Keaslian Dokumen</strong><br>
        <span style="font-size: 9px; color: #52525B;">Pindai QR untuk memverifikasi status dan nominal resmi invoice pada sistem Temu Acara.</span>
    </div>
</body>
</html>
