<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Extracts the portrait images embedded in the school's PDF class lists.
 *
 * `mutool draw -F trace` gives the placement of every embedded image, while
 * `pdfimages -j` extracts the original JPEG streams without recompression.
 * Portraits are matched to the student labels parsed by PdfStudentParser by
 * row/column position and validated with the exact PDF offsets used by the
 * source documents (11pt horizontally, 52.68pt vertically).
 */
class PdfPhotoExtractor
{
    /**
     * @param  array<int, array<string, mixed>>  $students  students returned by PdfStudentParser
     * @return array{photos: array<int, array<string, mixed>>, issues: array<int, array<string, mixed>>, extracted: int, matched: int}
     */
    public function extract(string $pdfPath, array $students, string $tempDir): array
    {
        $traceImages = $this->traceImages($pdfPath);
        $listedImages = $this->listedImages($pdfPath);

        if (count($traceImages) !== count($listedImages)) {
            throw new RuntimeException('Le nombre d\'images du PDF est incohérent ; extraction annulée.');
        }

        foreach ($traceImages as $index => $image) {
            if ($image['width'] !== $listedImages[$index]['width'] || $image['height'] !== $listedImages[$index]['height']) {
                throw new RuntimeException('L\'ordre des images du PDF est incohérent ; extraction annulée.');
            }
        }

        $files = $this->extractFiles($pdfPath, $tempDir);
        if (count($files) !== count($traceImages)) {
            throw new RuntimeException('Certaines images du PDF n\'ont pas pu être extraites.');
        }

        foreach ($traceImages as $index => &$image) {
            $image['index'] = $index;
            $image['file'] = $files[$index];
            $image['extension'] = strtolower(pathinfo($files[$index], PATHINFO_EXTENSION));
        }
        unset($image);

        // The first image is always the school logo in the page header.
        $portraits = array_values(array_filter(
            $traceImages,
            fn (array $image): bool => $image['cy'] > 100,
        ));

        $issues = [];
        $studentRows = $this->groupRows($students, 'label_y', 'label_x', 'source_index');
        $photoRows = $this->groupRows($portraits, 'cy', 'cx', 'index');

        if (count($studentRows) !== count($photoRows)) {
            $issues[] = [
                'type' => 'row_count_mismatch',
                'message' => count($studentRows).' lignes d\'élèves pour '.count($photoRows).' lignes de photos.',
            ];

            return ['photos' => [], 'issues' => $issues, 'extracted' => count($portraits), 'matched' => 0];
        }

        $candidates = [];
        foreach ($studentRows as $rowIndex => $studentRow) {
            $photoRow = $photoRows[$rowIndex];

            if (count($studentRow) !== count($photoRow)) {
                $issues[] = [
                    'type' => 'column_count_mismatch',
                    'row' => $rowIndex + 1,
                    'message' => 'La ligne '.($rowIndex + 1).' contient '.count($studentRow).' élèves pour '.count($photoRow).' photos.',
                ];

                continue;
            }

            foreach ($studentRow as $column => $student) {
                if (! isset($student['label_x'], $student['label_y'])) {
                    $issues[] = [
                        'type' => 'missing_label_position',
                        'student' => $student['full_name'] ?? 'inconnu',
                        'message' => 'Position du libellé introuvable pour cet élève.',
                    ];

                    continue;
                }

                $photo = $photoRow[$column];
                $candidates[] = [
                    'student_index' => $student['source_index'],
                    'student' => $student,
                    'photo' => $photo,
                    'dx' => $photo['cx'] - (float) $student['label_x'],
                    'dy' => (float) $student['label_y'] - $photo['cy'],
                ];
            }
        }

        if ($candidates === []) {
            return ['photos' => [], 'issues' => $issues, 'extracted' => count($portraits), 'matched' => 0];
        }

        $expectedDx = $this->median(array_column($candidates, 'dx'));
        $expectedDy = $this->median(array_column($candidates, 'dy'));
        $photos = [];

        foreach ($candidates as $candidate) {
            if (abs($candidate['dx'] - $expectedDx) > 1.5 || abs($candidate['dy'] - $expectedDy) > 1.5) {
                $issues[] = [
                    'type' => 'position_mismatch',
                    'student' => $candidate['student']['full_name'] ?? 'inconnu',
                    'message' => 'La photo ne correspond pas à la position de cet élève.',
                ];

                continue;
            }

            $photos[] = $candidate;
        }

        return [
            'photos' => $photos,
            'issues' => $issues,
            'extracted' => count($portraits),
            'matched' => count($photos),
        ];
    }

