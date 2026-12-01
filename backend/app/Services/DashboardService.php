<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Enums\StudentStatus;
use App\Models\Asset;
use App\Models\Classroom;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Ringkasan dashboard (hanya baca). Angka keuangan memakai FinanceReportService yang sama dengan halaman laporan,
 * sehingga dashboard dan laporan selalu sepakat.
 */
class DashboardService
{
    public function __construct(
        private readonly AcademicContext $context,
        private readonly FinanceReportService $finance,
    ) {}

    public function academic(): array
    {
        $year = $this->context->year();
        $semester = $this->context->semester();

        return [
            'year' => $year ? ['id' => $year->id, 'name' => $year->name] : null,
            'semester' => $semester ? ['id' => $semester->id, 'name' => $semester->name] : null,
        ];
    }

    public function overview(): array
    {
        $year = $this->context->year();
        $semester = $this->context->semester();
        $today = now()->toDateString();

        $units = Unit::orderBy('id')->get(['id', 'code', 'name', 'has_report_card']);
        $students = $year ? $this->activeStudentsByUnit($year->id) : [];
        $classrooms = $year
            ? Classroom::where('academic_year_id', $year->id)->selectRaw('unit_id, COUNT(*) as n')->groupBy('unit_id')->pluck('n', 'unit_id')->all()
            : [];
        $staff = $this->activeStaffByUnit($today);
        [$assetsByUnit, $assetsGeneral] = $this->activeAssets();
        $cards = $semester ? $this->reportCardCounts($semester->id) : [];

        $unitRows = [];
        $cardRows = [];
        foreach ($units as $unit) {
            $studentCount = (int) ($students[$unit->id] ?? 0);
            $unitRows[] = [
                'code' => $unit->code,
                'name' => $unit->name,
                'students' => $studentCount,
                'classrooms' => (int) ($classrooms[$unit->id] ?? 0),
                'staff' => (int) ($staff[$unit->id] ?? 0),
                'assets' => (int) ($assetsByUnit[$unit->id] ?? 0),
            ];

            if ($unit->has_report_card && $semester) {
                $draft = (int) ($cards[$unit->id]['draft'] ?? 0);
                $final = (int) ($cards[$unit->id]['final'] ?? 0);
                $cardRows[] = [
                    'unit' => $unit->code,
                    'students' => $studentCount,
                    'draft' => $draft,
                    'final' => $final,
                    'not_started' => max(0, $studentCount - $draft - $final),
                ];
            }
        }

        return [
            'units' => $unitRows,
            'assets_general' => $assetsGeneral,
            'report_cards' => $semester ? $cardRows : null,
            'finance' => $this->financeSnapshot($today),
        ];
    }

    /** Progres rapor untuk rombel yang diwalikan pengguna pada tahun ajaran aktif. */
    public function homerooms(User $user): array
    {
        $semester = $this->context->semester();
        $classrooms = $user->activeHomeroomClassrooms();
        if ($classrooms->isEmpty()) {
            return [];
        }

        $ids = $classrooms->pluck('id')->all();

        $students = DB::table('student_enrollments as se')
            ->join('students as s', 's.id', '=', 'se.student_id')
            ->whereNull('s.deleted_at')
            ->where('s.status', StudentStatus::Active->value)
            ->where('se.status', EnrollmentStatus::Active->value)
            ->whereIn('se.classroom_id', $ids)
            ->selectRaw('se.classroom_id as classroom_id, COUNT(DISTINCT se.student_id) as n')
            ->groupBy('se.classroom_id')
            ->pluck('n', 'classroom_id')
            ->all();

        $cards = [];
        if ($semester) {
            foreach (DB::table('report_cards as rc')
                ->join('student_enrollments as se', 'se.id', '=', 'rc.enrollment_id')
                ->where('rc.semester_id', $semester->id)
                ->whereIn('se.classroom_id', $ids)
                ->selectRaw('se.classroom_id as classroom_id, rc.status as status, COUNT(*) as n')
                ->groupBy('se.classroom_id', 'rc.status')
                ->get() as $row) {
                $cards[$row->classroom_id][$row->status] = (int) $row->n;
            }
        }

        return $classrooms->map(function ($classroom) use ($students, $cards, $semester) {
            $count = (int) ($students[$classroom->id] ?? 0);
            $draft = (int) ($cards[$classroom->id]['draft'] ?? 0);
            $final = (int) ($cards[$classroom->id]['final'] ?? 0);

            return [
                'id' => $classroom->id,
                'name' => $classroom->name,
                'unit' => $classroom->unit?->code,
                'has_report_card' => (bool) $classroom->unit?->has_report_card,
                'students' => $count,
                'draft' => $semester ? $draft : null,
                'final' => $semester ? $final : null,
                'not_started' => $semester ? max(0, $count - $draft - $final) : null,
            ];
        })->values()->all();
    }

