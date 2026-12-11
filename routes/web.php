<?php

use App\Http\Controllers\AcademicDocumentPdfController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Centralized Single Sign-On login entry and legacy panel login redirects.
Route::redirect('/login', '/gate/login')->name('login');
Route::redirect('/admin/login', '/gate/login');
Route::redirect('/lecturer/login', '/gate/login');
Route::redirect('/student/login', '/gate/login');
Route::redirect('/admission/login', '/gate/login');

Route::middleware(['auth'])->prefix('documents')->name('documents.')->group(function (): void {
    Route::get('/study-plan/{studyPlan}/pdf', [AcademicDocumentPdfController::class, 'studyPlan'])
        ->name('krs.pdf');
    Route::get('/grade-report/{student}/{period}/pdf', [AcademicDocumentPdfController::class, 'gradeReport'])
        ->name('khs.pdf');
    Route::get('/transcript/{student}/pdf', [AcademicDocumentPdfController::class, 'transcript'])
        ->name('transcript.pdf');
    Route::get('/exam-card/{student}/{period}/pdf', [AcademicDocumentPdfController::class, 'examCard'])
        ->name('exam-card.pdf');
});
