<?php

namespace App\Services\Academic;

use App\Models\Academic\CourseClass;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as Writer;
use ZipArchive;

class CourseClassGradeWorkbook
{
    private const SCORES = ['E' => 'attendance_score', 'F' => 'assignment_score', 'G' => 'midterm_score', 'H' => 'final_score'];

    public function write(CourseClass $class, Collection $items, string $path): void
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('Grades');
        $sheet->fromArray(['Class ID', 'KRS ID', 'NIM', 'Nama / Name', 'Presensi / Attendance', 'Tugas / Assignment', 'UTS / Midterm', 'UAS / Final', 'Status']);
        $sheet->freezePane('E2');
        $sheet->getStyle('A1:I1')->getFont()->setBold(true);
        foreach ([12, 12, 22, 36, 24, 24, 18, 18, 16] as $offset => $width) {
            $sheet->getColumnDimensionByColumn($offset + 1)->setWidth($width);
        }

        $row = 1;
        foreach ($items as $item) {
            ++$row;
            $student = $item->studyPlan->student;
            foreach (['A' => $class->id, 'B' => $item->id, 'C' => $student->nim, 'D' => $student->full_name] as $col => $value) {
                $sheet->setCellValueExplicit($col.$row, (string) $value, DataType::TYPE_STRING);
            }
            foreach (self::SCORES as $col => $key) {
                if ($item->$key !== null) {
                    $sheet->setCellValue($col.$row, (float) $item->$key);
                }
            }
            $sheet->setCellValue('I'.$row, $item->is_grade_locked ? 'Locked' : 'Draft');
        }
        (new Writer($book))->save($path);
        $book->disconnectWorksheets();
    }

    public function read(CourseClass $class, Collection $items, string $path): array
    {
        $archive = new ZipArchive;
        if ($archive->open($path) !== true) {
            $this->invalid();
        }
        $size = 0;
        for ($i = 0; $i < $archive->numFiles; $i++) {
            $size += $archive->statIndex($i)['size'];
        }
        $archive->close();
        if ($size > 20000000) {
            $this->invalid();
        }

        $reader = new Xlsx;
        $reader->setReadEmptyCells(false);
        $reader->setLoadSheetsOnly('Grades');
        try {
            $book = $reader->load($path);
        } catch (\Exception) {
            $this->invalid();
        }
        try {
            $sheet = $book->getSheetByName('Grades');
            if (! $sheet || $sheet->getHighestDataRow() > $items->count() + 1
                || $sheet->getCell('B1')->getValue() !== 'KRS ID') {
                $this->invalid();
            }
            $roster = $items->keyBy('id');
            $seen = [];
            $updates = [];
            $last = $sheet->getHighestDataRow();
            for ($row = 2; $row <= $last; ++$row) {
                $id = (string) $sheet->getCell('B'.$row)->getValue();
                $item = $roster->get($id);
                if (! $item || isset($seen[$id]) || (string) $sheet->getCell('A'.$row)->getValue() !== (string) $class->id
                    || (string) $sheet->getCell('C'.$row)->getValue() !== (string) $item->studyPlan->student->nim) {
                    $this->invalid($row);
                }
                $seen[$id] = true;
                if ($item->is_grade_locked) {
                    continue;
                }
                foreach (self::SCORES as $col => $key) {
                    $value = $sheet->getCell($col.$row)->getValue();
                    if ($value === null || $value === '') {
                        continue;
                    }
                    if (! is_numeric($value) || $value < 0 || $value > 100 || round((float) $value, 2) != $value) {
                        $this->invalid($row);
                    }
                    $updates[$id][$key] = (string) $value;
                }
            }

            return $updates;
        } finally {
            $book->disconnectWorksheets();
        }
    }

    private function invalid(int $row = 1): never
    {
        throw ValidationException::withMessages(['workbook' => __('lecturer_home.invalid_file', ['row' => $row])]);
    }
}
