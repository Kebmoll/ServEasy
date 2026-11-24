<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function mostrarLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request) //validación
    {
        $credenciales = $request->validate([
            'usuario' => 'required',
            'password' => 'required',
        ]);

        //Auth::attempt() busca al usuario, compara el hash de la contraseña si coincide inicia sesión
        //true/false según el checkbox "Recordarme"
        if (!Auth::attempt($credenciales, false)) {
            return back()->withErrors(['usuario' => 'Usuario o contraseña incorrectos.'])->onlyInput('usuario');
        }

        if (!Auth::user()->activo) {
            Auth::logout();
            return back()->withErrors(['usuario' => 'Esta cuenta está desactivada.']);
        }

        //regenerar la sesión
        $request->session()->regenerate();

        //admin va al dashboard, técnico directo al calendario
        return Auth::user()->rol === 'admin' ? redirect('/dashboard') : redirect('/calendario');
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout(); //saca al usuario del guard
        $request->session()->invalidate(); //borra todos los datos de la sesión anterior
        $request->session()->regenerateToken(); //el token CSRF viejo ya no sirve

        return redirect('/login');
    }
}