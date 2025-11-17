<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

Route::get('/', function () {
    return view('login');
});

Route::get('/login', function () {
    return view('login');
})->name('login');

Route::post('/login', function (Illuminate\Http\Request $request) {
    // Basic validation
    $request->validate([
        'email' => 'required|email',
        'password' => 'required',
    ]);

    // Attempt authentication
    if (Auth::attempt(['email' => $request->email, 'password' => $request->password])) {
        $request->session()->regenerate();
        
        // Redirect to Vue frontend dashboard
        return redirect('http://localhost:5173/dashboard');
    }

    return back()->withErrors([
        'email' => 'The provided credentials do not match our records.',
    ]);
})->name('login.post');

Route::get('/register', function () {
    return view('register');
})->name('register');

Route::get('/password/reset', function () {
    return view('password-reset');
})->name('password.request');

Route::get('/dashboard', function () {
    return view('dashboard');
})->name('dashboard');
