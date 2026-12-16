<?php

return [

    /*
    |----------------------------------------------------------------------
    | Similarity thresholds
    |----------------------------------------------------------------------
    | Above BLOCK a title cannot be submitted at all. Between WARN and BLOCK
    | the student is shown the collision and must justify it in the abstract.
    |
    | These are policy, not physics. A department with a very large archive
    | would raise them; a new department with fifty titles would lower them.
    | That is why they live in configuration and not in a constant.
    */
    'block_threshold' => (float) env('THESIS_BLOCK_THRESHOLD', 0.70),
    'warn_threshold' => (float) env('THESIS_WARN_THRESHOLD', 0.45),

    /*
    |----------------------------------------------------------------------
    | Student self-registration
    |----------------------------------------------------------------------
    | When the list is non-empty, only addresses on those domains may create
    | an account. Leave it empty on a demo machine; set it to the department
    | domain(s) in production. Comma-separated in the environment.
    */
    'registration' => [
        'allowed_email_domains' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('REGISTRATION_EMAIL_DOMAINS', '')),
        ))),
    ],

    /*
    | The algorithm used when a caller does not ask for a specific one.
    | Jaccard is the default because it is the easiest to explain to a
    | student: "the share of words the two titles have in common".
    */
    'default_algorithm' => 'jaccard',

    /*
    | How many archived proposals are pulled into memory for a live check.
    | The full archive is searched at submission time; this cap only applies
    | to the debounced typing check, which must stay under ~200 ms.
    */
    'candidate_limit' => 250,

    /*
    |----------------------------------------------------------------------
    | Stopwords
    |----------------------------------------------------------------------
    | Function words carry no subject meaning. The domain words below are
    | also removed because almost every capstone title contains them, which
    | would make every pair look artificially similar:
    |
    |   "Barangay Records System" and "Clinic Billing System" share
    |   "system" — but that says nothing about their subject.
    |
    | Removing them makes the score measure the part that actually differs.
    */
    'stopwords' => [
        'a', 'an', 'the', 'of', 'for', 'and', 'or', 'to', 'in', 'on', 'at',
        'by', 'with', 'from', 'into', 'via', 'as', 'is', 'are', 'be', 'its',
        'their', 'this', 'that', 'it',

        // domain-generic
        'system', 'systems', 'web', 'based', 'using', 'use', 'used',
        'development', 'develop', 'proposed', 'proposal', 'study', 'project',
        'capstone', 'thesis', 'application', 'applications', 'platform',
        'implementation', 'implement', 'design', 'designing',
    ],

    /*
    |----------------------------------------------------------------------
    | OpenAlex integration
    |----------------------------------------------------------------------
    | Free, no key. The mailto address is sent as a query parameter so their
    | API can contact us rather than block us if traffic looks abusive.
    */
    'openalex' => [
        'base_url' => env('OPENALEX_BASE_URL', 'https://api.openalex.org'),
        'mailto' => env('OPENALEX_MAILTO'),
        'timeout' => (int) env('OPENALEX_TIMEOUT', 8),
        'cache_ttl' => 60 * 60 * 24,   // one day; published works do not change hourly
        'per_page' => 5,
    ],

    /*
    | Off-site backup target. Every dump is written to the "backups" disk
    | (storage/app/backups) first, then copied to this disk when it is set.
    | Use any disk defined in config/filesystems.php, typically "s3".
    */
    'backup_disk' => env('BACKUP_DISK'),

    // How many local dumps to keep. The newest N stay; older files (and
    // stale "latest" copies) are removed so the disk cannot fill silently.
    'backup_retention' => (int) env('BACKUP_KEEP', 14),

    // Audit entries older than this are pruned weekly. A year covers a dispute
    // or an accreditation cycle without letting the table grow forever.
    'audit_retention_days' => (int) env('AUDIT_RETENTION_DAYS', 365),

    /*
    |----------------------------------------------------------------------
    | Faculty roles and degree eligibility
    |----------------------------------------------------------------------
    | A faculty member may hold several jobs at once: adviser, panel member,
    | panel chair, program head, coordinator, administrative staff. They live
    | in `faculty_roles`, not in a single column.
    |
    | Some of those jobs rest on subject expertise, so the person's degree has
    | to match the program they are being appointed to. Administrative staff
    | do not, which is why the exemption is data here rather than an `if` in
    | the middle of a service.
    |
    | The keyword lists are matched case-insensitively against degree_field.
    | All three CCS programs accept IT/CS/IS variants, so a Computer Science
    | graduate can still advise an IT capstone — the department hires across
    | the three, and refusing that would be a rule nobody follows.
    */
    'faculty' => [
        'roles_requiring_degree' => [
            'adviser',
            'panel_member',
            'panel_chair',
            'program_head',
            'coordinator',
        ],

        'degree_keywords' => [
            'BSIT' => [
                'information technology',
                'information tech',
                'computer science',
                'information systems',
                'computer engineering',
                'information and communications technology',
                'ict',
            ],
            'BSCS' => [
                'computer science',
                'information technology',
                'information systems',
                'computer engineering',
                'software engineering',
                'information and communications technology',
                'ict',
            ],
            'BSIS' => [
                'information systems',
                'information technology',
                'computer science',
                'computer engineering',
                'information management',
                'information and communications technology',
                'ict',
            ],
        ],
    ],

    /*
    | The mysqldump binary. On Windows the MySQL installer does not add its
    | bin directory to PATH, so the usual install location is the default
    | there; elsewhere the binary is expected to be on PATH.
    */
    'mysqldump_path' => env('MYSQLDUMP_PATH', PHP_OS_FAMILY === 'Windows'
        ? 'C:\\Program Files\\MySQL\\MySQL Server 8.0\\bin\\mysqldump.exe'
        : 'mysqldump'),

    /*
    | The mysql client binary, used by `db:restore`. Same platform default.
    */
    'mysql_client_path' => env('MYSQL_CLIENT_PATH', PHP_OS_FAMILY === 'Windows'
        ? 'C:\\Program Files\\MySQL\\MySQL Server 8.0\\bin\\mysql.exe'
        : 'mysql'),
];
