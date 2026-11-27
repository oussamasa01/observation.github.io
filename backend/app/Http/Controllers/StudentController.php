<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Student::query()
            ->with('schoolClass:id,name,level,section')
            ->withCount('observations')
            ->search($request->query('q'));

        if ($request->filled('class_id')) {
            $query->where('school_class_id', $request->query('class_id'));
        }

        if ($request->boolean('unassigned')) {
            $query->whereNull('school_class_id');
        }

        $students = $query
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate(min((int) $request->query('per_page', 20), 100))
            ->withQueryString();

        return response()->json($students);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateStudent($request);
        $data['created_by'] = $request->user()->id;
        $student = Student::create($data);

        return response()->json(['data' => $student->load('schoolClass')], 201);
    }

    public function show(Student $student): JsonResponse
    {
        $student->load('schoolClass:id,name,level,section,school_year');
        $lastObservationDate = $student->observations()->max('observation_date');

        return response()->json([
            'data' => array_merge($student->toArray(), [
                'observations_count' => $student->observations()->count(),
                'last_observation_date' => $lastObservationDate
                    ? Carbon::parse($lastObservationDate)->toDateString()
                    : null,
            ]),
        ]);
    }

    public function observations(Request $request, Student $student): JsonResponse
    {
        $query = $student->observations()->with('creator:id,name');

        if ($request->filled('category')) {
            $query->where('category', $request->query('category'));
        }
        if ($request->filled('from')) {
            $query->whereDate('observation_date', '>=', $request->query('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('observation_date', '<=', $request->query('to'));
        }

        return response()->json([
            'data' => $query->orderByDesc('observation_date')->orderByDesc('id')->get(),
            'total' => $student->observations()->count(),
        ]);
    }

    public function update(Request $request, Student $student): JsonResponse
    {
        $student->update($this->validateStudent($request, $student->id));

        return response()->json(['data' => $student->load('schoolClass')]);
    }

    public function destroy(Student $student): JsonResponse
    {
        $count = $student->observations()->count();
        $student->delete();

        return response()->json([
            'message' => 'Élève et historique supprimés.',
            'deleted_observations' => $count,
        ]);
    }

    private function validateStudent(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'school_class_id' => ['nullable', 'exists:school_classes,id'],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'student_number' => [
                'nullable', 'string', 'max:50',
                Rule::unique('students', 'student_number')->ignore($ignoreId),
            ],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
