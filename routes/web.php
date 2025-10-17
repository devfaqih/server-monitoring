<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\AlertController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/project/{project}', [DashboardController::class, 'projectDetail'])->name('project.detail');
Route::get('/project/{project}/metrics-chart', [DashboardController::class, 'metricsChart'])->name('project.metrics.chart');

Route::resource('projects', ProjectController::class);
Route::resource('alerts', AlertController::class)->only(['index', 'show', 'update']);

Route::post('/alerts/{alert}/resolve', [AlertController::class, 'resolve'])->name('alerts.resolve');

Route::post('/projects/{project}/manual-monitoring', [ProjectController::class, 'runManualMonitoring'])
    ->name('projects.manual-monitoring'); 