<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'start')->middleware('throttle:60,1')->name('start');
