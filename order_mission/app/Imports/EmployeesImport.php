<?php

namespace App\Imports;

use App\Models\Employee;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class EmployeesImport implements ToCollection, WithHeadingRow
{
    public int $created = 0;
    public int $updated = 0;
    public int $skipped = 0;
    public int $errors = 0;
    public array $skippedRows = [];

    public function collection(Collection $rows): void
    {
        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2; // +2 because Excel row 1 is heading, collection starts at 0

            // The Excel uses French headers: NOM, PRENOM, CIN, PPR, GRADE, AFFECTATION, FONCTION
            $nom = $this->normalizeValue($row['nom'] ?? null);
            $prenom = $this->normalizeValue($row['prenom'] ?? null);

            $fullName = $this->buildFullName($nom, $prenom);

            if (empty($fullName)) {
                $this->skipped++;
                $this->skippedRows[] = [
                    'row' => $rowNumber,
                    'reason' => 'Nom complet vide',
                ];
                continue;
            }

            $cin = $this->normalizeValue($row['cin'] ?? null);
            $ppr = $this->normalizeValue($row['ppr'] ?? null);
            $grade = $this->normalizeValue($row['grade'] ?? null);
            $affectation = $this->normalizeValue($row['affectation'] ?? null);
            $fonction = $this->normalizeValue($row['fonction'] ?? null);

            $employee = $this->findExistingEmployee($fullName, $cin, $ppr);

            $data = [
                'full_name' => $fullName,
                'cin' => $cin,
                'ppr' => $ppr,
                'grade' => $grade,
                'affectation' => $affectation,
                'fonction' => $fonction,
            ];

            if ($employee) {
                $employee->update($data);
                $this->updated++;
            } else {
                Employee::create($data);
                $this->created++;
            }
        }
    }

    private function buildFullName(?string $nom, ?string $prenom): string
    {
        $parts = [];

        if (!empty($nom)) {
            $parts[] = $nom;
        }

        if (!empty($prenom)) {
            $parts[] = $prenom;
        }

        return implode(' ', $parts);
    }

    private function normalizeValue(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function findExistingEmployee(string $fullName, ?string $cin, ?string $ppr): ?Employee
    {
        if (!empty($ppr)) {
            $employee = Employee::where('ppr', $ppr)->first();
            if ($employee) {
                return $employee;
            }
        }

        if (!empty($cin)) {
            $employee = Employee::where('cin', $cin)->first();
            if ($employee) {
                return $employee;
            }
        }

        // Fallback: full_name (only if both ppr and cin are missing)
        if (empty($ppr) && empty($cin)) {
            return Employee::where('full_name', $fullName)->first();
        }

        return null;
    }
}
