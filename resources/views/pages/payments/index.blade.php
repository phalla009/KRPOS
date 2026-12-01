@extends('layouts.master')

@section('pageTitle')
   Payments Listing
@endsection

@section('headerBlock')
    <link rel="stylesheet" href="{{ URL::asset('css/main.css') }}">
    <script src="{{ URL::asset('js/form.js') }}"></script>

    <style>
        .filter-search-wrap { display: flex; gap: 12px; margin-bottom: 20px; align-items: center; flex-wrap: wrap; }
        .filter-search-wrap select { padding: 10px 16px; border: 1px solid #ccc; border-radius: 24px; font-size: 15px; outline-color: #3498db; box-shadow: 0 2px 4px rgba(0,0,0,0.05); background: #fff; }
        .filter-search-wrap .btn { padding: 10px 18px; font-size: 14px; border-radius: 24px; }
        .btn.btn-light { background-color: #c82333; color: white; border-radius: 24px; }
        .btn.btn-light:hover { background-color: #a91c2a; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(200,35,51,0.3); }
        .filter-search-wrap input[type="date"] { padding: 9px 14px; border: 1px solid #ccc; border-radius: 24px; font-size: 15px; background: #fff; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        .filter-search-wrap .date-group { display: flex; align-items: center; gap: 8px; }
        .filter-search-wrap .date-group span { color: #718096; font-size: 14px; }

        /* Search input with icon */
        .search-box { position: relative; width: 320px; max-width: 100%; }
        .search-box i {
            position: absolute; left: 18px; top: 50%; transform: translateY(-50%);
            color: #a0aec0; font-size: 14px; pointer-events: none; transition: color .2s;
        }
        .search-box input[type="text"] {
            width: 100%; padding: 11px 18px 11px 44px;
            border: 1.5px solid #e2e8f0; border-radius: 999px;
            font-size: 15px; background: #fff; color: #2d3748;
            box-shadow: 0 2px 6px rgba(0,0,0,0.04);
            transition: border-color .2s, box-shadow .2s;
        }
        .search-box input[type="text"]::placeholder { color: #a0aec0; }
        .search-box input[type="text"]:focus {
            outline: none; border-color: #3498db;
            box-shadow: 0 0 0 4px rgba(52,152,219,0.15);
        }
        .search-box:focus-within i { color: #3498db; }

        /* Quick filter pills */
        .quick-filters { display: flex; gap: 10px; margin-bottom: 18px; flex-wrap: wrap; }
        .quick-filters a {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 8px 18px; border-radius: 999px;
            background: #fff; color: #4a5568;
            border: 1.5px solid #e2e8f0;
            font-size: 13px; font-weight: 600; text-decoration: none;
            box-shadow: 0 1px 3px rgba(0,0,0,0.04);
            transition: all .2s ease;
        }
        .quick-filters a i { font-size: 12px; color: #718096; transition: color .2s; }
        .quick-filters a:hover {
            background: #ebf4ff; border-color: #90cdf4; color: #2b6cb0;
            transform: translateY(-1px); box-shadow: 0 4px 10px rgba(49,130,206,0.15);
        }
        .quick-filters a:hover i { color: #2b6cb0; }
        .quick-filters a.active {
            background: #3182ce; border-color: #3182ce; color: #fff;
            box-shadow: 0 4px 10px rgba(49,130,206,0.3);
        }
        .quick-filters a.active i { color: #fff; }

        /* Totals */
        .totals-wrap { display: grid; grid-template-columns: repeat(3, minmax(160px, 1fr)); gap: 16px; margin-bottom: 24px; }
        .total-box { background: #fff; border-radius: 14px; padding: 14px 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.07); border-left: 5px solid #cbd5e0; }
        .total-box .label { display: block; font-size: 12px; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; color: #718096; margin-bottom: 4px; }
        .total-box .value { font-size: 24px; font-weight: 700; color: #2d3748; line-height: 1.1; }
        .total-box.cash  { border-left-color: #38a169; }
        .total-box.bank  { border-left-color: #3182ce; }
        .total-box.all   { border-left-color: #4a3428; }
        @media (max-width: 640px) { .totals-wrap { grid-template-columns: 1fr; } }

        /* Badges */
        .method-badge { display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; border-radius: 999px; font-size: 13px; font-weight: 600; white-space: nowrap; }
        .method-badge::before { content: ''; width: 7px; height: 7px; border-radius: 50%; background: currentColor; }
        .method-cash { background: #e6f6ec; color: #2f855a; }
        .method-bank { background: #e5f0fb; color: #2b6cb0; }
        .source-badge { display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; background: #edf2f7; color: #4a5568; white-space: nowrap; }
    </style>
@endsection

@section('content')

@if(session('success'))
<div id="successMessage" class="custom-success">
    <div class="success-content">
        <span class="success-icon">✔</span>
        <span class="success-text">{{ session('success') }}</span>
    </div>
    <div class="progress-bar"></div>
</div>
@endif

<div class="content-section" id="payments">
    <h2><i class="fas fa-credit-card"></i> All Payments</h2>

    {{-- Search + method filter --}}
   <form method="GET" action="{{ route('payments.index') }}"
        class="filter-search-wrap" id="filterForm"
        role="search" aria-label="Payment search form">

        <div class="search-box">
            <i class="fas fa-search"></i>
            <input type="text" id="customer_name" name="customer_name"
                placeholder="Search by customer name..."
                value="{{ request('customer_name') }}">
        </div>

        <div class="date-group">
            <input type="date" name="date_from" value="{{ $dateFrom }}" aria-label="From date">
            <span>to</span>
            <input type="date" name="date_to" value="{{ $dateTo }}" aria-label="To date">
        </div>

        <select name="method" aria-label="Payment method">
            <option value="">All methods</option>
            <option value="cash" @selected(request('method') === 'cash')>Cash</option>
            <option value="bank" @selected(request('method') === 'bank')>Bank</option>
        </select>

        <button type="submit" class="btn btn-primary">
            <i class="fas fa-search"></i> Filter
        </button>

        @if(request()->hasAny(['customer_name', 'method', 'date_from', 'date_to', 'all']))
            <a href="{{ route('payments.index') }}"
            class="btn btn-light page-link-loading"
            data-loading-text="Clearing filters...">
                <i class="fas fa-times"></i> Clear
            </a>
        @endif
    </form>

    {{-- Quick date presets (keep the method / customer filters) --}}
    @php
        $today = now()->toDateString();
        $presets = [
            'today' => ['label' => 'Today',      'icon' => 'fa-calendar-day',  'from' => $today, 'to' => $today],
            'week'  => ['label' => 'This Week',  'icon' => 'fa-calendar-week', 'from' => now()->startOfWeek()->toDateString(),  'to' => now()->endOfWeek()->toDateString()],
            'month' => ['label' => 'This Month', 'icon' => 'fa-calendar-alt',  'from' => now()->startOfMonth()->toDateString(), 'to' => now()->endOfMonth()->toDateString()],
        ];

        // No filter at all → the default view is "today"
        $activePreset = request('preset')
            ?: (request()->hasAny(['customer_name', 'method', 'date_from', 'date_to', 'all']) ? null : 'today');
    @endphp

    <div class="quick-filters">
        <a class="{{ request()->has('all') ? 'active' : '' }}"
           href="{{ route('payments.index', ['all' => 1]) }}">
            <i class="fas fa-layer-group"></i> All
        </a>
        @foreach($presets as $key => $p)
            <a class="{{ $activePreset === $key ? 'active' : '' }}"
               href="{{ route('payments.index', array_merge(
                    request()->except(['date_from', 'date_to', 'page', 'all', 'preset']),
                    ['date_from' => $p['from'], 'date_to' => $p['to'], 'preset' => $key]
               )) }}">
                <i class="fas {{ $p['icon'] }}"></i> {{ $p['label'] }}
            </a>
        @endforeach
    </div>

    {{-- Cash / Bank totals --}}
    <div class="totals-wrap">
        <div class="total-box cash">
            <span class="label">Cash</span>
            <span class="value">${{ number_format($cashTotal, 2) }}</span>
        </div>
        <div class="total-box bank">
            <span class="label">Bank</span>
            <span class="value">${{ number_format($bankTotal, 2) }}</span>
        </div>
        <div class="total-box all">
            <span class="label">Total</span>
            <span class="value">${{ number_format($cashTotal + $bankTotal, 2) }}</span>
        </div>
    </div>

    {{-- Paid invoices --}}
    <div class="table-container">
        <table cellpadding="8" cellspacing="0" width="100%">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Invoice</th>
                    <th>Source</th>
                    <th>Payment At</th>
                    <th>Customer</th>
                    <th>Items</th>
                    <th>Method</th>
                    <th>Amount Paid</th>
                </tr>
            </thead>
            <tbody>
                @forelse($paidInvoices as $inv)
                    <tr>
                        <td data-label="No">#{{ $loop->iteration }}</td>
                        <td data-label="Invoice">{{ $inv->ref }}</td>
                        <td data-label="Source"><span class="source-badge">{{ $inv->source }}</span></td>
                        <td data-label="Payment At">
                            {{ $inv->date?->timezone('Asia/Phnom_Penh')->format('d M, Y h:i A') ?? 'N/A' }}
                        </td>
                        <td data-label="Customer">{{ $inv->customer }}</td>
                        <td data-label="Items">
                            @foreach($inv->items as $item)
                                <div>{{ $item }}</div>
                            @endforeach
                        </td>
                        <td data-label="Method">
                            <span class="method-badge {{ $inv->method === 'Cash' ? 'method-cash' : 'method-bank' }}">
                                {{ $inv->method }}
                            </span>
                        </td>
                        <td data-label="Amount Paid">${{ number_format($inv->paid_total, 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align:center;" id="found">No payments found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
    document.getElementById('filterForm').addEventListener('submit', function () {
        showLoading('Filtering...');
    });
</script>

@endsection