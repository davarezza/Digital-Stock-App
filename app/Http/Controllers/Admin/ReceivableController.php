<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Receivable;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ReceivableController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->input('status', 'active');

        $query = Receivable::with(['order', 'user'])
            ->orderByRaw("CASE WHEN status = 'paid' THEN 1 ELSE 0 END ASC")
            ->orderBy('due_date', 'asc');

        if ($filter === 'active') {
            $query->whereIn('status', ['unpaid', 'partial']);
        } elseif ($filter === 'overdue') {
            $query->whereIn('status', ['unpaid', 'partial'])
                  ->whereDate('due_date', '<', now()->toDateString());
        } elseif ($filter === 'paid') {
            $query->where('status', 'paid');
        }

        $receivables = $query->get();

        $allActive = Receivable::whereIn('status', ['unpaid', 'partial'])->get();
        $totalRemaining = $allActive->sum(fn ($r) => $r->remaining_amount);
        $overdueCount   = $allActive->filter(fn ($r) => $r->is_overdue)->count();
        $dueSoonCount   = $allActive->filter(function ($r) {
            return !$r->is_overdue && $r->due_date && $r->due_date->diffInDays(now(), false) >= -3;
        })->count();

        $customers = User::where('role', 'user')->orderBy('name')->get();

        return view('dashboard.receivables', compact(
            'receivables',
            'filter',
            'totalRemaining',
            'overdueCount',
            'dueSoonCount',
            'customers'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id'        => 'nullable|exists:users,id',
            'customer_name'  => 'required_without:user_id|nullable|string|max:255',
            'customer_phone' => 'nullable|string|max:30',
            'total_amount'   => 'required|numeric|min:1000',
            'paid_amount'    => 'nullable|numeric|min:0',
            'due_date'       => 'required|date',
            'notes'          => 'nullable|string|max:500',
        ]);

        $customerUser  = !empty($validated['user_id']) ? User::find($validated['user_id']) : null;
        $customerName  = $customerUser ? $customerUser->name : $validated['customer_name'];
        $customerPhone = $customerUser && $customerUser->phone_number ? $customerUser->phone_number : ($validated['customer_phone'] ?? '-');

        $total = (float) $validated['total_amount'];
        $paid  = min($total, (float) ($validated['paid_amount'] ?? 0));
        $status = $paid >= $total ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid');

        Receivable::create([
            'invoice_code'   => 'KBN-' . date('Ymd') . '-' . strtoupper(Str::random(4)),
            'user_id'        => $customerUser?->id,
            'customer_name'  => $customerName,
            'customer_phone' => $customerPhone,
            'total_amount'   => $total,
            'paid_amount'    => $paid,
            'due_date'       => $validated['due_date'],
            'status'         => $status,
            'notes'          => $validated['notes'] ?? null,
        ]);

        return back()->with('success', "Catatan kasbon untuk {$customerName} berhasil disimpan.");
    }

    public function pay(Request $request, Receivable $receivable)
    {
        $validated = $request->validate([
            'payment_amount' => 'required|numeric|min:1',
        ]);

        $newPaid = min((float) $receivable->total_amount, (float) $receivable->paid_amount + (float) $validated['payment_amount']);
        $newStatus = $newPaid >= (float) $receivable->total_amount ? 'paid' : 'partial';

        $receivable->update([
            'paid_amount' => $newPaid,
            'status'      => $newStatus,
        ]);

        $msg = $newStatus === 'paid'
            ? "Kasbon #{$receivable->invoice_code} telah LUNAS."
            : "Pembayaran cicilan sebesar Rp " . number_format($validated['payment_amount'], 0, ',', '.') . " berhasil dicatat.";

        return back()->with('success', $msg);
    }
}
