<?php

namespace App\Http\Controllers;

use App\Models\Observation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ObservationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Observation::query()
            ->with('student:id,first_name,last_name,school_class_id,photo_path')
            ->with('student.schoolClass:id,name')
            ->with('creator:id,name');

        if ($request->filled('student_id')) {
            $query->where('student_id', $request->query('student_id'));
        }
        if ($request->filled('class_id')) {
            $query->whereHas('student', fn ($q) => $q->where('school_class_id', $request->query('class_id')));
        }
        if ($request->filled('category')) {
            $query->where('category', $request->query('category'));
        }
        if ($request->filled('from')) {
            $query->whereDate('observation_date', '>=', $request->query('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('observation_date', '<=', $request->query('to'));
        }
        if ($request->filled('q')) {
            $term = '%'.mb_strtolower($request->query('q')).'%';
            $query->where(function ($q) use ($term) {
                $q->whereRaw('LOWER(description) LIKE ?', [$term])
                    ->orWhereHas('student', fn ($s) => $s->whereRaw('LOWER(first_name) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(last_name) LIKE ?', [$term]));
            });
        }

        $perPage = min((int) $request->query('per_page', 20), 100);

        return response()->json(
            $query->orderByDesc('observation_date')->orderByDesc('id')->paginate($perPage)->withQueryString()
        );
    }

    public function show(Observation $observation): JsonResponse
    {
        return response()->json(['data' => $observation->load(['student', 'creator'])]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateObservation($request);
        $data['created_by'] = $request->user()->id;
        $observation = Observation::create($data);

        return response()->json(['data' => $observation->load(['student', 'creator'])], 201);
    }

    public function update(Request $request, Observation $observation): JsonResponse
    {
        $observation->update($this->validateObservation($request));

        return response()->json(['data' => $observation->load(['student', 'creator'])]);
    }

    public function destroy(Observation $observation): JsonResponse
    {
        $observation->delete();

        return response()->json(['message' => 'Observation supprimée.']);
    }

    private function validateObservation(Request $request): array
    {
        return $request->validate([
            'student_id' => ['required', 'exists:students,id'],
            'category' => ['required', 'string', Rule::in(Observation::CATEGORIES)],
            'description' => ['required', 'string', 'min:3', 'max:5000'],
            'teacher_name' => ['nullable', 'string', 'max:100'],
            'observation_date' => ['required', 'date', 'before_or_equal:today'],
        ]);
    }
}
