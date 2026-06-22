<?php
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------
| Public pages — no login needed
|--------------------------------------------------
*/
Route::get('/', fn() => view('welcome'))->name('home');
Route::get('/login', fn() => view('app'))->name('login');
Route::get('/register', fn() => view('app'))->name('register');

// Fallback to React SPA root for all other web requests
Route::fallback(fn() => view('app'));
