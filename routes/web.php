<?php
use Illuminate\Support\Facades\Route;
use App\Livewire\Workspace;
use App\Http\Controllers\ExportController;

Route::redirect('/','/dashboard');
Route::get('/login',fn()=>redirect('/admin/login'))->name('login');
Route::middleware(['auth','can:manage-edt'])->group(function () {
    foreach (['dashboard','edt','assistant','imports','conflits'] as $page) {
        Route::get('/'.$page,Workspace::class)->defaults('page',$page)->name($page);
    }
    Route::get('/exports/excel',[ExportController::class,'excel'])->name('exports.excel');
    Route::get('/exports/pdf',[ExportController::class,'pdf'])->name('exports.pdf');
    Route::get('/donnees/cours',[ExportController::class,'index'])->name('courses.index');
});
