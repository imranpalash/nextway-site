<?php
declare(strict_types=1);

/**
 * Everything the application form asks, in one place.
 * To add a question, add a field to a step below — no database change is needed,
 * because answers are stored together as JSON in applications.form_data.
 *
 * Field keys: name, label, type (text|email|tel|date|number|select|textarea|checkboxes|check|table),
 * required (needed before Submit), options, max (characters), hint, half (sits beside the next half field),
 * limit (checkboxes: most that can be ticked). Tables: rows (fixed row labels) or repeat (empty rows),
 * columns (fields), required_rows (row keys whose required columns must be filled).
 */

const OFFICES = ['Dhaka', 'Tangail', 'Sakhipur'];

const DESTINATIONS = ['Australia', 'Austria', 'Canada', 'China', 'Cyprus', 'Denmark', 'Finland', 'Germany', 'Hungary',
    'Ireland', 'Japan', 'Luxembourg', 'Malaysia', 'Malta', 'New Zealand', 'Russia', 'South Korea', 'Sweden',
    'Switzerland', 'United Kingdom', 'United States', 'Other / not sure'];

const STAGES = [
    'draft'          => ['Draft', 'You have not submitted your application yet.'],
    'submitted'      => ['Submitted', 'We have received your application. A counsellor will review it soon.'],
    'under_review'   => ['Under review', 'Your counsellor is reviewing your application and documents.'],
    'docs_needed'    => ['Documents needed', 'Your counsellor needs something from you. Please read their message and update your application or documents.'],
    'applied'        => ['Applied to university', 'Your application has been sent to the university.'],
    'offer'          => ['Offer received', 'You have an offer. Your counsellor will contact you about the next steps.'],
    'visa_filed'     => ['Visa filed', 'Your visa application has been filed.'],
    'visa_granted'   => ['Visa granted', 'Congratulations, your visa has been granted!'],
    'enrolled'       => ['Enrolled', 'You are enrolled. We wish you every success.'],
    'on_hold'        => ['On hold', 'Your application is on hold. Your counsellor will contact you.'],
    'closed'         => ['Closed', 'This application is closed.'],
];

/** Stages in which the student may edit the form and upload or remove documents. */
const STUDENT_EDITABLE_STAGES = ['draft', 'docs_needed'];
/** Stages in which the student may still upload extra documents (but not edit the form). */
const STUDENT_UPLOAD_STAGES = ['draft', 'submitted', 'under_review', 'docs_needed', 'applied', 'offer', 'visa_filed'];

const DOC_TYPES = [
    'passport'     => ['Passport (bio page)', true],
    'photo'        => ['Passport-size photo', true],
    'ssc'          => ['SSC certificate and mark sheet', true],
    'hsc'          => ['HSC certificate and mark sheet', true],
    'bachelor'     => ["Bachelor's certificate and transcript", false],
    'master'       => ["Master's certificate and transcript", false],
    'english'      => ['English test result (IELTS TRF or similar)', false],
    'cv'           => ['CV', false],
    'sop'          => ['Statement of purpose', false],
    'reference'    => ['Recommendation letters', false],
    'bank'         => ['Bank statement and sponsor documents', false],
    'nid'          => ['NID or birth certificate', true],
    'other'        => ['Other', false],
];

function stage_label(string $stage): string
{
    return STAGES[$stage][0] ?? ucfirst($stage);
}

