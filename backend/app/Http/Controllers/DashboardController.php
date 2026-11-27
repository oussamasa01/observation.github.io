<?php

namespace App\Http\Controllers;

use App\Models\Observation;
use App\Models\SchoolClass;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function index(): JsonResponse
    {
        $recentThreshold = Carbon::now()->subDays(30);

        $byCategory = Observation::query()
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        $distribution = collect(Observation::CATEGORIES)
            ->map(fn ($category) => ['category' => $category, 'total' => (int) ($byCategory[$category] ?? 0)])
            ->filter(fn ($item) => $item['total'] > 0)
            ->sortByDesc('total')
            ->values();

        $monthly = collect();
        for ($i = 5; $i >= 0; $i--) {
            $month = Carbon::now()->startOfMonth()->subMonths($i);
            $monthly->push([
                'label' => $month->translatedFormat('M Y'),
                'total' => Observation::query()
                    ->whereYear('observation_date', $month->year)
                    ->whereMonth('observation_date', $month->month)
                    ->count(),
            ]);
        }

        $recent = Observation::query()
            ->with('student:id,first_name,last_name,school_class_id,photo_path')
            ->with('student.schoolClass:id,name')
            ->orderByDesc('observation_date')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $topClasses = SchoolClass::query()
            ->withCount('students')
            ->orderByDesc('students_count')
            ->limit(5)
            ->get(['id', 'name']);

        return response()->json([
            'stats' => [
                'students' => Student::count(),
                'classes' => SchoolClass::count(),
                'observations' => Observation::count(),
                'recent_observations' => Observation::whereDate('observation_date', '>=', $recentThreshold)->count(),
            ],
            'recent_observations' => $recent,
            'by_category' => $distribution,
            'monthly' => $monthly,
            'top_classes' => $topClasses,
        ]);
    }
}
