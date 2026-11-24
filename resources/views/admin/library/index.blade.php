<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Library Management | NEXUS</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f4f6f8;color:#202938;font-family:Arial,sans-serif}
header{background:#182433;color:white;padding:22px 5%;display:flex;justify-content:space-between;align-items:center}
main{max-width:1400px;margin:28px auto;padding:0 20px}
.card{background:white;border:1px solid #e2e7ed;border-radius:12px;padding:22px;margin-bottom:22px}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px}
.stat{background:#f7f9fb;border:1px solid #e6eaf0;padding:18px;border-radius:10px}
.stat strong{font-size:25px;display:block;margin-top:7px}
h2{margin-top:0}h3{margin-top:24px}
label{display:block;font-size:13px;font-weight:600;margin:10px 0 6px}
input,select,textarea{width:100%;padding:10px;border:1px solid #ccd4dd;border-radius:7px;background:white}
textarea{min-height:70px}
button,.btn{display:inline-block;background:#25364a;color:white;border:0;border-radius:7px;padding:10px 15px;text-decoration:none;cursor:pointer}
button:hover,.btn:hover{background:#40546b}
.formgrid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;align-items:end}
table{width:100%;border-collapse:collapse;min-width:750px}
th,td{text-align:left;padding:11px;border-bottom:1px solid #e8edf2;font-size:14px}
th{background:#f7f9fb}
.scroll{overflow-x:auto}
.muted{color:#667085;font-size:13px}
.status{display:inline-block;padding:4px 8px;border-radius:20px;background:#eef2f6;font-size:12px}
.success{color:#087443}.warning{color:#a15c00}
.alert{padding:12px;background:#eaf7ef;border-radius:8px;margin-bottom:15px}
.errors{padding:12px;background:#fff0f0;color:#a32222;border-radius:8px;margin-bottom:15px}
.inline{display:inline}
@media(max-width:650px){header{display:block}main{padding:0 12px}.card{padding:15px}}
</style>
</head>
<body>
<header>
    <div><strong>NEXUS</strong><div class="muted" style="color:#d1d9e2">Library Management</div></div>
    <a href="{{ route('tenant.dashboard') }}" style="color:white">← Dashboard</a>
</header>
<main>
    @if(session('status'))<div class="alert">{{ session('status') }}</div>@endif
    @if($errors->any())
        <div class="errors"><strong>Please check:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <section class="card">
        <h2>Library overview</h2>
        <div class="grid">
            @foreach([
                ['Book titles',$libraryStats['titles']],
                ['Physical copies',$libraryStats['copies']],
                ['Available copies',$libraryStats['available']],
                ['Currently issued',$libraryStats['issued']],
                ['Overdue books',$libraryStats['overdue']],
                ['Unpaid fines','PKR '.number_format($libraryStats['unpaid_fines'],2)]
            ] as [$label,$value])
                <div class="stat"><span class="muted">{{ $label }}</span><strong>{{ $value }}</strong></div>
            @endforeach
        </div>
    </section>

    <section class="card">
        <h2>Add a book to catalogue</h2>
        <form method="POST" action="{{ route('tenant.library.books.store') }}">
            @csrf
            <div class="formgrid">
                <div><label>Book title *</label><input name="title" required></div>
                <div><label>ISBN</label><input name="isbn"></div>
                <div><label>Author</label><input name="author"></div>
                <div><label>Publisher</label><input name="publisher"></div>
                <div><label>Category</label><input name="category" placeholder="Nursing, Anatomy, Pharmacology"></div>
                <div><label>Shelf location</label><input name="shelf_location" placeholder="A-01"></div>
            </div>
            <label>Description</label><textarea name="description"></textarea>
            <p><button type="submit">Add book</button></p>
        </form>
    </section>

    <section class="card">
        <h2>Book catalogue and inventory</h2>
        <form method="GET" action="{{ route('tenant.library.index') }}" class="formgrid">
            <div><label>Search title, author, ISBN or category</label>
                <input name="search" value="{{ $libraryFilters['search'] ?? '' }}" placeholder="Search catalogue">
            </div>
            <div><button type="submit">Search catalogue</button> <a class="btn" href="{{ route('tenant.library.index') }}">Clear</a></div>
        </form>
        <div class="scroll"><table>
            <tr><th>Book</th><th>ISBN</th><th>Category</th><th>Shelf</th><th>Total copies</th><th>Available</th><th>Issued</th><th>Register copy</th></tr>
            @forelse($books as $book)
                <tr>
                    <td><strong>{{ $book->title }}</strong><br><span class="muted">{{ $book->author }}</span></td>
                    <td>{{ $book->isbn ?? '—' }}</td>
                    <td>{{ $book->category ?? '—' }}</td>
                    <td>{{ $book->shelf_location ?? '—' }}</td>
                    <td>{{ $book->copies_count }}</td>
                    <td>{{ $book->available_copies_count }}</td>
                    <td>{{ $book->issued_copies_count }}</td>
                    <td>
                        <form method="POST" action="{{ route('tenant.library.copies.store',$book) }}">
                            @csrf
                            <input name="accession_number" placeholder="Accession no." required style="margin-bottom:5px">
                            <select name="condition"><option value="new">New</option><option value="good" selected>Good</option><option value="fair">Fair</option><option value="damaged">Damaged</option></select>
                            <button type="submit" style="margin-top:5px">Add copy</button>
                        </form>
                    </td>
                </tr>
            @empty<tr><td colspan="8">No books found. Add your first book above.</td></tr>@endforelse
        </table></div>
        <div style="margin-top:15px">{{ $books->links() }}</div>
    </section>

    <section class="card">
        <h2>Issue a book</h2>
        <p class="muted">Only available physical copies can be issued. Maximum five active books per student. Default overdue fine: PKR 20 per day.</p>
        <form method="POST" action="{{ route('tenant.library.issue') }}">
            @csrf
            <div class="formgrid">
                <div><label>Student *</label><select name="student_id" required>
                    <option value="">Select student</option>
                    @foreach($students as $student)
                        <option value="{{ $student->id }}">{{ $student->user->name ?? 'Student '.$student->id }} — {{ $student->user->username ?? '' }}</option>
                    @endforeach
                </select></div>
                <div><label>Available copy *</label><select name="copy_id" required>
                    <option value="">Select book copy</option>
                    @foreach(\App\Models\LibraryCopy::with('book')->where('status','available')->orderBy('accession_number')->get() as $copy)
                        <option value="{{ $copy->id }}">{{ $copy->book->title }} — {{ $copy->accession_number }}</option>
                    @endforeach
                </select></div>
                <div><label>Due date *</label><input type="date" name="due_at" min="{{ today()->addDay()->format('Y-m-d') }}" required></div>
                <div><label>Notes</label><input name="notes" placeholder="Optional note"></div>
            </div>
            <p><button type="submit">Issue book</button></p>
        </form>
    </section>

    <section class="card">
        <h2>Circulation and loan records</h2>
        <form method="GET" action="{{ route('tenant.library.index') }}" class="formgrid">
            <div><label>Search borrower</label><input name="student_search" value="{{ $libraryFilters['student_search'] ?? '' }}" placeholder="Name or roll number"></div>
            <div><label>Loan status</label><select name="loan_status">
                <option value="">All statuses</option>
                <option value="issued" @selected(($libraryFilters['loan_status'] ?? '')==='issued')>Issued</option>
                <option value="returned" @selected(($libraryFilters['loan_status'] ?? '')==='returned')>Returned</option>
            </select></div>
            <div><label>Overdue only</label><select name="overdue">
                <option value="">All loans</option><option value="1" @selected(($libraryFilters['overdue'] ?? '')==='1')>Overdue</option>
            </select></div>
            <div><button type="submit">Filter loans</button> <a class="btn" href="{{ route('tenant.library.index') }}">Clear</a></div>
        </form>
        <div class="scroll" style="margin-top:15px"><table>
            <tr><th>Student</th><th>Book / accession</th><th>Issued</th><th>Due</th><th>Returned</th><th>Status</th><th>Fine</th><th>Actions</th></tr>
            @forelse($loans as $loan)
                @php
                    $fineBalance = max(0,(float)$loan->fine_amount-(float)$loan->fine_paid_amount);
                    $isOverdue = $loan->status === 'issued' && $loan->due_at->isPast();
                @endphp
                <tr>
                    <td>{{ $loan->student->user->name ?? 'Student' }}<br><span class="muted">{{ $loan->student->user->username ?? '' }}</span></td>
                    <td>{{ $loan->copy->book->title ?? 'Book' }}<br><span class="muted">{{ $loan->copy->accession_number ?? '' }}</span></td>
                    <td>{{ $loan->issued_at->format('d M Y') }}</td>
                    <td class="{{ $isOverdue ? 'warning' : '' }}">{{ $loan->due_at->format('d M Y') }} @if($isOverdue)<br><span class="status">OVERDUE</span>@endif</td>
                    <td>{{ $loan->returned_at?->format('d M Y') ?? '—' }}</td>
                    <td><span class="status">{{ ucfirst($loan->status) }}</span></td>
                    <td>PKR {{ number_format((float)$loan->fine_amount,2) }}<br><span class="muted">Balance: {{ number_format($fineBalance,2) }}</span></td>
                    <td>
                        @if($loan->status === 'issued')
                            <form method="POST" action="{{ route('tenant.library.loans.return',$loan) }}" onsubmit="return confirm('Confirm book return and calculate any overdue fine?')">
                                @csrf<button type="submit">Return</button>
                            </form>
                        @elseif($fineBalance > 0)
                            <form method="POST" action="{{ route('tenant.library.loans.fine-payment',$loan) }}">
                                @csrf
                                <input type="number" name="amount" min="0.01" max="{{ $fineBalance }}" step="0.01" placeholder="Amount PKR" required style="margin-bottom:5px">
                                <button type="submit">Collect fine</button>
                            </form>
                        @else
                            <span class="muted">No action required</span>
                        @endif
                    </td>
                </tr>
            @empty<tr><td colspan="8">No loan records found.</td></tr>@endforelse
        </table></div>
        <div style="margin-top:15px">{{ $loans->links() }}</div>
    </section>
</main>
</body>
</html>
