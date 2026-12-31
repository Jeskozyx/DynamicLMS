<?php

use App\Http\Controllers\DevQuickLoginController;
use App\Http\Controllers\Media\UserAvatarController;
use App\Http\Controllers\Student\StudentPhotoController;
use App\Http\Controllers\Tutor\QuestionTemplateController;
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
use App\Livewire\Tutor\QuestionForm;
use App\Livewire\Tutor\RemedialQueue;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;

Route::get('/', function (): RedirectResponse {
    /** @var User|null $user */
    $user = auth()->user();

    if ($user === null) {
        return redirect()->route('login');
    }

    return redirect()->route($user->primaryRole()->homeRoute());
})->name('home');

Route::post('/dev/quick-login/{user}', DevQuickLoginController::class)->name('dev.quick-login');

Route::get('/media/avatar/{user}', UserAvatarController::class)
    ->middleware(['auth'])
    ->name('media.avatar');

Route::prefix('siswa')
    ->middleware(['auth', 'role:student'])
    ->name('student.')
    ->group(function (): void {
        Route::get('/', SkillMapOverview::class)->name('dashboard');
        Route::post('/foto', [StudentPhotoController::class, 'store'])->name('photo.store');
        Route::delete('/foto', [StudentPhotoController::class, 'destroy'])->name('photo.destroy');
        Route::get('/latihan/{skill}', AdaptivePracticePlayer::class)->name('practice');
        Route::get('/katalog-soal', QuizCatalog::class)->name('catalog');
    });

Route::get('/siswa/rapor/{session?}', ItemAnalysisReport::class)
    ->middleware(['auth', 'role:student|tutor|admin'])
    ->name('student.reports');

Route::prefix('tutor')
    ->middleware(['auth', 'role:tutor|admin'])
    ->name('tutor.')
    ->group(function (): void {
        Route::get('/', RemedialQueue::class)->name('dashboard');
        Route::get('/kelas', ClassDashboard::class)->name('classes');
        Route::get('/bank-soal', QuestionBankPreview::class)->name('questions');
        Route::get('/bank-soal/buat', QuestionForm::class)->name('questions.create');
        Route::get('/bank-soal/template', QuestionTemplateController::class)->name('questions.template');
        Route::get('/bank-soal/{question}/edit', QuestionForm::class)->name('questions.edit');
    });

Route::prefix('admin')
    ->middleware(['auth', 'role:admin'])
    ->name('admin.')
    ->group(function (): void {
        Route::get('/', SystemOverview::class)->name('dashboard');
        Route::get('/kelas', ClassroomDirectory::class)->name('classrooms');
        Route::get('/skill-map', SkillMapDirectory::class)->name('skill-map');
    });

Route::prefix('orang-tua')
    ->middleware(['auth', 'role:parent'])
    ->name('parent.')
    ->group(function (): void {
        Route::get('/', ChildProgressDashboard::class)->name('dashboard');
    });
