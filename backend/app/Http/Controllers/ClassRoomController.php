<?php

namespace App\Http\Controllers;

use App\Models\Observation;
use App\Models\SchoolClass;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ClassRoomController extends Controller
{
    public function index(): JsonResponse
    {
        $classes = SchoolClass::query()
            ->withCount('students')
            ->orderBy('name')
            ->get()
            ->map(function ($class) {
                $class->observations_count = Observation::query()
                    ->join('students', 'students.id', '=', 'observations.student_id')
                    ->where('students.school_class_id', $class->id)
                    ->count();

                return $class;
            });

        return response()->json(['data' => $classes]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateClass($request);
        $class = SchoolClass::create($data);

        return response()->json(['data' => $class->loadCount('students')], 201);
    }

    public function show(SchoolClass $schoolClass): JsonResponse
    {
        return response()->json(['data' => $schoolClass->loadCount('students')]);
    }

    public function update(Request $request, SchoolClass $schoolClass): JsonResponse
    {
        $data = $this->validateClass($request, $schoolClass->id);
        $schoolClass->update($data);

        return response()->json(['data' => $schoolClass->loadCount('students')]);
    }

    public function destroy(SchoolClass $schoolClass): JsonResponse
    {
        $students = $schoolClass->students()->count();
        $schoolClass->delete();

        return response()->json([
            'message' => 'Classe supprimée. Les élèves ont été conservés sans classe.',
            'detached_students' => $students,
        ]);
    }

    public function students(SchoolClass $schoolClass): JsonResponse
    {
        return response()->json([
            'data' => $schoolClass->students()
                ->withCount('observations')
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->get(),
        ]);
    }

    private function validateClass(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'level' => ['nullable', 'string', 'max:30'],
            'section' => ['nullable', 'string', 'max:30'],
            'school_year' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $duplicate = SchoolClass::query()
            ->where('name', $data['name'])
            ->where('school_year', $data['school_year'] ?? null)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'name' => ['Cette classe existe déjà pour cette année scolaire.'],
            ]);
        }

        return $data;
    }
}
