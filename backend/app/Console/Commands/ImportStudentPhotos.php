<?php

namespace App\Console\Commands;

use App\Models\Student;
use App\Services\PdfPhotoExtractor;
use App\Services\PdfStudentParser;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class ImportStudentPhotos extends Command
{
    protected $signature = 'students:import-photos
                            {directory? : Directory containing the source PDF class lists}
                            {--file= : Process a single PDF file}
                            {--dry-run : Validate the mapping without writing files or updating students}';

    protected $description = 'Extract real student portraits from the PDF lists and link them to the existing students';

    public function handle(PdfStudentParser $parser, PdfPhotoExtractor $extractor): int
    {
        $directory = $this->argument('directory') ?: storage_path('app/reference_lists');
        $dryRun = (bool) $this->option('dry-run');

        if (! is_dir($directory)) {
            $this->error("Introuvable : {$directory}");

            return self::FAILURE;
        }

        if (! $dryRun) {
            Storage::disk('public')->makeDirectory('students');
        }

        $stats = [
            'pdfs' => 0,
            'extracted' => 0,
            'matched_by_position' => 0,
            'associated' => 0,
            'written' => 0,
            'verified' => 0,
            'manual_review' => 0,
            'missing' => 0,
        ];
        $report = [
            'generated_at' => now()->toIso8601String(),
            'dry_run' => $dryRun,
            'source_directory' => $directory,
            'files' => [],
            'associations' => [],
            'issues' => [],
            'missing_students' => [],
        ];

        $singleFile = $this->option('file');
        if ($singleFile) {
            $pdfs = [str_starts_with($singleFile, '/') ? $singleFile : rtrim($directory, '/').'/'.$singleFile];
            if (! is_file($pdfs[0])) {
                $this->error('Introuvable : '.$pdfs[0]);

                return self::FAILURE;
            }
        } else {
            $pdfs = glob(rtrim($directory, '/').'/*.pdf') ?: [];
            sort($pdfs);
        }

        foreach ($pdfs as $pdf) {
            $filename = basename($pdf);
            $this->line("Traitement de {$filename}...");
            $stats['pdfs']++;

            try {
                $parsed = $parser->parse($pdf);
                $tempDir = sys_get_temp_dir().'/cahier-photos-'.Str::random(12);
                $result = $extractor->extract($pdf, $parsed['students'], $tempDir);
            } catch (Throwable $exception) {
                $stats['manual_review'] += count($parsed['students'] ?? []);
                $report['issues'][] = [
                    'file' => $filename,
                    'type' => 'extraction_failed',
                    'message' => $exception->getMessage(),
                ];
                $this->warn("  Extraction impossible : {$exception->getMessage()}");
                File::deleteDirectory($tempDir ?? sys_get_temp_dir().'/cahier-photos-none');

                continue;
            }

            $stats['extracted'] += $result['extracted'];
            $stats['matched_by_position'] += $result['matched'];

            foreach ($result['issues'] as $issue) {
                $stats['manual_review']++;
                $report['issues'][] = array_merge(['file' => $filename], $issue);
            }

            $matchedIndexes = [];
            foreach ($result['photos'] as $match) {
                $row = $match['student'];
                $matchedIndexes[] = $match['student_index'];
                $photo = $match['photo'];
                $name = $row['full_name'] ?? trim($row['first_name'].' '.$row['last_name']);

                $matches = $this->findStudent($row, $parsed['school_year'] ?? null);

                if ($matches->count() !== 1) {
                    $stats['manual_review']++;
                    $report['issues'][] = [
                        'file' => $filename,
                        'type' => $matches->isEmpty() ? 'student_not_found' : 'ambiguous_student',
                        'student' => $name,
                        'class' => $row['class_name'] ?? null,
                        'message' => $matches->isEmpty()
                            ? 'Aucun élève existant ne correspond à cette photo.'
                            : 'Plusieurs élèves portent ce nom dans cette classe.',
                    ];

                    continue;
                }

                $extension = match ($photo['extension']) {
                    'jpg', 'jpeg' => 'jpg',
                    'png' => 'png',
                    default => null,
                };

                if (! $extension) {
                    $stats['manual_review']++;
                    $report['issues'][] = [
                        'file' => $filename,
                        'type' => 'unsupported_image',
                        'student' => $name,
                        'message' => 'Format d\'image non pris en charge : '.$photo['extension'].'.',
                    ];

                    continue;
                }

                $contents = File::get($photo['file']);
                $imageInfo = @getimagesizefromstring($contents);

                if (! $imageInfo || $imageInfo[0] < 80 || $imageInfo[1] < 80) {
                    $stats['manual_review']++;
                    $report['issues'][] = [
                        'file' => $filename,
                        'type' => 'invalid_image',
                        'student' => $name,
                        'message' => 'L\'image extraite est illisible ou trop petite.',
                    ];

                    continue;
                }

                $student = $matches->first();
                $photoPath = 'students/'.Str::slug($row['class_name'] ?? 'sans-classe').'/'.$student->id.'.'.$extension;
                $stats['associated']++;

                if (! $dryRun) {
                    Storage::disk('public')->put($photoPath, $contents, 'public');
                    $stats['written']++;

                    $absolutePath = Storage::disk('public')->path($photoPath);
                    $storedInfo = @getimagesize($absolutePath);
                    if (! $storedInfo || $storedInfo[0] !== $imageInfo[0] || $storedInfo[1] !== $imageInfo[1]) {
                        $stats['manual_review']++;
                        $report['issues'][] = [
                            'file' => $filename,
                            'type' => 'verification_failed',
                            'student' => $name,
                            'message' => 'L\'image enregistrée est différente de l\'image extraite.',
                        ];
                        File::deleteDirectory($tempDir);

                        continue;
                    }

                    $student->update(['photo_path' => $photoPath]);
                    $stats['verified']++;
                }

                $report['associations'][] = [
                    'file' => $filename,
                    'student_id' => $student->id,
                    'student' => $name,
                    'class' => $row['class_name'] ?? null,
                    'photo_path' => $photoPath,
                    'source_image' => $photo['index'],
                    'width' => $imageInfo[0],
                    'height' => $imageInfo[1],
                    'position_offset' => ['x' => round($match['dx'], 2), 'y' => round($match['dy'], 2)],
                ];
            }

            foreach ($parsed['students'] as $index => $row) {
                if (in_array($index, $matchedIndexes, true)) {
                    continue;
                }

                $stats['missing']++;
                $report['missing_students'][] = [
                    'file' => $filename,
                    'student' => $row['full_name'] ?? trim($row['first_name'].' '.$row['last_name']),
                    'class' => $row['class_name'] ?? null,
                    'reason' => 'Aucune photo extraite pour cette position.',
                ];
            }

            $report['files'][] = [
                'file' => $filename,
                'class' => $parsed['classes'][0]['name'] ?? null,
                'students' => count($parsed['students']),
                'portraits_extracted' => $result['extracted'],
                'portraits_matched' => $result['matched'],
            ];

            File::deleteDirectory($tempDir);
        }

        $stats['missing'] = Student::query()->whereNull('photo_path')->count();
        $report['summary'] = $stats;

        $reportPath = 'photo-import-report.json';
        Storage::disk('local')->put($reportPath, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $this->table(
            ['Indicateur', 'Valeur'],
            [
                ['PDF traités', $stats['pdfs']],
                ['Photos extraites', $stats['extracted']],
                ['Correspondances par position', $stats['matched_by_position']],
                ['Photos associées', $stats['associated']],
                ['Fichiers écrits', $stats['written']],
                ['Images vérifiées', $stats['verified']],
                ['À valider manuellement', $stats['manual_review']],
                ['Élèves sans photo', $stats['missing']],
            ],
        );

        $this->line('Rapport détaillé : '.Storage::disk('local')->path($reportPath));

        if ($report['issues'] !== [] || $report['missing_students'] !== []) {
            $this->warn('Des éléments nécessitent une validation manuelle : consulter le rapport.');
        } else {
            $this->info('Toutes les photos ont été associées et vérifiées.');
        }

        return self::SUCCESS;
    }

    /** @return Collection<int, Student> */
    private function findStudent(array $row, ?string $schoolYear): Collection
    {
        return Student::query()
            ->whereRaw('LOWER(first_name) = ?', [mb_strtolower(trim($row['first_name']))])
            ->whereRaw('LOWER(last_name) = ?', [mb_strtolower(trim($row['last_name']))])
            ->whereHas('schoolClass', function ($query) use ($row, $schoolYear): void {
                $query->where('name', $row['class_name'] ?? '');
                if ($schoolYear) {
                    $query->where('school_year', $schoolYear);
                }
            })
            ->get();
    }
}
