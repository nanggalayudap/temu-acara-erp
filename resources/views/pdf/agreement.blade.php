<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $agreement->agreement_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #18181B; line-height: 1.5; }
        .header { border-bottom: 2px solid #0F766E; padding-bottom: 10px; margin-bottom: 16px; }
        .title { font-size: 16px; font-weight: bold; color: #0F766E; }
        .mono { font-family: DejaVu Sans Mono, monospace; }
        table { width: 100%; border-collapse: collapse; margin: 12px 0; }
        th, td { border: 1px solid #D4D4D8; padding: 6px 8px; text-align: left; }
        th { background-color: #F4F4F5; font-weight: bold; }
        .text-right { text-align: right; }
        .section { margin-top: 14px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">TEMU ACARA — PERJANJIAN LAYANAN ACARA</div>
        <div class="mono">Nomor Perjanjian: {{ $agreement->agreement_number }} | Status: {{ $agreement->status->label() }}</div>
        <div class="mono">Ref. Order: {{ $agreement->order->order_number }} | Ref. Quotation: {{ $agreement->quotation->quotation_number }} (v{{ $agreement->quotation_version }})</div>
    </div>

    <table>
        <tr>
            <th width="25%">Pelanggan</th>
            <td width="25%">{{ $agreement->customer->name }} ({{ $agreement->customer->email }})</td>
            <th width="25%">Tanggal Acara</th>
            <td width="25%" class="mono">{{ $agreement->order->event_date->format('d M Y') }}</td>
        </tr>
        <tr>
            <th>Nama Acara</th>
            <td>{{ $agreement->order->event_name }}</td>
            <th>Lokasi</th>
            <td>{{ $agreement->order->location }}</td>
        </tr>
        <tr>
            <th>Total Nilai</th>
            <td class="mono">{{ \App\Shared\Support\Money::formatIdr($agreement->total_amount) }}</td>
            <th>Uang Muka (DP {{ $agreement->dp_percentage }}%)</th>
            <td class="mono">{{ \App\Shared\Support\Money::formatIdr($agreement->dp_amount) }}</td>
        </tr>
    </table>

    <div class="section">
        <strong>Rincian Layanan (Snapshot Quotation v{{ $agreement->quotation_version }})</strong>
        <table>
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Unit</th>
                    <th class="text-right">Qty</th>
                    <th class="text-right">Harga Satuan</th>
                    <th class="text-right">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($agreement->quotation->items as $item)
                    <tr>
                        <td>{{ $item->item_name }}</td>
                        <td>{{ $item->unit }}</td>
                        <td class="text-right mono">{{ $item->quantity }}</td>
                        <td class="text-right mono">{{ \App\Shared\Support\Money::formatIdr($item->unit_price) }}</td>
                        <td class="text-right mono">{{ \App\Shared\Support\Money::formatIdr($item->subtotal) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="section">
        <strong>Syarat dan Ketentuan</strong>
        <p style="white-space: pre-line;">{{ $agreement->terms_and_conditions }}</p>
    </div>

    @if ($agreement->amendments->isNotEmpty())
        <div class="section">
            <strong>Adendum Disetujui</strong>
            <table>
                <thead>
                    <tr>
                        <th>Nomor</th>
                        <th>Judul</th>
                        <th class="text-right">Selisih</th>
                        <th class="text-right">Total Baru</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($agreement->amendments as $amendment)
                        <tr>
                            <td class="mono">{{ $amendment->amendment_number }}</td>
                            <td>{{ $amendment->title }}</td>
                            <td class="text-right mono">{{ \App\Shared\Support\Money::formatIdr($amendment->amount_delta) }}</td>
                            <td class="text-right mono">{{ \App\Shared\Support\Money::formatIdr($amendment->new_total_amount) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="section">
        <strong>Catatan Persetujuan Digital</strong><br>
        Disetujui oleh: {{ $agreement->acceptedByUser->name }} pada <span class="mono">{{ $agreement->accepted_at->format('d M Y H:i:s') }}</span>
    </div>
</body>
</html>
