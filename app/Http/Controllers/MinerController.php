<?php

namespace App\Http\Controllers;

use App\Rules\StratumPoolUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MinerController extends Controller
{
    public function index(Request $request): View
    {
        return view('miners.index', [
            'miners' => $request->user()->miners()->latest('id')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('miners.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $fields = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'ip_address' => ['required', 'ip'],
            'pool_url' => ['bail', 'required', 'string', 'max:255', new StratumPoolUrl],
            'worker_name' => ['required', 'string', 'max:255'],
        ]);

        $miner = $request->user()->miners()->create($fields);

        return to_route('miners.show', $miner)->with('status', 'Miner added.');
    }

    public function show(Request $request, string $miner): View
    {
        $miner = $request->user()->miners()->findOrFail($miner);
        Gate::authorize('view', $miner);

        return view('miners.show', [
            'miner' => $miner,
            'poolChanges' => $miner->poolChanges()->latest('id')->paginate(15),
        ]);
    }
}
