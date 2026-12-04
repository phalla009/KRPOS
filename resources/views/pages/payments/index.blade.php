@extends('layouts.master')

@section('pageTitle')
   Payments Listing
@endsection

@section('headerBlock')
    <link rel="stylesheet" href="{{ URL::asset('css/main.css') }}">
    <script src="{{ URL::asset('js/form.js') }}"></script>
    <script src="{{ URL::asset('js/main.js') }}" defer></script>

    <style>
        :root {
            --ai-primary: #6366f1;
            --ai-primary-dark: #4f46e5;
            --ai-primary-soft: #eef2ff;
            --ai-bg: #f8fafc;
            --ai-card: #ffffff;
            --ai-border: #e2e8f0;
            --ai-text: #1e293b;
            --ai-muted: #64748b;
        }

        .filter-search-wrap { display: flex; gap: 12px; margin-bottom: 20px; align-items: center; flex-wrap: wrap; }
        .filter-search-wrap select { padding: 10px 16px; border: 1px solid var(--ai-border); border-radius: 24px; font-size: 15px; outline-color: var(--ai-primary); box-shadow: 0 2px 4px rgba(15,23,42,0.05); background: var(--ai-card); }
        .filter-search-wrap .btn { padding: 10px 18px; font-size: 14px; border-radius: 24px; flex: 0 0 auto; }
        .filter-search-wrap input[type="date"] { padding: 9px 14px; border: 1px solid var(--ai-border); border-radius: 24px; font-size: 15px; background: var(--ai-card); box-shadow: 0 2px 4px rgba(15,23,42,0.05); }
        .filter-search-wrap .date-group { display: flex; align-items: center; gap: 8px; }
        .filter-search-wrap .date-group span { color: var(--ai-muted); font-size: 14px; }

        /* Filter button */
        .filter-search-wrap .btn.btn-primary { color: #fff; }
        .filter-search-wrap .btn.btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 14px rgba(79, 70, 229, 0.4);
            border-left-color: #818cf8 !important;
            border-right-color: #818cf8 !important;
            background: repeating-linear-gradient(-45deg, #4f46e5, #4338ca, #4f46e5 3px, #4338ca 3px);
        }

        /* Clear button */
        .btn.btn-light { background-color: #dc2626; color: #fff; border-radius: 24px; }
        .btn.btn-light:hover { background-color: #b91c1c; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(220,38,38,0.3); }

        /* Filter bar (method dropdown) */
        .filter-bar { border-radius: 24px; overflow: visible; }
        .filter-bar select,
        .filter-bar .js-select {
            border-radius: 24px !important;
            padding: 10px 18px;
            border: 1px solid var(--ai-border);
            background: var(--ai-card);
            box-shadow: 0 2px 4px rgba(15,23,42,0.05);
        }
        .filter-bar [class*="select"],
        .filter-bar [class*="dropdown"] > [class*="trigger"],
        .filter-bar [class*="dropdown"] > button,
        .filter-bar [class*="dropdown"] > div:first-child,
        .filter-bar .cs-input {
            border-radius: 24px !important;
            padding-left: 18px;
        }

        /* Search input with icon */
        .search-box { position: relative; width: 320px; max-width: 100%; }
        .search-box i {
            position: absolute; left: 18px; top: 50%; transform: translateY(-50%);
            color: var(--ai-muted); font-size: 14px; pointer-events: none; transition: color .2s;
        }
        .search-box input[type="text"] {
            width: 100%; padding: 11px 18px 11px 44px;
            border: 1.5px solid var(--ai-border); border-radius: 999px;
            font-size: 15px; background: var(--ai-card); color: var(--ai-text);
            box-shadow: 0 2px 6px rgba(15,23,42,0.04);
            transition: border-color .2s, box-shadow .2s;
        }
        .search-box input[type="text"]::placeholder { color: var(--ai-muted); }
        .search-box input[type="text"]:focus {
            outline: none; border-color: var(--ai-primary);
            box-shadow: 0 0 0 4px rgba(99,102,241,0.15);
        }
        .search-box:focus-within i { color: var(--ai-primary); }

        /* Quick filter pills */
        .quick-filters { display: flex; gap: 10px; margin-bottom: 18px; flex-wrap: wrap; }
        .quick-filters a {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 8px 18px; border-radius: 999px;
            background: var(--ai-card); color: var(--ai-text);
            border: 1.5px solid var(--ai-border);
            font-size: 13px; font-weight: 600; text-decoration: none;
            box-shadow: 0 1px 3px rgba(15,23,42,0.04);
            transition: all .2s ease;
        }
        .quick-filters a i { font-size: 12px; color: var(--ai-muted); transition: color .2s; }
        .quick-filters a:hover {
            background: var(--ai-primary-soft); border-color: var(--ai-primary); color: var(--ai-primary-dark);
            transform: translateY(-1px); box-shadow: 0 4px 10px rgba(99,102,241,0.15);
        }
        .quick-filters a:hover i { color: var(--ai-primary-dark); }
        .quick-filters a.active {
            background: var(--ai-primary); border-color: var(--ai-primary); color: #fff;
            box-shadow: 0 4px 10px rgba(99,102,241,0.3);
        }
        .quick-filters a.active i { color: #fff; }

        /* Totals */
        .totals-wrap { display: grid; grid-template-columns: repeat(3, minmax(160px, 1fr)); gap: 16px; margin-bottom: 24px; }
        .total-box { background: var(--ai-card); border-radius: 10px; padding: 14px 20px; box-shadow: 0 2px 8px rgba(15,23,42,0.07); border-left: 5px solid #cbd5e1; }
        .total-box .label { display: block; font-size: 12px; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; color: var(--ai-muted); margin-bottom: 4px; }
        .total-box .value { font-size: 24px; font-weight: 700; color: var(--ai-text); line-height: 1.1; }
        .total-box.cash  { border-left-color: #16a34a; }
        .total-box.bank  { border-left-color: #0284c7; }
        .total-box.all   { border-left-color: var(--ai-primary); }
        .total-box.cash .value { color: #15803d; }
        .total-box.bank .value { color: #0369a1; }
        .total-box.all  .value { color: var(--ai-primary); }
        @media (max-width: 640px) { .totals-wrap { grid-template-columns: 1fr; } }

        /* Badges */
        .method-badge { display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; border-radius: 999px; font-size: 13px; font-weight: 600; white-space: nowrap; }
        .method-badge::before { content: ''; width: 7px; height: 7px; border-radius: 50%; background: currentColor; }
        .method-cash { background: #dcfce7; color: #15803d; }
        .method-bank { background: #e0f2fe; color: #0369a1; }
        .source-badge { display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; background: #f1f5f9; color: #475569; white-space: nowrap; }

        /* Source color codes */
        .source-badge.source-color-0 { background: #faf5ff; color: #6b46c1; } /* purple */
        .source-badge.source-color-1 { background: #fffaf0; color: #c05621; } /* orange */
        .source-badge.source-color-2 { background: #e6fffa; color: #285e61; } /* teal */
        .source-badge.source-color-3 { background: #fff5f7; color: #b83280; } /* pink */
        .source-badge.source-color-4 { background: #fffff0; color: #975a16; } /* yellow */
        .source-badge.source-color-5 { background: #ebf4ff; color: #434190; } /* indigo */

        /* Amount colors: green = cash, blue = bank */
        .amount { font-weight: 700; }
        .amount-cash { color: #15803d; }
        .amount-bank { color: #0369a1; }

        /* Theme */
        #payments h2 i { color: var(--ai-primary); }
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
        <div class="filter-bar">
            <select name="method" aria-label="Payment method" class="js-select">
                <option value="">All methods</option>
                <option value="cash" @selected(request('method') === 'cash')>Cash</option>
                <option value="bank" @selected(request('method') === 'bank')>Bank</option>
            </select>
        </div>
        

        <button type="submit" class="btn btn-primary">
            <i class="fas fa-search"></i> Filter
        </button>

        {{-- @if(request()->hasAny(['customer_name', 'method', 'date_from', 'date_to', 'all']))
            <a href="{{ route('payments.index') }}"
            class="btn btn-light page-link-loading"
            data-loading-text="Clearing filters...">
                <i class="fas fa-times"></i> Clear
            </a>
        @endif --}}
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
            <div class="table-responsive">
                <table>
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
                                <td data-label="Source">
                                    <span class="source-badge source-color-{{ crc32((string) $inv->source) % 6 }}">
                                        {{ $inv->source }}
                                    </span>
                                </td>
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
                                <td data-label="Amount Paid">
                                    <span class="amount {{ $inv->method === 'Cash' ? 'amount-cash' : 'amount-bank' }}">
                                        ${{ number_format($inv->paid_total, 2) }}
                                    </span>
                                </td>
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
</div>

<script>
    document.getElementById('filterForm').addEventListener('submit', function () {
        showLoading('Filtering...');
    });
</script>

@endsection