<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\PdfStudentParser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ImportController extends Controller
{
    public function preview(Request $request, PdfStudentParser $parser): JsonResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        $result = $parser->parse($validated['file']->getRealPath());
        $result['filename'] = $validated['file']->getClientOriginalName();

        $rows = collect($result['students'])->map(function ($row) use ($result) {
            $class = SchoolClass::query()
                ->where('name', $row['class_name'])
                ->when($result['school_year'], fn ($q) => $q->where('school_year', $result['school_year']))
                ->first();

            $duplicate = Student::query()
                ->when($row['student_number'], fn ($q) => $q->where('student_number', $row['student_number']))
                ->when(! $row['student_number'], function ($q) use ($row) {
                    $q->whereRaw('LOWER(first_name) = ?', [mb_strtolower($row['first_name'])])
                        ->whereRaw('LOWER(last_name) = ?', [mb_strtolower($row['last_name'])]);
                })
                ->exists();

            return array_merge($row, [
                'class_id' => $class?->id,
                'duplicate' => $duplicate,
                'selected' => ! $duplicate && $row['confidence'] !== 'low',
            ]);
        });

        return response()->json([
            'filename' => $result['filename'],
            'school_name' => $result['school_name'],
            'school_year' => $result['school_year'],
            'classes' => $result['classes'],
            'rows' => $rows,
            'total' => $rows->count(),
            'duplicates' => $rows->where('duplicate', true)->count(),
        ]);
    }

    public function commit(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'rows' => ['required', 'array', 'min:1', 'max:500'],
            'rows.*.first_name' => ['required', 'string', 'max:100'],
            'rows.*.last_name' => ['required', 'string', 'max:100'],
            'rows.*.student_number' => ['nullable', 'string', 'max:50'],
            'rows.*.class_id' => ['nullable', 'exists:school_classes,id'],
            'rows.*.class_name' => ['nullable', 'string', 'max:60'],
            'rows.*.school_year' => ['nullable', 'string', 'max:30'],
        ]);

        $created = 0;
        $skipped = 0;
        $ids = [];
        $payloadNumbers = [];
        $payloadNames = [];

        DB::transaction(function () use ($validated, &$created, &$skipped, &$ids, &$payloadNumbers, &$payloadNames) {
            foreach ($validated['rows'] as $row) {
                $number = $row['student_number'] ?? null;
                $classId = $row['class_id'] ?? null;

                if (! $classId && ! empty($row['class_name'])) {
                    $class = SchoolClass::firstOrCreate(
                        ['name' => $row['class_name'], 'school_year' => $row['school_year'] ?? null],
                        ['level' => Str::before($row['class_name'], '-'), 'section' => Str::after($row['class_name'], '-')]
                    );
                    $classId = $class->id;
                }

                $nameKey = $classId.'|'.mb_strtolower(trim($row['first_name'].' '.$row['last_name']));
                $isDuplicate = ($number && (
                    in_array($number, $payloadNumbers, true)
                    || Student::where('student_number', $number)->exists()
                )) || in_array($nameKey, $payloadNames, true)
                    || Student::query()
                        ->whereRaw('LOWER(first_name) = ?', [mb_strtolower($row['first_name'])])
                        ->whereRaw('LOWER(last_name) = ?', [mb_strtolower($row['last_name'])])
                        ->when($classId, fn ($q) => $q->where('school_class_id', $classId))
                        ->exists();

                if ($isDuplicate) {
                    $skipped++;

                    continue;
                }

                $student = Student::create([
                    'school_class_id' => $classId,
                    'first_name' => trim($row['first_name']),
                    'last_name' => trim($row['last_name']),
                    'student_number' => $number,
                    'created_by' => auth()->id(),
                ]);

                $ids[] = $student->id;
                $payloadNumbers[] = $number;
                $payloadNames[] = $nameKey;
                $created++;
            }
        });

        return response()->json([
            'message' => "Import terminé : {$created} élève(s) ajouté(s), {$skipped} doublon(s) ignoré(s).",
            'created' => $created,
            'skipped' => $skipped,
            'ids' => $ids,
        ]);
    }
}