    private function financeSnapshot(string $today): array
    {
        $from = now()->startOfMonth()->toDateString();
        $month = $this->finance->summary($from, $today, null)['total'];
        $daily = $this->finance->dailyPayments($today, null);

        try {
            $arrears = $this->finance->arrears(null, null, $today, false)['total'];
        } catch (ValidationException) {
            $arrears = null; // terlalu banyak tagihan terbuka untuk diringkas di dashboard; lihat halaman laporan
        }

        return [
            'period' => ['from' => $from, 'to' => $today],
            'student_payments' => $month['student_payments'],
            'other_income' => $month['other_income'],
            'total_income' => $month['total_income'],
            'expense' => $month['expense'],
            'balance' => $month['balance'],
            'arrears' => $arrears,
            'today' => ['date' => $today, 'count' => $daily['count'], 'total' => $daily['total']],
        ];
    }

    /** @return array<int, int> */
    private function activeStudentsByUnit(int $yearId): array
    {
        return DB::table('student_enrollments as se')
            ->join('classrooms as c', 'c.id', '=', 'se.classroom_id')
            ->join('students as s', 's.id', '=', 'se.student_id')
            ->whereNull('s.deleted_at')
            ->where('s.status', StudentStatus::Active->value)
            ->where('se.status', EnrollmentStatus::Active->value)
            ->where('se.academic_year_id', $yearId)
            ->selectRaw('c.unit_id as unit_id, COUNT(DISTINCT se.student_id) as n')
            ->groupBy('c.unit_id')
            ->pluck('n', 'unit_id')
            ->all();
    }

    /** @return array<int, int> */
    private function activeStaffByUnit(string $today): array
    {
        return DB::table('staff_unit_assignments as a')
            ->join('staff as st', 'st.id', '=', 'a.staff_id')
            ->whereNull('st.deleted_at')
            ->where('st.is_active', true)
            ->where(fn ($q) => $q->whereNull('a.start_date')->orWhereDate('a.start_date', '<=', $today))
            ->where(fn ($q) => $q->whereNull('a.end_date')->orWhereDate('a.end_date', '>=', $today))
            ->selectRaw('a.unit_id as unit_id, COUNT(DISTINCT a.staff_id) as n')
            ->groupBy('a.unit_id')
            ->pluck('n', 'unit_id')
            ->all();
    }

    /** @return array{0: array<int, int>, 1: int} jumlah aset aktif per unit dan yang tanpa unit (umum) */
    private function activeAssets(): array
    {
        $byUnit = [];
        $general = 0;
        foreach (Asset::where('status', 'active')->selectRaw('unit_id, COUNT(*) as n')->groupBy('unit_id')->get() as $row) {
            if ($row->unit_id === null) {
                $general = (int) $row->n;
            } else {
                $byUnit[(int) $row->unit_id] = (int) $row->n;
            }
        }

        return [$byUnit, $general];
    }

    /** @return array<int, array<string, int>> */
    private function reportCardCounts(int $semesterId): array
    {
        $out = [];
        foreach (DB::table('report_cards as rc')
            ->join('student_enrollments as se', 'se.id', '=', 'rc.enrollment_id')
            ->join('classrooms as c', 'c.id', '=', 'se.classroom_id')
            ->where('rc.semester_id', $semesterId)
            ->selectRaw('c.unit_id as unit_id, rc.status as status, COUNT(*) as n')
            ->groupBy('c.unit_id', 'rc.status')
            ->get() as $row) {
            $out[$row->unit_id][$row->status] = (int) $row->n;
        }

        return $out;
    }
}
