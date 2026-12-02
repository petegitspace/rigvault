<?php

namespace Tests\Feature;

use App\Models\Miner;
use App\Models\MinerPoolChange;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\Fortify;
use RuntimeException;
use Tests\TestCase;

class MinerManagementTest extends TestCase
{
    use RefreshDatabase;

    private const INITIAL_POOL = 'stratum+tcp://pool.example.test:3333';

    private const NEW_POOL = 'stratum+ssl://[2001:db8::10]:4444';

    public function test_signed_in_users_can_add_and_view_their_own_miners(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->addMiner($other, 'Other account rig');

        $this->get(route('miners.index'))->assertRedirect(route('login'));
        $this->actingAs($owner)->get(route('miners.create'))->assertOk();

        $response = $this->post(route('miners.store'), [
            'name' => 'Rack 1 Miner',
            'ip_address' => '192.0.2.15',
            'pool_url' => self::INITIAL_POOL,
            'worker_name' => 'operator.rig1',
            'user_id' => $other->id,
        ]);

        $miner = $owner->miners()->sole();
        $response->assertRedirect(route('miners.show', $miner));
        $this->assertSame('192.0.2.15', $miner->ip_address);
        $this->assertSame('operator.rig1', $miner->worker_name);
        $this->get(route('miners.index'))->assertOk()
            ->assertSee('Rack 1 Miner')
            ->assertDontSee('Other account rig');
        $this->get(route('miners.show', $miner))->assertOk()
            ->assertSee(self::INITIAL_POOL)
            ->assertSee('Enable two-factor authentication');
        $this->assertDatabaseEmpty('miner_pool_changes');
    }

    public function test_another_user_cannot_view_or_change_a_miner(): void
    {
        $miner = $this->addMiner(User::factory()->create());
        $this->actingAs($this->operatorWithTotp());

        $this->get(route('miners.show', $miner))->assertNotFound();
        $this->patchJson(route('miners.pool.update', $miner), ['pool_url' => self::NEW_POOL])->assertNotFound();

        $this->assertSame(self::INITIAL_POOL, $miner->refresh()->pool_url);
        $this->assertDatabaseEmpty('miner_pool_changes');
    }

    public function test_a_pool_change_updates_only_the_url_and_records_the_audit_entry(): void
    {
        $this->travelTo(now('UTC')->startOfSecond());
        $owner = $this->operatorWithTotp();
        $miner = $this->addMiner($owner);
        $url = route('miners.pool.update', $miner);

        $this->actingAs($owner)->withServerVariables(['REMOTE_ADDR' => '203.0.113.24']);
        $this->patch($url, [
            'pool_url' => self::NEW_POOL,
            'worker_name' => 'attempted overwrite',
            'user_id' => User::factory()->create()->id,
        ])->assertRedirect(route('miners.show', $miner));

        $this->assertSame(self::NEW_POOL, $miner->refresh()->pool_url);
        $this->assertSame($owner->id, $miner->user_id);
        $this->assertSame('operator.rig1', $miner->worker_name);
        $this->assertDatabaseHas('miner_pool_changes', [
            'miner_id' => $miner->id,
            'user_id' => $owner->id,
            'old_pool_url' => self::INITIAL_POOL,
            'new_pool_url' => self::NEW_POOL,
            'request_ip' => '203.0.113.24',
            'changed_at' => now('UTC')->toDateTimeString(),
        ]);

        $this->get(route('miners.show', $miner))->assertOk()
            ->assertSee('Pool change history')
            ->assertSee(self::INITIAL_POOL)
            ->assertSee(self::NEW_POOL)
            ->assertSee('203.0.113.24');

        $this->patch($url, ['pool_url' => self::NEW_POOL])->assertRedirect();
        $this->assertDatabaseCount('miner_pool_changes', 1);
    }

    public function test_pool_changes_require_confirmed_totp(): void
    {
        $owner = User::factory()->create();
        $miner = $this->addMiner($owner);
        $url = route('miners.pool.update', $miner);

        $this->actingAs($owner)->patchJson($url, ['pool_url' => self::NEW_POOL])->assertForbidden();
        $owner->forceFill(['two_factor_secret' => Fortify::currentEncrypter()->encrypt('pending-secret')])->save();
        $this->patchJson($url, ['pool_url' => self::NEW_POOL])->assertForbidden();

        $this->assertSame(self::INITIAL_POOL, $miner->refresh()->pool_url);
        $this->assertDatabaseEmpty('miner_pool_changes');
    }

