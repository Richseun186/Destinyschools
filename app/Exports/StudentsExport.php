<?php

namespace App\Exports;

use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class StudentsExport implements FromQuery, WithHeadings, WithMapping
{
    public function query(): Builder
    {
        return Student::query()->with('schoolClass')->orderBy('last_name')->orderBy('first_name');
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            'admission_number',
            'first_name',
            'last_name',
            'other_names',
            'gender',
            'date_of_birth',
            'class',
            'guardian_name',
            'guardian_phone',
            'guardian_email',
            'address',
            'status',
            'enrolled_at',
        ];
    }

    /**
     * @return array<int, mixed>
     */
    public function map($student): array
    {
        return [
            $student->admission_number,
            $student->first_name,
            $student->last_name,
            $student->other_names,
            $student->gender,
            $student->date_of_birth?->toDateString(),
            $student->schoolClass?->display_name,
            $student->guardian_name,
            $student->guardian_phone,
            $student->guardian_email,
            $student->address,
            $student->status,
            $student->enrolled_at?->toDateString(),
        ];
    }
}
