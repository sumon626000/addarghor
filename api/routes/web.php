<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin/login');

Route::get('/admin/language/{locale}', function (string $locale) {
    abort_unless(in_array($locale, ['bn', 'en'], true), 404);

    session()->put('admin_locale', $locale);

    return redirect('/admin');
})->name('admin.locale');
