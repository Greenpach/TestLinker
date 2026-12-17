<?php

return [
    'campaign' => [
        'approved' => ['subject' => 'Your campaign ":title" is published', 'body' => 'Moderation approved your campaign ":title". It is now visible in the catalogue.'],
        'changes_requested' => ['subject' => 'Changes requested for ":title"', 'body' => 'Moderation requests changes before publishing your campaign ":title". It is back to draft.'],
        'suspended' => ['subject' => 'Your campaign ":title" is suspended', 'body' => 'Moderation suspended your campaign ":title". It is no longer visible and does not accept applications.'],
        'reinstated' => ['subject' => 'Your campaign ":title" is reinstated', 'body' => 'Moderation reinstated your campaign ":title".'],
        'status_changed' => ['subject' => 'Status of ":title" changed', 'body' => 'The status of your campaign ":title" changed.'],
        'reason' => 'Reason: :reason',
        'action' => 'View my campaign',
    ],
    'candidacy' => [
        'selected' => ['subject' => 'You are selected for ":title"', 'body' => 'The developer selected you to test ":title". They will add you to their testing console, then share the link in your space.'],
        'rejected' => ['subject' => 'Your application to ":title"', 'body' => 'The developer did not accept your application to ":title".'],
        'deselected' => ['subject' => 'Selection cancelled for ":title"', 'body' => 'The developer cancelled your selection for ":title".'],
        'restored' => ['subject' => 'Application back on the waiting list for ":title"', 'body' => 'The developer reversed their decision: your application to ":title" is back on the waiting list, at its original place.'],
        'waitlisted' => ['subject' => 'Waiting list for ":title"', 'body' => 'All places for ":title" are taken: your application is on the waiting list.'],
        'action' => 'See my applications',
    ],
    'recruitment' => [
        'spot_freed' => ['subject' => 'A place is free in ":title"', 'body' => 'A selected tester withdrew from ":title". You can choose another candidate from the waiting list.'],
    ],
];