function form_steps(): array
{
    $years = array_map('strval', range((int)date('Y'), (int)date('Y') - 40));
    $intakeYears = array_map('strval', range((int)date('Y'), (int)date('Y') + 3));
    $months = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    $eduCols = [
        ['name' => 'institution', 'label' => 'Institution', 'type' => 'text', 'required' => true, 'max' => 150],
        ['name' => 'board', 'label' => 'Board / university', 'type' => 'text', 'max' => 100],
        ['name' => 'subject', 'label' => 'Group / subject', 'type' => 'text', 'max' => 100],
        ['name' => 'year', 'label' => 'Passing year', 'type' => 'select', 'options' => $years, 'required' => true],
        ['name' => 'result', 'label' => 'GPA / CGPA', 'type' => 'text', 'required' => true, 'max' => 10],
        ['name' => 'scale', 'label' => 'Out of', 'type' => 'select', 'options' => ['5.00', '4.00', '10.00', 'Class/Division', 'Other']],
    ];

    return [
        'personal' => ['title' => 'Personal details', 'fields' => [
            ['name' => 'full_name', 'label' => 'Full name (as in passport)', 'type' => 'text', 'required' => true, 'max' => 100],
            ['name' => 'dob', 'label' => 'Date of birth', 'type' => 'date', 'required' => true, 'half' => true],
            ['name' => 'gender', 'label' => 'Gender', 'type' => 'select', 'options' => ['Female', 'Male', 'Prefer not to say'], 'required' => true, 'half' => true],
            ['name' => 'nationality', 'label' => 'Nationality', 'type' => 'text', 'required' => true, 'max' => 60, 'default' => 'Bangladeshi', 'half' => true],
            ['name' => 'marital_status', 'label' => 'Marital status', 'type' => 'select', 'options' => ['Single', 'Married', 'Other'], 'half' => true],
            ['name' => 'nid', 'label' => 'NID or birth certificate number', 'type' => 'text', 'required' => true, 'max' => 30],
        ]],
        'contact' => ['title' => 'Contact', 'fields' => [
            ['name' => 'mobile', 'label' => 'Mobile / WhatsApp', 'type' => 'tel', 'required' => true, 'max' => 30, 'half' => true],
            ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => true, 'max' => 120, 'half' => true],
            ['name' => 'present_address', 'label' => 'Present address', 'type' => 'textarea', 'required' => true, 'max' => 400],
            ['name' => 'permanent_address', 'label' => 'Permanent address', 'type' => 'textarea', 'max' => 400, 'hint' => 'Leave empty if it is the same as your present address.'],
            ['name' => 'office', 'label' => 'Nearest Nextway office', 'type' => 'select', 'options' => OFFICES, 'required' => true],
        ]],
        'passport' => ['title' => 'Passport', 'intro' => 'If you do not have a passport yet, leave this step empty and tell your counsellor.', 'fields' => [
            ['name' => 'passport_no', 'label' => 'Passport number', 'type' => 'text', 'max' => 20, 'half' => true],
            ['name' => 'passport_place', 'label' => 'Place of issue', 'type' => 'text', 'max' => 60, 'half' => true],
            ['name' => 'passport_issue', 'label' => 'Issue date', 'type' => 'date', 'half' => true],
            ['name' => 'passport_expiry', 'label' => 'Expiry date', 'type' => 'date', 'half' => true],
        ]],
        'family' => ['title' => 'Family and sponsor', 'fields' => [
            ['name' => 'father_name', 'label' => "Father's name", 'type' => 'text', 'required' => true, 'max' => 100, 'half' => true],
            ['name' => 'mother_name', 'label' => "Mother's name", 'type' => 'text', 'required' => true, 'max' => 100, 'half' => true],
            ['name' => 'funding', 'label' => 'Who will pay for your studies?', 'type' => 'select', 'options' => ['Myself', 'Parent', 'Other family member', 'Scholarship', 'Other'], 'required' => true],
            ['name' => 'sponsor_name', 'label' => "Sponsor's name", 'type' => 'text', 'max' => 100, 'half' => true],
            ['name' => 'sponsor_relation', 'label' => 'Relation to you', 'type' => 'text', 'max' => 60, 'half' => true],
            ['name' => 'sponsor_occupation', 'label' => "Sponsor's occupation", 'type' => 'text', 'max' => 100, 'half' => true],
            ['name' => 'sponsor_phone', 'label' => "Sponsor's phone", 'type' => 'tel', 'max' => 30, 'half' => true],
        ]],
        'emergency' => ['title' => 'Emergency contact', 'fields' => [
            ['name' => 'emergency_name', 'label' => 'Name', 'type' => 'text', 'required' => true, 'max' => 100],
            ['name' => 'emergency_relation', 'label' => 'Relation', 'type' => 'text', 'required' => true, 'max' => 60, 'half' => true],
            ['name' => 'emergency_phone', 'label' => 'Phone', 'type' => 'tel', 'required' => true, 'max' => 30, 'half' => true],
        ]],
        'education' => ['title' => 'Education', 'intro' => 'Fill in every qualification you have. SSC and HSC (or equivalent such as O/A levels or Dakhil/Alim) are required.', 'fields' => [
            ['name' => 'education', 'label' => 'Qualifications', 'type' => 'table', 'columns' => $eduCols,
                'rows' => ['ssc' => 'SSC / O level', 'hsc' => 'HSC / A level', 'diploma' => 'Diploma', 'bachelor' => "Bachelor's", 'master' => "Master's"],
                'required_rows' => ['ssc', 'hsc']],
        ]],
        'english' => ['title' => 'English test', 'fields' => [
            ['name' => 'english_test', 'label' => 'English test taken', 'type' => 'select', 'options' => ['IELTS Academic', 'IELTS General', 'PTE Academic', 'TOEFL iBT', 'Duolingo', 'Not taken yet'], 'required' => true],
            ['name' => 'english_overall', 'label' => 'Overall score', 'type' => 'text', 'max' => 10, 'half' => true],
            ['name' => 'english_date', 'label' => 'Test date', 'type' => 'date', 'half' => true],
            ['name' => 'english_bands', 'label' => 'Band scores', 'type' => 'text', 'max' => 80, 'hint' => 'For example: L 7.0, R 6.5, W 6.0, S 6.5'],
            ['name' => 'moi_english', 'label' => 'Was your last degree taught in English?', 'type' => 'select', 'options' => ['Yes', 'No', 'Not sure']],
        ]],
        'plan' => ['title' => 'Study plan', 'fields' => [
            ['name' => 'level', 'label' => 'Level you want to study', 'type' => 'select', 'options' => ['Foundation / Diploma', "Bachelor's", "Master's", 'PhD', 'Language course'], 'required' => true, 'half' => true],
            ['name' => 'subject', 'label' => 'Preferred subject', 'type' => 'text', 'required' => true, 'max' => 120, 'half' => true],
            ['name' => 'countries', 'label' => 'Preferred countries (up to 3)', 'type' => 'checkboxes', 'options' => DESTINATIONS, 'limit' => 3, 'required' => true],
            ['name' => 'universities', 'label' => 'Universities you are interested in (optional)', 'type' => 'textarea', 'max' => 500],
            ['name' => 'intake_month', 'label' => 'Intake month', 'type' => 'select', 'options' => $months, 'required' => true, 'half' => true],
            ['name' => 'intake_year', 'label' => 'Intake year', 'type' => 'select', 'options' => $intakeYears, 'required' => true, 'half' => true],
            ['name' => 'budget', 'label' => 'Yearly budget for tuition and living (BDT)', 'type' => 'select', 'options' => ['Under 10 lakh', '10–20 lakh', '20–35 lakh', '35–50 lakh', 'Over 50 lakh', 'Not sure'], 'required' => true],
        ]],
        'work' => ['title' => 'Work and study gap', 'intro' => 'Leave the rows empty if you have not worked.', 'fields' => [
            ['name' => 'work', 'label' => 'Work experience', 'type' => 'table', 'repeat' => 3, 'columns' => [
                ['name' => 'employer', 'label' => 'Employer', 'type' => 'text', 'max' => 120],
                ['name' => 'role', 'label' => 'Role', 'type' => 'text', 'max' => 80],
                ['name' => 'from', 'label' => 'From', 'type' => 'date'],
                ['name' => 'to', 'label' => 'To', 'type' => 'date', 'hint' => 'Empty if current'],
            ]],
            ['name' => 'gap_explanation', 'label' => 'If you have a gap in your studies, what did you do during it?', 'type' => 'textarea', 'max' => 1000],
        ]],
        'travel' => ['title' => 'Travel and visa history', 'fields' => [
            ['name' => 'countries_visited', 'label' => 'Countries you have visited', 'type' => 'textarea', 'max' => 500, 'hint' => 'Leave empty if none.'],
            ['name' => 'visa_refused', 'label' => 'Have you ever been refused a visa?', 'type' => 'select', 'options' => ['No', 'Yes'], 'required' => true],
            ['name' => 'refusal_details', 'label' => 'If yes: country, year and reason', 'type' => 'textarea', 'max' => 1000],
        ]],
        'declaration' => ['title' => 'Check and submit', 'fields' => [
            ['name' => 'declaration', 'label' => 'I confirm that the information in this application is true and complete.', 'type' => 'check', 'required' => true],
            ['name' => 'privacy', 'label' => 'I have read the privacy policy and agree that Nextway may use my information and documents to process my applications.', 'type' => 'check', 'required' => true],
        ]],
    ];
}

