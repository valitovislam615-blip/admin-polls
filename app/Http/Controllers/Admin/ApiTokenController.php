<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApiTokenRequest;
use App\Models\ApiToken;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ApiTokenController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', ApiToken::class);

        $tokens = ApiToken::with('user')->orderByDesc('created_at')->get();

        return view('admin.tokens.index', compact('tokens'));
    }

    public function store(ApiTokenRequest $request): RedirectResponse
    {
        Gate::authorize('create', ApiToken::class);

        $plainToken = bin2hex(random_bytes(32));

        ApiToken::create([
            'user_id' => Auth::id(),
            'name' => trim($request->validated('name')),
            'token_hash' => hash('sha256', $plainToken),
        ]);

        return redirect()
            ->route('admin.tokens.index')
            ->with('success', 'API-токен создан.')
            ->with('plain_token', $plainToken);
    }

    public function revoke(ApiToken $token): RedirectResponse
    {
        Gate::authorize('revoke', $token);

        $token->update(['revoked_at' => now()]);

        return redirect()
            ->route('admin.tokens.index')
            ->with('success', 'API-токен отозван.');
    }
}
