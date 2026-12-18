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
    'testing' => [
        'console_added' => ['subject' => 'Added to the console for ":title"', 'body' => 'The developer says they added you to their testing console for ":title". The link will follow in your space.'],
        'link_sent' => ['subject' => 'Your test link for ":title" is available', 'body' => 'The developer shared the test link and instructions for ":title". For your safety, the link is only visible in your TestLinker space.'],
        'link_resent' => ['subject' => 'New test link for ":title"', 'body' => 'The developer replaced your test link for ":title". The new link is visible in your TestLinker space.'],
        'validated' => ['subject' => 'Participation validated for ":title"', 'body' => 'The developer validated your participation in the test of ":title". Thank you!'],
        'contested' => ['subject' => 'Participation contested for ":title"', 'body' => 'The developer contests your participation in the test of ":title".'],
        'clarification_requested' => ['subject' => 'The developer asks for details on ":title"', 'body' => 'The developer of ":title" would like more details about your test. Reply by sending a new report from your space.'],
        'report_replied' => ['subject' => 'Reply to your report for ":title"', 'body' => 'The developer handled your report on ":title".'],
        'dev_started' => ['subject' => 'A tester started ":title"', 'body' => ':username says they started testing ":title".'],
        'dev_report_submitted' => ['subject' => 'New report for ":title"', 'body' => ':username sent a report on ":title".'],
        'dev_inactive' => ['subject' => 'A tester has not started ":title"', 'body' => ':username has not declared starting the test of ":title" since the link was sent. Contact them, or free their spot if needed: the platform never does it for you.'],
        'dev_completed' => ['subject' => 'A tester finished ":title"', 'body' => ':username says they finished testing ":title". Validate or contest their participation.'],
        'action' => 'View my test',
    ],
    'reward' => [
        'paid_declared' => ['subject' => 'Payment declared for ":title"', 'body' => 'The developer declares they paid your reward for ":title". Confirm you received it, or contest it if you received nothing.'],
        'received' => ['subject' => 'Reward received for ":title"', 'body' => 'The tester confirms they received their reward for ":title".'],
        'contested' => ['subject' => 'Reward contested for ":title"', 'body' => 'The tester says they did not receive the reward for ":title". A dispute is open: give your side.'],
    ],
    'dispute' => [
        'opened' => ['subject' => 'Dispute opened for ":title"', 'body' => 'A dispute is open for ":title". Give your side.'],
        'responded' => ['subject' => 'Reply to the dispute for ":title"', 'body' => 'The other party replied to the dispute for ":title".'],
        'withdrawn' => ['subject' => 'Dispute withdrawn for ":title"', 'body' => 'The dispute for ":title" was withdrawn by its author.'],
        'resolved' => ['subject' => 'Dispute decided for ":title"', 'body' => 'A moderator decided the dispute for ":title".'],
    ],
    'subscription' => [
        'activated' => ['subject' => 'Your :plan subscription is active', 'body' => 'The payment provider confirmed your payment: your :plan subscription is active until :date.'],
        'expiring' => ['subject' => 'Your :plan subscription ends soon', 'body' => 'Your :plan subscription ends on :date. It does not renew automatically: pay for a new period to extend it.'],
        'expired' => ['subject' => 'Your :plan subscription has ended', 'body' => 'Your :plan subscription has ended. Your running campaigns continue; the free plan applies to new ones.'],
    ],
    'payment' => [
        'failed' => ['subject' => 'Payment not completed', 'body' => 'The payment provider did not confirm your payment for the :plan plan. No subscription was activated. You can try again.'],
    ],
    'billing' => [
        'action' => 'View my subscription',
    ],
    'account' => [
        'suspended' => ['subject' => 'Your account is suspended', 'body' => 'An administrator has suspended your TestLinker account. You cannot sign in while it is suspended.'],
        'banned' => ['subject' => 'Your account is banned', 'body' => 'An administrator has banned your TestLinker account. Your public campaigns are suspended.'],
        'reinstated' => ['subject' => 'Your account is reinstated', 'body' => 'Your TestLinker account is active again. You can sign in.'],
        'until' => 'Suspension ends on :date.',
        'reason' => 'Reason: :reason',
        'contact' => 'If you think this is a mistake, contact the TestLinker team.',
        'action' => 'Sign in',
    ],
];
