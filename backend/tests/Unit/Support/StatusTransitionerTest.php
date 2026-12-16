<?php

namespace Tests\Unit\Support;

use App\Models\User;
use App\Support\StatusHistory\InvalidTransition;
use App\Support\StatusHistory\StatusHistory;
use App\Support\StatusHistory\StatusTransitioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class StatusTransitionerTest extends TestCase
{
    use RefreshDatabase;

    private const ALLOWED = [
        'active' => ['suspended', 'banned'],
        'suspended' => ['active', 'banned'],
    ];

    public function test_une_transition_autorisee_est_appliquee_et_historisee(): void
    {
        $admin = User::factory()->create();
        $member = User::factory()->create();

        (new StatusTransitioner)->transition($member, 'suspended', self::ALLOWED, $admin, 'Spam');

        $this->assertSame('suspended', $member->fresh()->status);
        $this->assertDatabaseHas('status_histories', [
            'entity_type' => 'user',
            'entity_id' => $member->id,
            'from_status' => 'active',
            'to_status' => 'suspended',
            'actor_id' => $admin->id,
            'reason' => 'Spam',
        ]);
    }

    public function test_une_transition_interdite_ne_change_rien(): void
    {
        $member = User::factory()->banned()->create();

        try {
            (new StatusTransitioner)->transition($member, 'active', self::ALLOWED, null);
            $this->fail('La transition aurait dû être refusée.');
        } catch (InvalidTransition) {
        }

        $this->assertSame('banned', $member->fresh()->status);
        $this->assertDatabaseCount('status_histories', 0);
    }

    public function test_l_historique_est_immuable(): void
    {
        $member = User::factory()->create();
        (new StatusTransitioner)->transition($member, 'suspended', self::ALLOWED, null);

        $this->expectException(LogicException::class);
        StatusHistory::first()->update(['reason' => 'modifié']);
    }
}
