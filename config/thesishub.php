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

];
