<?php

use App\Enums\UserRole;
use App\Http\Controllers\DevRoleSwitchController;
use App\Livewire\Admin\ClassroomDirectory;
use App\Livewire\Admin\SkillMapDirectory;
use App\Livewire\Admin\SystemOverview;
use App\Livewire\Parent\ChildProgressDashboard;
use App\Livewire\Student\AdaptivePracticePlayer;
use App\Livewire\Student\ItemAnalysisReport;
use App\Livewire\Student\QuizCatalog;
use App\Livewire\Student\SkillMapOverview;
use App\Livewire\Tutor\ClassDashboard;
use App\Livewire\Tutor\QuestionBankPreview;
use App\Livewire\Tutor\RemedialQueue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;

Route::get('/', function (): RedirectResponse {
    $role = auth()->user()?->role ?? UserRole::Student;

    return redirect()->route($role->homeRoute());
})->name('home');

Route::post('/dev/switch-user', DevRoleSwitchController::class)->name('dev.switch-user');

Route::prefix('siswa')->name('student.')->group(function (): void {
    Route::get('/', SkillMapOverview::class)->name('dashboard');
    Route::get('/latihan/{skill}', AdaptivePracticePlayer::class)->name('practice');
    Route::get('/katalog-soal', QuizCatalog::class)->name('catalog');
    Route::get('/rapor/{session?}', ItemAnalysisReport::class)->name('reports');
});

Route::prefix('tutor')->name('tutor.')->group(function (): void {
    Route::get('/', RemedialQueue::class)->name('dashboard');
    Route::get('/kelas', ClassDashboard::class)->name('classes');
    Route::get('/bank-soal', QuestionBankPreview::class)->name('questions');
});

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/', SystemOverview::class)->name('dashboard');
    Route::get('/kelas', ClassroomDirectory::class)->name('classrooms');
    Route::get('/skill-map', SkillMapDirectory::class)->name('skill-map');
});

Route::prefix('orang-tua')->name('parent.')->group(function (): void {
    Route::get('/', ChildProgressDashboard::class)->name('dashboard');
});
