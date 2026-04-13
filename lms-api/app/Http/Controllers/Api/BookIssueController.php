<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BookCopy;
use App\Models\BookIssue;
use App\Models\Student;
use App\Support\DashboardState;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BookIssueController extends Controller
{
    public function index(): JsonResponse
    {
        $issues = BookIssue::query()
            ->with([
                'student:id,name,student_id',
                'bookCopy:id,book_id,barcode',
                'bookCopy.book:id,title,author',
                'issuer:id,name',
            ])
            ->latest('issued_at')
            ->get();

        return response()->json([
            'data' => $issues,
        ]);
    }

    public function options(): JsonResponse
    {
        $students = Student::query()
            ->where('is_active', true)
            ->select(['id', 'name', 'student_id'])
            ->orderBy('name')
            ->get();

        $availableCopies = BookCopy::query()
            ->with('book:id,title,author')
            ->where('is_active', true)
            ->whereDoesntHave('activeIssue')
            ->orderBy('id')
            ->get(['id', 'book_id', 'barcode']);

        return response()->json([
            'data' => [
                'students' => $students,
                'available_copies' => $availableCopies,
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'student_id' => [
                'required',
                Rule::exists('students', 'id')->where(fn ($query) => $query
                    ->where('is_deleted', false)
                    ->where('is_active', true)),
            ],
            'book_copy_id' => [
                'required',
                Rule::exists('book_copies', 'id')->where(fn ($query) => $query
                    ->where('is_deleted', false)
                    ->where('is_active', true)),
            ],
            'due_date' => ['required', 'date', 'after_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $alreadyIssued = BookIssue::query()
            ->where('book_copy_id', $data['book_copy_id'])
            ->whereNull('returned_at')
            ->exists();

        if ($alreadyIssued) {
            return response()->json([
                'message' => 'This book copy is already issued and has not been returned yet.',
            ], 422);
        }

        $issue = BookIssue::query()->create([
            'student_id' => $data['student_id'],
            'book_copy_id' => $data['book_copy_id'],
            'issued_by' => $request->user()->id,
            'issued_at' => now(),
            'due_date' => $data['due_date'],
            'notes' => $data['notes'] ?? null,
        ]);

        DashboardState::touch();

        return response()->json([
            'data' => $issue->load([
                'student:id,name,student_id',
                'bookCopy:id,book_id,barcode',
                'bookCopy.book:id,title,author',
                'issuer:id,name',
            ]),
        ], 201);
    }

    public function returnBook(Request $request, BookIssue $bookIssue): JsonResponse
    {
        $data = $request->validate([
            'return_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($bookIssue->returned_at) {
            return response()->json([
                'message' => 'This issue record is already returned.',
            ], 422);
        }

        $bookIssue->update([
            'returned_at' => now(),
            'return_notes' => $data['return_notes'] ?? null,
        ]);

        DashboardState::touch();

        return response()->json([
            'data' => $bookIssue->refresh()->load([
                'student:id,name,student_id',
                'bookCopy:id,book_id,barcode',
                'bookCopy.book:id,title,author',
                'issuer:id,name',
            ]),
        ]);
    }
}
