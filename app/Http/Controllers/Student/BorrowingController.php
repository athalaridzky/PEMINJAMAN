<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\ReturnBorrowingRequest;
use App\Http\Requests\Student\StoreBorrowingRequest;
use App\Models\Borrowing;
use App\Models\BorrowingItem;
use App\Models\Commodity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BorrowingController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $today = now();

        $borrowings = Borrowing::with('student:id,identification_number,name', 'items.commodity', 'officer:id,name')
            ->select('id', 'student_id', 'officer_id', 'date', 'time_start', 'time_end')
            ->whereDate('date', $today)
            ->where('student_id', auth('student')->id())
            ->orderByDesc('date')
            ->get();

        // Show all commodities but reflect current stock. Allow students to still add items
        // even if currently borrowed by others — selection will be disabled only when stock <= 0.
        $commodities = Commodity::select('id', 'name', 'stock')->get();
        $availableCommodities = $commodities; // include all, we'll display stock per option
        $unavailableCommodities = collect();

        return view('student.borrowing.main.index', compact('borrowings', 'availableCommodities', 'unavailableCommodities'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreBorrowingRequest $request)
    {
        $validated = $request->safe()->merge(['student_id' => auth('student')->id(), 'date' => now()]);

        $items = $validated['items'] ?? [];
        if (empty($items)) {
            return redirect()->route('students.borrowings.index')
                ->with('error', 'Tidak ada barang yang dipilih!');
        }

        // Validate each commodity and availability, and check duplicates for today
        foreach ($items as $item) {
            $commodity = Commodity::find($item['commodity_id']);
            if (!$commodity) {
                return redirect()->route('students.borrowings.index')
                    ->with('error', 'Barang tidak ditemukan!');
            }

            $qty = (int) ($item['quantity'] ?? 1);
            if ($commodity->stock < $qty) {
                return redirect()->route('students.borrowings.index')
                    ->with('error', 'Stok Barang "' . $commodity->name . '" tidak mencukupi!');
            }

            // Availability is already enforced by the commodity stock and
            // the atomic decrement below. Allow multiple students to borrow
            // the same commodity as long as stock is sufficient.
        }

        // Use transaction to decrement stock atomically for all items and create borrowing + items
        $borrowing = null;
        DB::transaction(function () use ($validated, $items, &$borrowing) {
            // Decrement stock per item
            foreach ($items as $item) {
                $qty = (int) ($item['quantity'] ?? 1);
                $affected = Commodity::where('id', $item['commodity_id'])
                    ->where('stock', '>=', $qty)
                    ->decrement('stock', $qty);

                if ($affected === 0) {
                    throw new \RuntimeException('Stok Barang tidak tersedia');
                }
            }

            // Create borrowing
            $borrowingData = $validated->toArray();
            $borrowing = Borrowing::create($borrowingData);

            // Create borrowing items
            foreach ($items as $item) {
                BorrowingItem::create([
                    'borrowing_id' => $borrowing->id,
                    'commodity_id' => $item['commodity_id'],
                    'quantity' => $item['quantity'],
                ]);
            }
            // Log created borrowing id for debugging
            Log::info('borrowing.created', ['borrowing_id' => $borrowing->id, 'student_id' => $borrowing->student_id]);
        });

        // Redirect to index with today's date to ensure the new borrowing is visible
        return redirect()->route('students.borrowings.index', ['date' => now()->toDateString()])->with([
            'success' => 'Data berhasil ditambahkan! (ID: ' . $borrowing->id . ')',
            'created_borrowing_id' => $borrowing->id,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Borrowing $borrowing)
    {
        $borrowing->update($request->all());

        return redirect()->route('students.borrowings.index')->with('success', 'Data berhasil diubah!');
    }

    /**
     * Returning borowing by changing the is_return status column.
     */
    public function returnBorrowing(ReturnBorrowingRequest $request, Borrowing $borrowing)
    {
        $validated = $request->merge(['time_end' => now()])->toArray();

        // Mark as returned (time_end). Actual stock restoration will be
        // performed by the officer when they validate the return to avoid
        // double-incrementing stock and to centralize restoration logic.
        $borrowing->update($validated);

        return redirect()->back()->with('success', 'Status berhasil diubah!');
    }
}
