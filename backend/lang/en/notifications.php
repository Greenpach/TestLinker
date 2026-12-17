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
];
