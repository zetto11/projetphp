<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\ProfessorController;
use App\Http\Controllers\StudentController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? match (auth()->user()->role) { 'ADMIN'=>redirect()->route('admin.dashboard'),'ENSEIGNANT'=>redirect()->route('professor.dashboard'),'ETUDIANT'=>redirect()->route('student.dashboard'),default=>redirect()->route('login') } : redirect()->route('login'));
Route::middleware('guest')->group(function(){Route::get('/login',[AuthController::class,'create'])->name('login');Route::post('/login',[AuthController::class,'store'])->name('login.store');});
Route::post('/logout',[AuthController::class,'destroy'])->middleware('auth')->name('logout');
Route::put('/account/password',[AccountController::class,'password'])->middleware('auth')->name('account.password');
Route::middleware(['auth','role:ADMIN'])->prefix('admin')->name('admin.')->group(function(){
    Route::get('/',[AdminController::class,'dashboard'])->name('dashboard');
    Route::get('/{resource}',[AdminController::class,'resource'])->whereIn('resource',['students','teachers','users','departments','formations','filieres','modules','registrations','evaluations','grades','announcements'])->name('resource');
    Route::post('/students',[AdminController::class,'storeStudent'])->name('students.store');Route::post('/teachers',[AdminController::class,'storeTeacher'])->name('teachers.store');
    Route::put('/students/{student}',[AdminController::class,'updateStudent'])->name('students.update');Route::delete('/students/{student}',[AdminController::class,'destroyStudent'])->name('students.destroy');
    Route::put('/teachers/{teacher}',[AdminController::class,'updateTeacher'])->name('teachers.update');Route::delete('/teachers/{teacher}',[AdminController::class,'destroyTeacher'])->name('teachers.destroy');
    Route::post('/announcements',[AdminController::class,'storeAnnouncement'])->name('announcements.store');Route::put('/announcements/{announcement}',[AdminController::class,'updateAnnouncement'])->name('announcements.update');Route::delete('/announcements/{announcement}',[AdminController::class,'destroyAnnouncement'])->name('announcements.destroy');
});
Route::middleware(['auth','role:ENSEIGNANT'])->prefix('professor')->name('professor.')->group(function(){Route::get('/',[ProfessorController::class,'dashboard'])->name('dashboard');Route::get('/{page}',[ProfessorController::class,'page'])->whereIn('page',['modules','students','evaluations','grades','announcements','notifications','profile'])->name('page');Route::post('/grades',[ProfessorController::class,'saveGrade'])->name('grades.store');Route::post('/announcements/{announcement}/read',[ProfessorController::class,'markAnnouncementRead'])->name('announcements.read');});
Route::middleware(['auth','role:ETUDIANT'])->prefix('student')->name('student.')->group(function(){Route::get('/',[StudentController::class,'dashboard'])->name('dashboard');Route::get('/{page}',[StudentController::class,'page'])->whereIn('page',['modules','evaluations','grades','announcements','notifications','profile'])->name('page');Route::post('/announcements/{announcement}/read',[StudentController::class,'markAnnouncementRead'])->name('announcements.read');});
