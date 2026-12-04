<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApiTokenRequest;
use App\Models\ApiToken;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ApiTokenController extends Controller
{
    public function index(): View
    {
        return view('admin.tokens.index', ['tokens' => ApiToken::with('user')->latest()->get()]);
    }

    public function store(ApiTokenRequest $request): RedirectResponse
    {
        $plain = bin2hex(random_bytes(32));

        $token = new ApiToken($request->validated());
        $token->user_id = $request->user()->id;
        $token->token_hash = ApiToken::hash($plain); // в БД только хеш
        $token->save();

        // показываем один раз (flash)
        return redirect()->route('admin.tokens.index')->with('new_token', $plain)->with('success', 'Токен создан.');
    }

    public function destroy(ApiToken $token): RedirectResponse
    {
        $token->revoked_at = now();
        $token->save();

        return back()->with('success', 'Токен отозван.');
    }
}
