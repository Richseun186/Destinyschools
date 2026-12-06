<?php

namespace App\Imports;

use App\Models\SchoolClass;
use App\Models\Student;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

class StudentsImport implements ToModel, WithHeadingRow, WithValidation
{
    protected int $imported = 0;

    public function model(array $row): ?Student
    {
        $classId = $row['school_class_id'] ?? null;

        if (! $classId && ! empty($row['class'])) {
            $classId = SchoolClass::query()->where('name', $row['class'])->value('id');
        }

        $this->imported++;

        return new Student([
            'admission_number' => $row['admission_number'],
            'first_name' => $row['first_name'],
            'last_name' => $row['last_name'],
            'other_names' => $row['other_names'] ?? null,
            'gender' => $row['gender'] ?? null,
            'date_of_birth' => $row['date_of_birth'] ?? null,
            'school_class_id' => $classId,
            'guardian_name' => $row['guardian_name'] ?? null,
            'guardian_phone' => $row['guardian_phone'] ?? null,
            'guardian_email' => $row['guardian_email'] ?? null,
            'address' => $row['address'] ?? null,
            'status' => $row['status'] ?? Student::STATUS_ACTIVE,
            'enrolled_at' => $row['enrolled_at'] ?? now()->toDateString(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'admission_number' => ['required', 'distinct', 'unique:students,admission_number'],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'gender' => ['nullable', 'in:male,female,other'],
            'guardian_email' => ['nullable', 'email'],
        ];
    }

    public function importedCount(): int
    {
        return $this->imported;
    }
}
