<?php

namespace App\Http\Controllers;

use App\Models\Observation;
use App\Models\SchoolClass;
use App\Models\Setting;
use App\Models\Student;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;

class ReportController extends Controller
{
    public function student(Student $student)
    {
        $observations = $student->observations()->orderBy('observation_date')->orderBy('id')->get();

        return $this->pdf(
            title: 'Fiche d\'observations',
            subject: $student->full_name,
            meta: [
                'Élève' => $student->full_name,
                'Classe' => $student->schoolClass?->name ?? 'Non assignée',
                'Numéro' => $student->student_number ?: '—',
                'Dossier créé le' => $student->created_at->format('d/m/Y'),
                'Observations' => (string) $observations->count(),
            ],
            rows: $observations->map(fn ($o) => [
                $o->observation_date->format('d/m/Y'),
                $o->category,
                $o->description,
                $o->teacher_name ?: '—',
            ])->all(),
            headers: ['Date', 'Catégorie', 'Description', 'Enseignant'],
            summary: $this->categorySummary($observations),
            photo: $this->photoAbsolutePath($student->photo_path),
        );
    }

    public function schoolClass(SchoolClass $schoolClass)
    {
        $students = $schoolClass->students()->orderBy('last_name')->orderBy('first_name')->get();
        $studentIds = $students->pluck('id');
        $observations = Observation::query()
            ->whereIn('student_id', $studentIds)
            ->with('student:id,first_name,last_name')
            ->orderBy('observation_date')
            ->orderBy('id')
            ->get();

        return $this->pdf(
            title: 'Rapport de classe',
            subject: $schoolClass->name,
            meta: [
                'Classe' => $schoolClass->name,
                'Niveau' => $schoolClass->level ?: '—',
                'Année scolaire' => $schoolClass->school_year ?: '—',
                'Effectif' => (string) $students->count(),
                'Observations' => (string) $observations->count(),
            ],
            rows: $observations->map(fn ($o) => [
                $o->observation_date->format('d/m/Y'),
                $o->student->full_name,
                $o->category,
                $o->description,
            ])->all(),
            headers: ['Date', 'Élève', 'Catégorie', 'Description'],
            roster: $students->map(fn ($s) => [
                (string) ($s->student_number ?: '—'),
                $s->full_name,
                (string) $s->observations()->count(),
            ])->all(),
            summary: $this->categorySummary($observations),
        );
    }

    public function observations(Request $request)
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'category' => ['nullable', 'string'],
            'class_id' => ['nullable', 'exists:school_classes,id'],
        ]);

        $query = Observation::query()->with('student:id,first_name,last_name,school_class_id,photo_path')
            ->with('student.schoolClass:id,name');

        if ($request->filled('from')) {
            $query->whereDate('observation_date', '>=', $request->query('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('observation_date', '<=', $request->query('to'));
        }
        if ($request->filled('category')) {
            $query->where('category', $request->query('category'));
        }
        if ($request->filled('class_id')) {
            $query->whereHas('student', fn ($q) => $q->where('school_class_id', $request->query('class_id')));
        }

        $observations = $query->orderBy('observation_date')->orderBy('id')->get();

        $period = $request->filled('from') || $request->filled('to')
            ? ($request->query('from') ?: 'Début').' → '.($request->query('to') ?: "Aujourd'hui")
            : 'Toutes les périodes';

        return $this->pdf(
            title: 'Rapport des observations',
            subject: $request->query('category') ?: 'Toutes catégories',
            meta: [
                'Période' => $period,
                'Catégorie' => $request->query('category') ?: 'Toutes',
                'Classe' => $request->filled('class_id')
                    ? (SchoolClass::find($request->query('class_id'))?->name ?? '—')
                    : 'Toutes',
                'Observations' => (string) $observations->count(),
                'Généré le' => Carbon::now()->format('d/m/Y H:i'),
            ],
            rows: $observations->map(fn ($o) => [
                $o->observation_date->format('d/m/Y'),
                $o->student->full_name,
                $o->student->schoolClass?->name ?? '—',
                $o->category,
                $o->description,
            ])->all(),
            headers: ['Date', 'Élève', 'Classe', 'Catégorie', 'Description'],
            summary: $this->categorySummary($observations),
        );
    }

    private function photoAbsolutePath(?string $path): ?string
    {
        if (! $path || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        return Storage::disk('public')->path($path);
    }

    private function categorySummary($observations): array
    {
        return $observations->groupBy('category')
            ->map(fn ($group, $category) => ['label' => $category, 'value' => (string) $group->count()])
            ->values()
            ->all();
    }

    private function pdf(
        string $title,
        string $subject,
        array $meta,
        array $rows,
        array $headers,
        array $summary = [],
        array $roster = [],
        ?string $photo = null,
    ) {
        $settings = [
            'school_name' => Setting::get('school_name', 'Établissement'),
            'school_subtitle' => Setting::get('school_subtitle', ''),
            'academic_year' => Setting::get('academic_year', ''),
            'address' => Setting::get('address', ''),
            'phone' => Setting::get('phone', ''),
            'email' => Setting::get('email', ''),
            'primary_color' => Setting::get('primary_color', '#4F46E5'),
            'logo' => SettingsController::logoAbsolutePath(),
        ];

        $pdf = Pdf::loadView('reports.document', [
            'title' => $title,
            'subject' => $subject,
            'meta' => $meta,
            'rows' => $rows,
            'headers' => $headers,
            'summary' => $summary,
            'roster' => $roster,
            'settings' => $settings,
            'generatedAt' => Carbon::now()->format('d/m/Y H:i'),
            'photo' => $photo,
        ])->setPaper('a4', 'portrait');

        $pdf->render();
        $canvas = $pdf->getDomPDF()->getCanvas();
        $canvas->page_script(function ($pageNumber, $pageCount, $canvas, $font) {
            $text = 'Page '.$pageNumber.' / '.$pageCount;
            $width = $font->get_text_width($text, 'Helvetica', 8);
            $canvas->text($canvas->get_width() - 48 - $width, $canvas->get_height() - 24, $text, 'Helvetica', 8, [0.45, 0.49, 0.55]);
            $canvas->text(48, $canvas->get_height() - 24, 'Cahier des Observations', 'Helvetica', 8, [0.45, 0.49, 0.55]);
        });

        $filename = 'rapport-'.Str()->slug($subject).'-'.date('Y-m-d').'.pdf';

        return Response::make($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Cache-Control' => 'no-store',
        ]);
    }
}
