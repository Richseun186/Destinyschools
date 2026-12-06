# Entity Relationship Diagram — Result Management System

## Overview

The schema is organised into four domains:

1. **Identity & Access** — `users`, `parent_student` (+ Spatie `roles`, `permissions`, `model_has_roles`).
2. **Academic Setup** — `school_settings`, `academic_sessions`, `terms`, `school_classes`, `subjects`, `class_subjects`.
3. **Students & Grading** — `students`, `grading_scales`, `assessment_components`, `student_promotions`.
4. **Scores & Results** — `scores`, `result_sheets`, `subject_results`, `term_results`.
5. **Infrastructure** — `activity_log` (Spatie), `notifications`, plus framework tables.

## ERD

```mermaid
erDiagram
    users ||--o{ parent_student : "guards"
    students ||--o{ parent_student : "has guardian"
    school_classes ||--o{ students : "enrols"
    users ||--o| students : "student login"

    academic_sessions ||--o{ terms : "has"
    academic_sessions ||--o{ class_subjects : "offers"
    school_classes ||--o{ class_subjects : "teaches"
    subjects ||--o{ class_subjects : "assigned"
    users ||--o{ class_subjects : "teacher of"

    academic_sessions ||--o{ scores : "in"
    terms ||--o{ scores : "in"
    school_classes ||--o{ scores : "in"
    students ||--o{ scores : "obtains"
    subjects ||--o{ scores : "for"
    assessment_components ||--o{ scores : "component of"

    school_classes ||--o{ result_sheets : "sheet for"
    subjects ||--o{ result_sheets : "sheet of"
    terms ||--o{ result_sheets : "sheet in"

    students ||--o{ subject_results : "has"
    subjects ||--o{ subject_results : "graded"
    terms ||--o{ subject_results : "in"

    students ||--o{ term_results : "has"
    terms ||--o{ term_results : "in"
    school_classes ||--o{ term_results : "ranked in"

    students ||--o{ student_promotions : "promoted"
    school_classes ||--o{ student_promotions : "from/to"

    users {
        bigint id PK
        string name
        string email UK
        string phone
        boolean is_active
    }
    students {
        bigint id PK
        bigint user_id FK
        bigint school_class_id FK
        string admission_number UK
        string first_name
        string last_name
        enum gender
        enum status
        datetime deleted_at "soft delete"
    }
    parent_student {
        bigint id PK
        bigint user_id FK
        bigint student_id FK
        string relationship
    }
    academic_sessions {
        bigint id PK
        string name UK
        date start_date
        date end_date
        boolean is_current
    }
    terms {
        bigint id PK
        bigint academic_session_id FK
        string name
        tinyint sequence
        boolean is_current
    }
    school_classes {
        bigint id PK
        string name
        string section
    }
    subjects {
        bigint id PK
        string name
        string code UK
        boolean is_core
    }
    class_subjects {
        bigint id PK
        bigint school_class_id FK
        bigint subject_id FK
        bigint teacher_id FK
    }
    grading_scales {
        bigint id PK
        decimal min_score
        decimal max_score
        string grade
        string remark
        decimal grade_point
    }
    assessment_components {
        bigint id PK
        string name UK
        decimal max_score
        smallint sort_order
        boolean is_exam
    }
    scores {
        bigint id PK
        bigint student_id FK
        bigint subject_id FK
        bigint school_class_id FK
        bigint academic_session_id FK
        bigint term_id FK
        bigint assessment_component_id FK
        decimal score
        decimal max_score
        bigint entered_by FK
    }
    result_sheets {
        bigint id PK
        bigint school_class_id FK
        bigint subject_id FK
        bigint academic_session_id FK
        bigint term_id FK
        bigint teacher_id FK
        enum status "draft|submitted|approved|published"
        timestamp submitted_at
        timestamp approved_at
        timestamp published_at
        timestamp unlocked_at
    }
    subject_results {
        bigint id PK
        bigint student_id FK
        bigint subject_id FK
        bigint term_id FK
        decimal total_score
        string grade
        decimal grade_point
        int subject_position
    }
    term_results {
        bigint id PK
        bigint student_id FK
        bigint school_class_id FK
        bigint academic_session_id FK
        bigint term_id FK
        decimal total_score
        decimal average
        string grade
        int class_position
        enum status
        text teacher_comment
        text principal_comment
    }
    student_promotions {
        bigint id PK
        bigint student_id FK
        bigint from_class_id FK
        bigint to_class_id FK
        bigint academic_session_id FK
    }
```

## Key constraints & indexes

| Table | Unique / Index | Purpose |
|---|---|---|
| `scores` | `UNIQUE(student_id, subject_id, term_id, assessment_component_id)` | One score per component per subject/term |
| `scores` | `INDEX(academic_session_id, term_id, school_class_id, subject_id)` | Fast ranking/aggregation scans |
| `result_sheets` | `UNIQUE(school_class_id, subject_id, term_id)` | One workflow sheet per class-subject-term |
| `subject_results` | `UNIQUE(student_id, subject_id, term_id)` | One graded subject row per term |
| `subject_results` | `INDEX(session, term, subject_id, subject_position)` | Subject-position ranking |
| `term_results` | `UNIQUE(student_id, academic_session_id, term_id)` | One overall result per term |
| `term_results` | `INDEX(session, term, school_class_id, class_position)` | Class-position ranking |
| `terms` | `UNIQUE(academic_session_id, name)`, `UNIQUE(academic_session_id, sequence)` | Ordered terms in a session |
| `class_subjects` | `UNIQUE(school_class_id, subject_id)` | No duplicate assignment |
| `students` | Soft deletes + `INDEX(school_class_id, status)` | Retain historical data |

## Lifecycle

- **Score entry**: rows in `scores`, keyed by class-subject-term via the sheet in `result_sheets`.
- **Workflow**: `result_sheets.status` moves `draft → submitted → approved → published`. Once `published`, rows are locked; only an admin may unlock (`unlocked_at`, `unlock_reason`) and every change is written to `activity_log`.
- **Computation**: `subject_results` (per subject grade + position) and `term_results` (overall total, average, class position, comments) are produced by service classes / queued jobs.
- **Annual/cumulative**: computed on the fly by aggregating `term_results` across terms of an `academic_session` — no extra table needed.