/** Clean posted values for one step, keeping only known fields. */
function clean_step(array $step, array $post): array
{
    $out = [];
    foreach ($step['fields'] as $f) {
        $raw = $post[$f['name']] ?? null;
        $out[$f['name']] = clean_field($f, $raw);
    }
    return $out;
}

function clean_field(array $f, $raw)
{
    switch ($f['type']) {
        case 'check':
            return !empty($raw) ? '1' : '';
        case 'checkboxes':
            $vals = is_array($raw) ? array_values(array_intersect($f['options'], array_map('strval', $raw))) : [];
            return array_slice($vals, 0, $f['limit'] ?? count($f['options']));
        case 'select':
            return is_string($raw) && in_array($raw, $f['options'], true) ? $raw : '';
        case 'date':
            return is_string($raw) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw) ? $raw : '';
        case 'table':
            $rows = [];
            $keys = isset($f['rows']) ? array_keys($f['rows']) : range(0, ($f['repeat'] ?? 1) - 1);
            foreach ($keys as $k) {
                $r = is_array($raw) && isset($raw[$k]) && is_array($raw[$k]) ? $raw[$k] : [];
                foreach ($f['columns'] as $col) $rows[$k][$col['name']] = clean_field($col, $r[$col['name']] ?? null);
            }
            return $rows;
        default:
            if (!is_string($raw)) return '';
            $v = trim($raw);
            if ($f['type'] !== 'textarea') $v = preg_replace('/\s+/u', ' ', $v);
            return mb_substr($v, 0, $f['max'] ?? 255);
    }
}

