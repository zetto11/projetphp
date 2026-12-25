<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(): View { return view('auth.login'); }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $credentials['actif'] = 1;

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Adresse e-mail ou mot de passe incorrect.'])->onlyInput('email');
        }

        $request->session()->regenerate();
        return match ($request->user()->role) {
            'ADMIN' => redirect()->route('admin.dashboard'),
            'ENSEIGNANT' => redirect()->route('professor.dashboard'),
            'ETUDIANT' => redirect()->route('student.dashboard'),
            default => tap(redirect()->route('login'), fn () => Auth::logout()),
        };
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
