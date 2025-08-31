<?php

use App\Livewire\Search;
use Illuminate\Support\Facades\Route;

Route::get('/', function(){
    return view('Welcome');
});
Route::get('/search', Search::class);
