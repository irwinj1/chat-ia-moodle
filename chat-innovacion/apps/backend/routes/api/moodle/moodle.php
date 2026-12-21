<?php

use App\Http\Controllers\Api\Moodle\MoodleGradeEvaluationController;
use App\Http\Controllers\Api\Moodle\MoodleConnectionController;
use App\Http\Controllers\Api\Moodle\MoodleCourseOperationController;
use Illuminate\Support\Facades\Route;

Route::get('moodle/instances', [MoodleConnectionController::class, 'instancias']);
Route::get('moodle/categories', [MoodleConnectionController::class, 'categorias']);
Route::get('moodle/courses', [MoodleConnectionController::class, 'cursos']);
Route::get('moodle/courses/{course}/contents', [MoodleConnectionController::class, 'contenidosCurso'])
    ->whereNumber('course');
Route::get('moodle/assignments', [MoodleConnectionController::class, 'asignaciones']);
Route::get('moodle/assignments/{assignment}/submissions', [MoodleConnectionController::class, 'entregas'])
    ->whereNumber('assignment');
Route::get('moodle/grade-evaluations', [MoodleGradeEvaluationController::class, 'index']);
Route::get('moodle/grade-evaluations/{evaluation}', [MoodleGradeEvaluationController::class, 'show'])
    ->whereNumber('evaluation');
Route::post('moodle/grade-evaluations', [MoodleGradeEvaluationController::class, 'store'])
    ->middleware('throttle:5,1');
Route::patch('moodle/grade-evaluations/{evaluation}', [MoodleGradeEvaluationController::class, 'update'])
    ->whereNumber('evaluation')
    ->middleware('throttle:20,1');
Route::patch('moodle/grade-evaluations/{evaluation}/review', [MoodleGradeEvaluationController::class, 'update'])
    ->whereNumber('evaluation')
    ->middleware('throttle:20,1');
Route::post('moodle/grade-evaluations/{evaluation}/approve', [MoodleGradeEvaluationController::class, 'approve'])
    ->whereNumber('evaluation')
    ->middleware('throttle:5,1');
Route::post('moodle/grade-evaluations/{evaluation}/reject', [MoodleGradeEvaluationController::class, 'reject'])
    ->whereNumber('evaluation')
    ->middleware('throttle:10,1');
Route::get('moodle/course-operations', [MoodleCourseOperationController::class, 'index']);
Route::post('moodle/course-operations', [MoodleCourseOperationController::class, 'store'])->middleware('throttle:10,1');
Route::post('moodle/course-operations/{operation}/approve', [MoodleCourseOperationController::class, 'approve'])
    ->whereNumber('operation')
    ->middleware('throttle:10,1');
Route::post('moodle/course-operations/{operation}/reject', [MoodleCourseOperationController::class, 'reject'])
    ->whereNumber('operation')
    ->middleware('throttle:10,1');

Route::prefix('moodle/connections')->group(function () {
    Route::get('/', [MoodleConnectionController::class, 'index']);
    Route::post('/', [MoodleConnectionController::class, 'store'])->middleware('throttle:10,1');
    Route::delete('{instanceKey}', [MoodleConnectionController::class, 'destroy'])
        ->where('instanceKey', '[A-Za-z0-9_-]+');
});
