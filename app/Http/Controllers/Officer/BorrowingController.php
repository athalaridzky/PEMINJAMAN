<?php

namespace App\Http\Controllers\Officer;

use App\Http\Controllers\Controller;
use App\Models\Borrowing;
use App\Models\Commodity;
use App\Models\Officer;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class BorrowingController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $query = Borrowing::filter();

        $borrowings = $query->with('student:id,identification_number,name', 'items.commodity', 'officer:id,name')
            ->select('id', 'student_id', 'officer_id', 'date', 'time_start', 'time_end')
            ->whereDate('date', now())
            ->orderBy('date', 'DESC')
            ->get();

        $students = Student::select('id', 'identification_number', 'name')->orderBy('identification_number')->get();
        $officers = Officer::select('id', 'name')->orderBy('name')->get();
        $commodities = Commodity::select('id', 'name')->orderBy('name')->get();

        return view('officer.borrowing.main.index', compact('borrowings', 'students', 'officers', 'commodities'));
    }

    /**
     * Validate student borrowing.
     */
    public function validateBorrowing(Borrowing $borrowing): RedirectResponse
    {
        // If this is the first time validating and the borrowing has a return
        // time, restore stock for each borrowing item. Perform inside a
        // transaction to ensure consistency.
        DB::transaction(function () use ($borrowing) {
            $wasValidated = !is_null($borrowing->officer_id);

            // Update officer_id to mark validation
            $borrowing->update([
                'officer_id' => auth('officer')->id(),
            ]);

            // If it was not validated before and the borrowing has been
            // returned (time_end set), increment stock for each item now.
            if (!$wasValidated && !is_null($borrowing->time_end)) {
                foreach ($borrowing->items as $item) {
                    $commodity = Commodity::find($item->commodity_id);
                    if ($commodity) {
                        $commodity->increment('stock', $item->quantity ?? 1);
                    }
                }
            }
        });

        return redirect()->back()->with('success', 'Berhasil melakukan validasi!');
    }
}
