<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LibraryBook;
use App\Models\LibraryCopy;
use App\Models\LibraryLoan;
use App\Models\LibraryFinePayment;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class LibraryController extends Controller
{
    public function index(Request $request)
    {
        $bookQuery = LibraryBook::withCount([
            'copies',
            'copies as available_copies_count' => fn ($q) => $q->where('status', 'available'),
            'copies as issued_copies_count' => fn ($q) => $q->where('status', 'issued'),
        ])->orderBy('title');

        $like = DB::connection('tenant')->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        if ($request->filled('search')) {
            $term = trim($request->input('search'));
            $bookQuery->where(fn ($q) =>
                $q->where('title', $like, "%{$term}%")
                  ->orWhere('author', $like, "%{$term}%")
                  ->orWhere('isbn', $like, "%{$term}%")
                  ->orWhere('category', $like, "%{$term}%")
            );
        }

        $loansQuery = LibraryLoan::with([
            'copy.book', 'student.user', 'finePayments',
        ])->latest('issued_at');

        if ($request->filled('loan_status')) {
            $loansQuery->where('status', $request->input('loan_status'));
        }

        if ($request->input('overdue') === '1') {
            $loansQuery->where('status', 'issued')->where('due_at', '<', now());
        }

        if ($request->filled('student_search')) {
            $term = trim($request->input('student_search'));
            $loansQuery->whereHas('student.user', fn ($q) =>
                $q->where('name', $like, "%{$term}%")
                  ->orWhere('username', $like, "%{$term}%")
            );
        }

        $allActiveLoans = LibraryLoan::where('status', 'issued')->get();
        $overdueLoans = $allActiveLoans->filter(fn ($loan) => $loan->due_at->isPast());

        return view('admin.library.index', [
            'books' => $bookQuery->paginate(20)->withQueryString(),
            'loans' => $loansQuery->paginate(30)->withQueryString(),
            'students' => Student::with('user')->orderBy('id')->get(),
            'libraryStats' => [
                'titles' => LibraryBook::count(),
                'copies' => LibraryCopy::count(),
                'available' => LibraryCopy::where('status', 'available')->count(),
                'issued' => $allActiveLoans->count(),
                'overdue' => $overdueLoans->count(),
                'unpaid_fines' => round((float) LibraryLoan::sum(DB::raw('GREATEST(fine_amount - fine_paid_amount, 0)')), 2),
            ],
            'libraryFilters' => $request->only([
                'search', 'loan_status', 'overdue', 'student_search',
            ]),
        ]);
    }

    public function storeBook(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'isbn' => ['nullable', 'string', 'max:40', 'unique:tenant.library_books,isbn'],
            'author' => ['nullable', 'string', 'max:190'],
            'publisher' => ['nullable', 'string', 'max:190'],
            'category' => ['nullable', 'string', 'max:120'],
            'shelf_location' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:3000'],
        ]);

        LibraryBook::create([
            ...$data,
            'status' => 'active',
            'created_by' => Auth::guard('tenant')->id(),
        ]);

        return back()->with('status', 'Book added to the library catalogue.');
    }

    public function storeCopy(Request $request, LibraryBook $book)
    {
        $data = $request->validate([
            'accession_number' => ['required', 'string', 'max:80', 'unique:tenant.library_copies,accession_number'],
            'condition' => ['required', 'in:new,good,fair,damaged'],
        ]);

        LibraryCopy::create([
            'book_id' => $book->id,
            'accession_number' => trim($data['accession_number']),
            'condition' => $data['condition'],
            'status' => 'available',
        ]);

        return back()->with('status', 'Physical book copy registered.');
    }

    public function issue(Request $request)
    {
        $data = $request->validate([
            'copy_id' => ['required', 'exists:tenant.library_copies,id'],
            'student_id' => ['required', 'exists:tenant.students,id'],
            'due_at' => ['required', 'date', 'after:today'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::connection('tenant')->transaction(function () use ($data) {
            $copy = LibraryCopy::lockForUpdate()->findOrFail($data['copy_id']);

            if ($copy->status !== 'available') {
                throw new RuntimeException('This copy is not currently available.');
            }

            $student = Student::query()->lockForUpdate()->findOrFail($data['student_id']);

            $activeCount = LibraryLoan::where('student_id', $student->id)
                ->where('status', 'issued')->count();

            if ($activeCount >= 5) {
                throw new RuntimeException('A student may have at most five books issued at a time.');
            }

            LibraryLoan::create([
                'copy_id' => $copy->id,
                'student_id' => $student->id,
                'issued_by' => Auth::guard('tenant')->id(),
                'issued_at' => now(),
                'due_at' => $data['due_at'],
                'status' => 'issued',
                'daily_fine_rate' => 20,
                'notes' => $data['notes'] ?? null,
            ]);

            $copy->update(['status' => 'issued']);
        });

        return back()->with('status', 'Book issued successfully. Default overdue fine is PKR 20 per day.');
    }

    public function returnBook(LibraryLoan $loan)
    {
        DB::connection('tenant')->transaction(function () use ($loan) {
            $locked = LibraryLoan::lockForUpdate()->findOrFail($loan->id);

            if ($locked->status !== 'issued') {
                throw new RuntimeException('This loan has already been returned or closed.');
            }

            $returnedAt = now();
            $lateDays = $returnedAt->copy()->startOfDay()
                ->diffInDays($locked->due_at->copy()->startOfDay(), false);

            // diffInDays is negative when the return date is later than the due date.
            $lateDays = max(0, -$lateDays);
            $fine = round($lateDays * (float) $locked->daily_fine_rate, 2);

            $locked->update([
                'returned_at' => $returnedAt,
                'returned_to' => Auth::guard('tenant')->id(),
                'status' => 'returned',
                'fine_amount' => $fine,
            ]);

            $locked->copy()->update(['status' => 'available']);
        });

        return back()->with('status', 'Book returned and any overdue fine calculated.');
    }

    public function payFine(Request $request, LibraryLoan $loan)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999'],
        ]);

        DB::connection('tenant')->transaction(function () use ($data, $loan) {
            $locked = LibraryLoan::lockForUpdate()->findOrFail($loan->id);

            if ($locked->status !== 'returned') {
                throw new RuntimeException('Return the book before collecting its overdue fine.');
            }

            $balance = round(
                (float) $locked->fine_amount - (float) $locked->fine_paid_amount,
                2
            );
            $amount = round((float) $data['amount'], 2);

            if ($balance <= 0 || $amount > $balance) {
                throw ValidationException::withMessages([
                    'amount' => "Payment exceeds the remaining fine balance of PKR {$balance}.",
                ]);
            }

            LibraryFinePayment::create([
                'loan_id' => $locked->id,
                'receipt_number' => 'LIB-' . strtoupper(Str::random(12)),
                'amount' => $amount,
                'received_by' => Auth::guard('tenant')->id(),
                'received_at' => now(),
            ]);

            $locked->update([
                'fine_paid_amount' => round(
                    (float) $locked->fine_paid_amount + $amount,
                    2
                ),
            ]);
        });

        return back()->with('status', 'Library fine payment recorded.');
    }
}
