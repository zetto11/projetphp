<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AccountController extends Controller
{
    public function password(Request $request): RedirectResponse
    {
        $data=$request->validate(['current_password'=>['required','current_password'],'password'=>['required','string','min:8','confirmed']]);
        $request->user()->forceFill(['mot_de_passe_hash'=>Hash::make($data['password'])])->save();
        return back()->with('status','Mot de passe modifié.');
    }
}
