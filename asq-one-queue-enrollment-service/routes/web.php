<?php

use Illuminate\Support\Facades\Route;

Route::group([
    'prefix' => 'onequeue',
    'namespace' => 'App\Http\Controllers'
], function () {
    Route::get('', "OneQueueController@index");

    Route::group([
        'prefix' => 'student'
    ], function () {
        Route::get('', 'StudentController@index');
        Route::post('', 'StudentController@create');
        Route::get('{student}/next-step', 'StudentController@nextStep');
        Route::post('create-confirm', 'StudentController@createConfirm');
        Route::get('find-student', 'StudentController@findStudent');
        Route::get('find-by-enrollment-number', 'StudentController@findByEnrollmentNumber');
        Route::patch('continue-enrollment/{student}/{step}', 'StudentController@continueEnrollment');
        Route::patch('done-enrollment/{student}', 'StudentController@doneEnrollment');
    });
});
