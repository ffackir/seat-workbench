<?php
return [
    'corporation_check_seconds' => 300,
    'shared_work' => env('WORKBENCH_SHARED_WORK', true),
    // Intel is off until an administrator selects the alliance authority.
    'intel_alliance_id' => (int) env('WORKBENCH_INTEL_ALLIANCE_ID', 0),
    'intel_corporation_id' => (int) env('WORKBENCH_INTEL_CORPORATION_ID', 0),
    'minimum_standing' => 5.0,
    'affiliation_max_age_hours' => 24,
    'contacts_max_age_hours' => 24,
    'max_rows' => 10000,
];