/** List of human-readable problems that block Submit. Empty list = ready. */
function missing_fields(array $data): array
{
    $missing = [];
    foreach (form_steps() as $key => $step) {
        foreach ($step['fields'] as $f) {
            $v = $data[$key][$f['name']] ?? null;
            if ($f['type'] === 'table') {
                foreach ($f['required_rows'] ?? [] as $rk) {
                    foreach ($f['columns'] as $col) {
                        if (!empty($col['required']) && empty($v[$rk][$col['name']])) {
                            $missing[$key][] = $f['rows'][$rk] . ': ' . $col['label'];
                        }
                    }
                }
            } elseif (!empty($f['required']) && ($v === null || $v === '' || $v === [])) {
                $missing[$key][] = $f['label'];
            }
        }
    }
    if (($data['travel']['visa_refused'] ?? '') === 'Yes' && trim($data['travel']['refusal_details'] ?? '') === '') {
        $missing['travel'][] = 'Visa refusal details';
    }
    return $missing;
}

/** Copy the fields counsellors filter on into their own columns. */
function summary_columns(array $data): array
{
    $plan = $data['plan'] ?? [];
    $intake = '';
    if (!empty($plan['intake_year']) && !empty($plan['intake_month'])) {
        $m = date_parse($plan['intake_month'])['month'] ?? 0;
        $intake = sprintf('%s-%02d', $plan['intake_year'], $m);
    }
    return [
        'level' => $plan['level'] ?? '',
        'countries' => implode(', ', $plan['countries'] ?? []),
        'intake' => $intake,
        'office' => $data['contact']['office'] ?? '',
    ];
}
