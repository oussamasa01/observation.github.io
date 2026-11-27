<?php

namespace App\Console\Commands;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\PdfStudentParser;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportStudents extends Command
{
    protected $signature = 'students:import {paths* : Fichiers PDF ou dossiers à importer} {--dry-run : Afficher les données sans enregistrer}';

    protected $description = 'Importer les listes d\'élèves à partir des PDF fournis par l\'établissement';

    public function handle(PdfStudentParser $parser): int
    {
        $files = [];
        foreach ($this->argument('paths') as $path) {
            if (is_dir($path)) {
                foreach (glob(rtrim($path, '/').'/*.pdf') as $file) {
                    $files[] = $file;
                }
            } elseif (is_file($path)) {
                $files[] = $path;
            }
        }

        if (empty($files)) {
            $this->error('Aucun fichier PDF trouvé.');

            return self::FAILURE;
        }

        $created = 0;
        $skipped = 0;

        foreach ($files as $file) {
            $result = $parser->parse($file);
            $className = $result['classes'][0]['name'] ?? 'classe inconnue';
            $this->info(basename($file).' : '.count($result['students']).' élève(s) détecté(s) — '.$className);

            foreach ($result['students'] as $row) {
                if ($row['confidence'] === 'low') {
                    $this->warn('  Ignoré (donnée incertaine) : '.($row['full_name'] ?: 'nom illisible'));
                    $skipped++;

                    continue;
                }

                $class = SchoolClass::firstOrCreate(
                    ['name' => $row['class_name'], 'school_year' => $result['school_year']],
                    ['level' => $row['level'], 'section' => $row['section']]
                );

                if ($this->option('dry-run')) {
                    $this->line('  '.$row['full_name'].' → '.$class->name);
                    $created++;

                    continue;
                }

                $exists = Student::query()
                    ->whereRaw('LOWER(first_name) = ?', [mb_strtolower($row['first_name'])])
                    ->whereRaw('LOWER(last_name) = ?', [mb_strtolower($row['last_name'])])
                    ->where('school_class_id', $class->id)
                    ->exists();

                if ($exists) {
                    $skipped++;

                    continue;
                }

                DB::transaction(fn () => Student::create([
                    'school_class_id' => $class->id,
                    'first_name' => $row['first_name'],
                    'last_name' => $row['last_name'],
                    'student_number' => $row['student_number'],
                ]));
                $created++;
            }
        }

        $this->info("Terminé : {$created} élève(s) importé(s), {$skipped} ignoré(s).");

        return self::SUCCESS;
    }
}
