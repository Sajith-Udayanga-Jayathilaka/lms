<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Support\DashboardState;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;

class StudentController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Student::query()->latest()->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('students', 'email')->where('is_deleted', false),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'department' => ['nullable', 'string', 'max:150'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,jpg', 'max:2048'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        // Handle photo upload
        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store('students/photos', 'public');
            $data['photo_path'] = $path;
        }
        unset($data['photo']);

        $student = Student::query()->create($data);
        DashboardState::touch();

        return response()->json([
            'data' => $student,
        ], 201);
    }

    public function show(Student $student): JsonResponse
    {
        return response()->json([
            'data' => $student,
        ]);
    }

    public function update(Request $request, Student $student): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => [
                'sometimes',
                'required',
                'email',
                'max:255',
                Rule::unique('students', 'email')
                    ->where('is_deleted', false)
                    ->ignore($student->id),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'department' => ['nullable', 'string', 'max:150'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,jpg', 'max:2048'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        // Handle photo upload
        if ($request->hasFile('photo')) {
            // Delete old photo if exists
            if ($student->photo_path && Storage::disk('public')->exists($student->photo_path)) {
                Storage::disk('public')->delete($student->photo_path);
            }
            $path = $request->file('photo')->store('students/photos', 'public');
            $data['photo_path'] = $path;
        }
        unset($data['photo']);

        $student->update($data);
        DashboardState::touch();

        return response()->json([
            'data' => $student->refresh(),
        ]);
    }

    public function destroy(Student $student): JsonResponse
    {
        $student->update([
            'is_active' => false,
            'is_deleted' => true,
        ]);

        DashboardState::touch();

        return response()->json([
            'data' => [
                'message' => 'Student archived successfully',
            ],
        ]);
    }

    public function generateIdCard(Student $student)
    {
        $html = view('id-card', ['student' => $student])->render();

        $pdf = Pdf::loadHTML($html)
            ->setPaper('a4', 'portrait')
            ->setWarnings(false);

        return $pdf->download('student-id-' . $student->student_id . '.pdf');
    }

    public function generateAllIdCards()
    {
        $students = Student::all();
        $html = view('id-cards-batch', ['students' => $students])->render();

        $pdf = Pdf::loadHTML($html)
            ->setPaper('a4', 'portrait')
            ->setWarnings(false);

        return $pdf->download('student-ids-' . date('Y-m-d') . '.pdf');
    }
}

