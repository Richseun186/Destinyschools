<?php

namespace App\Events;

use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Term;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ResultsPublished
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public SchoolClass $schoolClass,
        public AcademicSession $academicSession,
        public Term $term,
    ) {}
}