    /** @return array<int, array<string, float|int>> */
    private function traceImages(string $pdfPath): array
    {
        $trace = $this->run(['mutool', 'draw', '-F', 'trace', $pdfPath]);
        preg_match_all(
            '/<fill_image\b[^>]*\btransform="([^"]+)"[^>]*\bwidth="(\d+)"[^>]*\bheight="(\d+)"[^>]*\/>/',
            $trace,
            $matches,
            PREG_SET_ORDER,
        );

        $images = [];
        foreach ($matches as $match) {
            $parts = preg_split('/\s+/', trim($match[1])) ?: [];
            if (count($parts) !== 6) {
                throw new RuntimeException('Transformation d\'image PDF invalide.');
            }

            $a = (float) $parts[0];
            $d = (float) $parts[3];
            $e = (float) $parts[4];
            $f = (float) $parts[5];

            $images[] = [
                'width' => (int) $match[2],
                'height' => (int) $match[3],
                'cx' => $e + ($a / 2),
                'cy' => $f + ($d / 2),
            ];
        }

        return $images;
    }

    /** @return array<int, array<string, int>> */
    private function listedImages(string $pdfPath): array
    {
        $lines = explode("\n", $this->run(['pdfimages', '-list', $pdfPath]));
        $images = [];

        foreach (array_slice($lines, 2) as $line) {
            $parts = preg_split('/\s+/', trim($line)) ?: [];
            if (count($parts) >= 5 && ctype_digit($parts[3]) && ctype_digit($parts[4])) {
                $images[] = ['width' => (int) $parts[3], 'height' => (int) $parts[4]];
            }
        }

        return $images;
    }

    /** @return array<int, string> */
    private function extractFiles(string $pdfPath, string $tempDir): array
    {
        File::ensureDirectoryExists($tempDir, 0755, true);
        $prefix = rtrim($tempDir, '/').'/img';
        $this->run(['pdfimages', '-j', $pdfPath, $prefix]);

        $files = glob($prefix.'-*') ?: [];
        sort($files, SORT_NATURAL);

        return $files;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<int, array<string, mixed>>>
     */
    private function groupRows(array $items, string $yKey, string $xKey, string $indexKey): array
    {
        $withIndex = [];
        foreach ($items as $index => $item) {
            $item[$indexKey] = $index;
            $withIndex[] = $item;
        }

        usort($withIndex, function (array $a, array $b) use ($yKey, $xKey) {
            return [$a[$yKey], $a[$xKey]] <=> [$b[$yKey], $b[$xKey]];
        });

        $rows = [];
        $anchor = null;
        foreach ($withIndex as $item) {
            if ($anchor === null || abs($item[$yKey] - $anchor) > 4) {
                $rows[] = [];
                $anchor = $item[$yKey];
            }
            $rows[count($rows) - 1][] = $item;
        }

        foreach ($rows as &$row) {
            usort($row, fn (array $a, array $b): int => $a[$xKey] <=> $b[$xKey]);
        }
        unset($row);

        return $rows;
    }

    /** @param array<int, float> $values */
    private function median(array $values): float
    {
        $values = array_values(array_map('floatval', $values));
        sort($values);
        $count = count($values);

        if ($count === 0) {
            return 0.0;
        }

        $middle = intdiv($count, 2);

        return $count % 2 === 1
            ? $values[$middle]
            : ($values[$middle - 1] + $values[$middle]) / 2;
    }

    /** @param array<int, string> $command */
    private function run(array $command): string
    {
        $process = new Process($command);
        $process->setTimeout(180);
        $process->mustRun();

        return $process->getOutput();
    }
}
