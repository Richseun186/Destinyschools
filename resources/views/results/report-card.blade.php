<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Report Card</title>
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 12px; color: #1f2937; margin: 0; padding: 24px; }
        .header { text-align: center; border-bottom: 2px solid #4f46e5; padding-bottom: 12px; margin-bottom: 16px; }
        .header img { height: 60px; margin-bottom: 6px; }
        .header h1 { font-size: 20px; margin: 0; color: #4f46e5; }
        .header p { margin: 2px 0; font-size: 11px; color: #4b5563; }
        .grid { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .grid td { padding: 4px 8px; border: 1px solid #e5e7eb; }
        .grid .label { background: #f9fafb; font-weight: bold; width: 22%; }
        table.marks { width: 100%; border-collapse: collapse; }
        table.marks th, table.marks td { border: 1px solid #d1d5db; padding: 6px 8px; text-align: left; }
        table.marks thead th { background: #eef2ff; color: #3730a3; font-size: 11px; text-transform: uppercase; }
        table.marks tfoot td { font-weight: bold; background: #f9fafb; }
        .section-title { font-size: 13px; font-weight: bold; color: #374151; margin: 16px 0 6px; }
        .comment { border: 1px solid #e5e7eb; padding: 8px 10px; margin-bottom: 8px; min-height: 34px; }
        .muted { color: #6b7280; }
        .footer { margin-top: 24px; font-size: 10px; color: #9ca3af; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        @php
            // Embed the logo as a data URI so DomPDF renders it regardless of the
            // storage disk (local disk locally, object storage on ephemeral hosts).
            $logoData = null;
            if ($settings->logo_path) {
                $logoDisk = \Illuminate\Support\Facades\Storage::disk(config('filesystems.default'));
                if ($logoDisk->exists($settings->logo_path)) {
                    $extension = strtolower(pathinfo($settings->logo_path, PATHINFO_EXTENSION));
                    $logoData = 'data:image/'.($extension === 'jpg' ? 'jpeg' : $extension)
                        .';base64,'.base64_encode($logoDisk->get($settings->logo_path));
                }
            }
        @endphp
        @if ($logoData)
            <img src="{{ $logoData }}" alt="Logo">
        @endif
        <h1>{{ $settings->name }}</h1>
        @if ($settings->motto)<p>{{ $settings->motto }}</p>@endif
        <p>
            @if ($settings->address){{ $settings->address }} · @endif
            @if ($settings->phone){{ $settings->phone }} · @endif
            @if ($settings->email){{ $settings->email }}@endif
        </p>
        <p><strong>TERMINAL REPORT CARD</strong></p>
    </div>

    <table class="grid">
        <tr>
            <td class="label">Student</td>
            <td>{{ $result->student?->full_name }}</td>
            <td class="label">Admission No</td>
            <td>{{ $result->student?->admission_number }}</td>
        </tr>
        <tr>
            <td class="label">Class</td>
            <td>{{ $result->schoolClass?->display_name }}</td>
            <td class="label">Session / Term</td>
            <td>{{ $result->term?->academicSession?->name }} · {{ $result->term?->name }}</td>
        </tr>
        <tr>
            <td class="label">Average</td>
            <td>{{ number_format((float) $result->average, 2) }}%</td>
            <td class="label">Position</td>
            <td>{{ $result->class_position ?? '—' }}{{ $result->class_size ? ' of '.$result->class_size : '' }}</td>
        </tr>
    </table>

    <table class="marks">
        <thead>
            <tr>
                <th>Subject</th>
                <th>Score</th>
                <th>Obtainable</th>
                <th>Grade</th>
                <th>Remark</th>
                <th>Position</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($subjectResults as $row)
                <tr>
                    <td>{{ $row->subject?->name }}</td>
                    <td>{{ number_format((float) $row->total_score, 2) }}</td>
                    <td>{{ number_format((float) $row->obtainable, 2) }}</td>
                    <td>{{ $row->grade ?? '—' }}</td>
                    <td>{{ $row->remark ?? '—' }}</td>
                    <td>{{ $row->subject_position ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">No subject results recorded.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td>Total</td>
                <td>{{ number_format((float) $result->total_score, 2) }}</td>
                <td>{{ number_format((float) $result->total_obtainable, 2) }}</td>
                <td>{{ $result->grade ?? '—' }}</td>
                <td colspan="2"></td>
            </tr>
        </tfoot>
    </table>

    <div class="section-title">Teacher's Comment</div>
    <div class="comment">{{ $result->teacher_comment ?: '—' }}</div>

    <div class="section-title">Principal's Comment</div>
    <div class="comment">{{ $result->principal_comment ?: '—' }}</div>

    <table class="grid" style="margin-top:16px;">
        <tr>
            <td class="label">Principal</td>
            <td>{{ $settings->principal_name ?: '________________' }}</td>
            <td class="label">Date</td>
            <td>{{ optional($result->published_at)->format('d M, Y') ?? now()->format('d M, Y') }}</td>
        </tr>
    </table>

    <div class="footer">Generated by {{ config('app.name') }} on {{ now()->format('d M, Y H:i') }}</div>
</body>
</html>