    public function test_invalid_pool_urls_are_rejected_on_create_and_update(): void
    {
        $owner = $this->operatorWithTotp();
        $miner = $this->addMiner($owner);
        $this->actingAs($owner);

        $invalidUrls = [
            'https://pool.example.test:4444',
            'stratum+tcp://user:password@pool.example.test',
            'stratum+tcp://pool.example.test/worker',
            'stratum+tcp://pool.example.test?pool=1',
            'stratum+tcp://pool.example.test#main',
            'stratum+ssl://pool.example.test:0',
            'stratum+ssl://pool.example.test:65536',
            'stratum+ssl://:4444',
            'stratum+tcp://999.0.0.1',
            'stratum+tcp://[2001:db8:::1]:3333',
            'stratum+tcp://pool..example.test',
        ];

        foreach ($invalidUrls as $url) {
            $this->postJson(route('miners.store'), [
                'name' => 'Invalid miner',
                'ip_address' => '192.0.2.12',
                'pool_url' => $url,
                'worker_name' => 'operator.rig2',
            ])->assertUnprocessable()->assertJsonValidationErrors('pool_url');
        }

        $this->patchJson(route('miners.pool.update', $miner), [
            'pool_url' => 'stratum+ssl://pool.example.test:65536',
        ])->assertUnprocessable()->assertJsonValidationErrors('pool_url');

        $this->assertDatabaseCount('miners', 1);
        $this->assertSame(self::INITIAL_POOL, $miner->refresh()->pool_url);
        $this->assertDatabaseEmpty('miner_pool_changes');
    }

    public function test_pool_change_attempts_share_a_per_user_limit_across_miners(): void
    {
        $owner = $this->operatorWithTotp();
        $first = $this->addMiner($owner);
        $second = $this->addMiner($owner);
        $this->actingAs($owner);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->patchJson(route('miners.pool.update', $first), ['pool_url' => 'invalid'])->assertUnprocessable();
        }

        $this->patchJson(route('miners.pool.update', $second), ['pool_url' => self::NEW_POOL])->assertTooManyRequests();
        $this->assertSame(self::INITIAL_POOL, $second->refresh()->pool_url);
        $this->assertDatabaseEmpty('miner_pool_changes');
    }

    public function test_the_pool_update_rolls_back_if_the_audit_row_fails(): void
    {
        $owner = $this->operatorWithTotp();
        $miner = $this->addMiner($owner);

        MinerPoolChange::creating(static function (): never {
            throw new RuntimeException('Audit storage unavailable');
        });

        $this->withoutExceptionHandling();

        try {
            $this->actingAs($owner)->patch(route('miners.pool.update', $miner), ['pool_url' => self::NEW_POOL]);
            $this->fail('The audit write should fail.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Audit storage unavailable', $exception->getMessage());
        }

        $this->assertSame(self::INITIAL_POOL, $miner->refresh()->pool_url);
        $this->assertSame(0, $miner->pool_version);
        $this->assertDatabaseEmpty('miner_pool_changes');
    }

    public function test_a_concurrent_pool_version_is_not_overwritten_or_misaudited(): void
    {
        $owner = $this->operatorWithTotp();
        $miner = $this->addMiner($owner);
        $concurrentPool = 'stratum+tcp://other.example.test';
        $retrieved = false;

        Miner::retrieved(function (Miner $loadedMiner) use ($miner, $concurrentPool, &$retrieved): void {
            if ($retrieved || ! $loadedMiner->is($miner)) {
                return;
            }

            $retrieved = true;
            DB::table('miners')->where('id', $miner->id)->update([
                'pool_url' => $concurrentPool,
                'pool_version' => 1,
            ]);
        });

        $this->actingAs($owner)->patchJson(route('miners.pool.update', $miner), ['pool_url' => self::NEW_POOL])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('pool_url');

        $this->assertSame($concurrentPool, $miner->refresh()->pool_url);
        $this->assertDatabaseEmpty('miner_pool_changes');
    }

    private function addMiner(User $owner, string $name = 'Rack 1 Miner'): Miner
    {
        return $owner->miners()->create([
            'name' => $name,
            'ip_address' => '192.0.2.15',
            'pool_url' => self::INITIAL_POOL,
            'worker_name' => 'operator.rig1',
        ]);
    }

    private function operatorWithTotp(): User
    {
        $user = User::factory()->create();
        $user->forceFill([
            'two_factor_secret' => Fortify::currentEncrypter()->encrypt('confirmed-secret'),
            'two_factor_confirmed_at' => now(),
        ])->save();

        return $user;
    }
}
