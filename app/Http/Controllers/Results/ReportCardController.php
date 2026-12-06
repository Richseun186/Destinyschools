<?php

namespace App\Http\Controllers\Results;

use App\Http\Controllers\Controller;
use App\Models\SchoolSetting;
use App\Models\SubjectResult;
use App\Models\TermResult;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class ReportCardController extends Controller
{
    public function download(TermResult $termResult): Response
    {
        $this->authorize('view', $termResult);

        $termResult->load(['student.schoolClass', 'schoolClass', 'term.academicSession']);

        $subjectResults = SubjectResult::query()
            ->where('student_id', $termResult->student_id)
            ->where('term_id', $termResult->term_id)
            ->with('subject')
            ->get();

        $pdf = Pdf::loadView('results.report-card', [
            'result' => $termResult,
            'subjectResults' => $subjectResults,
            'settings' => SchoolSetting::current(),
        ]);

        return $pdf->download("report-card-{$termResult->student_id}-{$termResult->term_id}.pdf");
    }
}
