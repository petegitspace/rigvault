<?php

namespace App\Http\Controllers;

use App\Rules\StratumPoolUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class MinerPoolController extends Controller
{
    public function update(Request $request, string $miner): RedirectResponse
    {
        $user = $request->user();
        $miner = $user->miners()->findOrFail($miner);

        Gate::authorize('updatePool', $miner);
        abort_unless($user->hasEnabledTwoFactorAuthentication(), 403, 'Enable two-factor authentication before changing a pool URL.');

        $poolUrl = $request->validate([
            'pool_url' => ['bail', 'required', 'string', 'max:255', new StratumPoolUrl],
        ])['pool_url'];

        if ($poolUrl === $miner->pool_url) {
            return to_route('miners.show', $miner)->with('status', 'The pool URL is already set to that value.');
        }

        $miner->getConnection()->transaction(function () use ($miner, $user, $poolUrl, $request): void {
            // Compare the version so the audited old URL is the value this request actually replaces.
            $updated = $user->miners()->whereKey($miner->getKey())
                ->where('pool_version', $miner->pool_version)
                ->update([
                    'pool_url' => $poolUrl,
                    'pool_version' => $miner->pool_version + 1,
                ]);

            if ($updated !== 1) {
                throw ValidationException::withMessages([
                    'pool_url' => 'The pool URL changed while this request was saving. Review the current URL and try again.',
                ])->redirectTo(route('miners.show', $miner));
            }

            $miner->poolChanges()->create([
                'user_id' => $user->getKey(),
                'old_pool_url' => $miner->pool_url,
                'new_pool_url' => $poolUrl,
                'request_ip' => $request->ip(),
                'changed_at' => now('UTC'),
            ]);
        }, attempts: 3);

        return to_route('miners.show', $miner)->with('status', 'Pool URL updated.');
    }
}
