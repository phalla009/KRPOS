<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    /**
     * List completed invoices (POS + manual orders) with Cash / Bank method.
     * With no filter applied, defaults to today's payments.
     * Use ?all=1 to see every payment.
     */
    public function index(Request $request)
    {
        $query = Order::with(['customer', 'product', 'payments'])
            ->where('status', 'completed');

        if ($request->filled('customer_name')) {
            $query->whereHas('customer', fn ($q) =>
                $q->where('name', 'like', '%' . $request->customer_name . '%'));
        }

        // Date range (on payment date) + method, applied to the same payment record
        $dateFrom = $request->input('date_from');
        $dateTo   = $request->input('date_to');
        $method   = $request->input('method');

        // If the range is entered backwards, swap it
        if ($dateFrom && $dateTo && $dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        // No filter applied → default to today's payments
        $hasFilter = $request->hasAny(['customer_name', 'method', 'date_from', 'date_to', 'all']);

        if (! $hasFilter) {
            $dateFrom = $dateTo = now()->toDateString();
        }

        if ($dateFrom || $dateTo || $method) {
            $query->whereHas('payments', function ($q) use ($dateFrom, $dateTo, $method) {
                if ($dateFrom) {
                    $q->whereDate('paid_at', '>=', $dateFrom);
                }
                if ($dateTo) {
                    $q->whereDate('paid_at', '<=', $dateTo);
                }
                if ($method === 'cash') {
                    $q->where('payment_method', 'cash');
                } elseif ($method === 'bank') {
                    $q->where('payment_method', '!=', 'cash');
                }
            });
        }

        $allCompleted = $query->latest('orders.created_at')->get();

        // One invoice = all POS lines sharing pos_ref, or one manual order
        $invoices = $allCompleted
            ->groupBy(fn ($o) => $o->pos_ref ?: 'single-' . $o->id)
            ->map(function ($group) {
                $first    = $group->first();
                $payments = $group->flatMap->payments;
                $paidAt   = $payments->min('paid_at') ?? $first->created_at;

                return (object) [
                    'ref'         => $first->pos_ref ?: $first->order_number,
                    'source'      => $first->pos_ref ? 'POS' : 'Order',
                    'date'        => $paidAt ? Carbon::parse($paidAt) : null,
                    'customer'    => $first->customer->name ?? 'Walk-in',
                    'items'       => $group->map(fn ($o) => ($o->product->name ?? 'Item') . ' x' . $o->quantity),
                    'paid_total'  => $payments->sum('amount'),
                    'method'      => $this->methodLabel($payments->first()->payment_method ?? $first->payment_method),
                    'has_payment' => $payments->isNotEmpty(),
                ];
            })
            ->values();

        $paidInvoices = $invoices->filter(fn ($i) => $i->has_payment)->values();

        $cashTotal = $paidInvoices->where('method', 'Cash')->sum('paid_total');
        $bankTotal = $paidInvoices->where('method', 'Bank')->sum('paid_total');

        return view('pages/payments.index', compact(
            'paidInvoices', 'cashTotal', 'bankTotal', 'dateFrom', 'dateTo'
        ));
    }

    /** cash => "Cash", everything else (khqr, aba, ...) => "Bank" */
    private function methodLabel(?string $method): string
    {
        return strtolower((string) $method) === 'cash' ? 'Cash' : 'Bank';
    }

    /**
     * Show the payment form for a given order.
     */
    public function payment(Order $order)
    {
        return view('pages/payments.payment', compact('order'));
    }

    /**
     * Store a newly created payment.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'order_id'       => 'required|exists:orders,id',
            'amount'         => 'required|numeric|min:0.01',
            'payment_method' => 'required|string',
        ]);

        $order = Order::findOrFail($validated['order_id']);

        Payment::create([
            'order_id'       => $order->id,
            'amount'         => $validated['amount'],
            'payment_method' => $validated['payment_method'],
            'paid_at'        => now(),
        ]);

        $order->status = 'completed';
        $order->save();

        return redirect()->route('orders.index')->with('success', 'Payment completed and order status updated.');
    }

    /**
     * Display a single payment's details.
     */
    public function show(Payment $payment)
    {
        $payment->load(['order.customer', 'order.product']);
        return view('pages/payments.show', compact('payment'));
    }

    /**
     * Show the edit form for a payment.
     */
    public function edit(Payment $payment)
    {
        $payment->load(['order.customer', 'order.product']);
        return view('pages/payments.edit', compact('payment'));
    }

    /**
     * Update an existing payment.
     */
    public function update(Request $request, Payment $payment)
    {
        $validated = $request->validate([
            'amount'         => 'required|numeric|min:0.01',
            'payment_method' => 'required|string',
        ]);

        $payment->update([
            'amount'         => $validated['amount'],
            'payment_method' => $validated['payment_method'],
        ]);

        return redirect()->route('payments.index')->with('success', 'Payment updated successfully.');
    }

    /**
     * Delete a payment record.
     */
    public function destroy(Payment $payment)
    {
        $payment->delete();
        return redirect()->route('payments.index')->with('success', 'Payment deleted successfully.');
    }
}