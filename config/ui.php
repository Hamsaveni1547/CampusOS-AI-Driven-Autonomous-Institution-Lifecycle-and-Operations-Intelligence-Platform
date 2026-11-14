<?php

/*
| Status → badge tone. Tones: neutral, primary, success, warning, danger, info, muted.
| Every list and detail page uses <x-ui.status-badge :status="..."/>, which reads this map.
*/

return [

    'status_tones' => [
        // workflow (one meaning, one colour everywhere): not started → in progress → waiting on someone → done / refused
        'draft' => 'neutral',
        'open' => 'info',
        'requested' => 'info',
        'in_progress' => 'info',
        'submitted' => 'info',
        'under_review' => 'info',
        'registration_open' => 'info',
        'pending_approval' => 'warning',
        'correction_requested' => 'warning',
        'offered' => 'warning',
        'due' => 'warning',
        'overdue' => 'danger',
        'approved' => 'success',
        'verified' => 'success',
        'eligible' => 'success',
        'offer_accepted' => 'success',
        'admitted' => 'success',
        'resolved' => 'success',
        'published' => 'success',
        'finalised' => 'success',
        'issued' => 'success',
        'returned' => 'success',
        'present' => 'success',
        'valid' => 'success',
        'sealed' => 'primary',
        'results_processed' => 'primary',
        'results_verified' => 'primary',
        'registration_closed' => 'muted',
        'rejected' => 'danger',
        'ineligible' => 'danger',
        'absent' => 'danger',
        'withdrawn' => 'muted',
        'under_repair' => 'warning',
        'available' => 'success',
        'booked' => 'info',

        // risk and learning levels
        'high' => 'danger',
        'medium' => 'warning',
        'low' => 'info',
        'none' => 'success',
        'strong' => 'success',
        'on_track' => 'info',
        'needs_work' => 'danger',
        'not_assessed' => 'neutral',

        // accounts & memberships
        'active' => 'success',
        'invited' => 'info',
        'pending_verification' => 'warning',
        'inactive' => 'neutral',
        'locked' => 'danger',
        'suspended' => 'danger',
        'revoked' => 'neutral',
        'expired' => 'muted',
        'scheduled' => 'info',
        // periods
        'planned' => 'info',
        'closed' => 'muted',
        'current' => 'primary',
        // staff
        'on_leave' => 'warning',
        'resigned' => 'neutral',
        'retired' => 'neutral',
        'terminated' => 'danger',
        // batches
        'graduated' => 'primary',
        'discontinued' => 'neutral',
        // imports & jobs
        'pending' => 'neutral',
        'validating' => 'info',
        'validated' => 'success',
        'invalid' => 'danger',
        'processing' => 'info',
        'completed' => 'success',
        'completed_with_errors' => 'warning',
        'failed' => 'danger',
        'cancelled' => 'neutral',
        // notifications & health
        'sent' => 'success',
        'ok' => 'success',
        'warn' => 'warning',
        'degraded' => 'warning',
        'fail' => 'danger',
        // security severities
        'info' => 'info',
        'warning' => 'warning',
        'critical' => 'danger',
    ],

];
