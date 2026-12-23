<?php

namespace App\Http\Controllers;

use App\Models\ApiToken;
use Illuminate\Http\Request;

class ApiTokenController extends Controller
{
    public function index()
    {
        $tokens = ApiToken::orderByDesc('created_at')->paginate(15);

        return view('tokens.index', compact('tokens'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ]);

        ApiToken::create([
            'name' => $data['name'],
            'token' => ApiToken::generateToken(),
            'is_active' => true,
        ]);

        return redirect()->route('tokens.index')->with('success', 'Token créé.');
    }

    public function toggle(ApiToken $token)
    {
        $token->update(['is_active' => !$token->is_active]);

        return back()->with('success', $token->is_active ? 'Token activé.' : 'Token désactivé.');
    }

    public function regenerate(ApiToken $token)
    {
        $token->update(['token' => ApiToken::generateToken()]);

        return back()->with('success', 'Token régénéré. L\'ancien token est désormais invalide.');
    }

    public function destroy(ApiToken $token)
    {
        $token->delete();

        return redirect()->route('tokens.index')->with('success', 'Token supprimé.');
    }
}
