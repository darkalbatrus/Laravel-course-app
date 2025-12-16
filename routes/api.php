<?php

use App\Models\Answer;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\VoteController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\LessonController;
use App\Http\Controllers\AnswersController;
use App\Http\Controllers\SectionController;
use App\Http\Controllers\QuestionsController;
use App\Http\Controllers\EnrollmentController;

//! Auth
Route::post('/signup', [AuthController::class, 'SignupForm']);
Route::post('/verification', [AuthController::class, 'SignupVerify']);
Route::post('/verification/resend', [AuthController::class, 'ResendVerifyCode'])->name('verification.resend');
Route::post('/login/form', [AuthController::class, 'LoginForm'])->name('loginForm');
Route::post('/courses', [CourseController::class, 'ShowCourses'])->name('show.courses');

//! Authorised Person
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/courses/{course}/sectiones/{section}/lessones/{lesson}/questions/{questions}/answers/{answers}/like', [VoteController::class, 'Like'])->name('like');
    Route::post('/courses/{course}/sectiones/{section}/lessones/{lesson}/questions/{questions}/answers/{answers}/dislike', [VoteController::class, 'DisLike'])->name('dislike');

    //! Student
    Route::middleware('auth:student')->group(function () {
        Route::group(['prefix' => '/student/courses'], function () {
            Route::post('/', [CourseController::class, 'StudentCourses'])->name('student.courses');;
            Route::post('/{course}/enroll', [EnrollmentController::class, 'Enroll'])->name('student.enroll');
            Route::post('/{course}/unenroll', [EnrollmentController::class, 'Unenroll'])->name('student.unenroll');;

            Route::group(['prefix' => '/{course}/sectiones'], function () {
                Route::post('/', [SectionController::class, 'StudentSectiones'])->name('student.section');
                Route::post('/{section}/lessones', [LessonController::class, 'StudentLessones'])->name('student.lesson');
                Route::group(['prefix' => '{section}/lessones/{lesson}'], function () {
                    Route::post('/', [LessonController::class, 'ShowLesson'])->name('student.lesson');
                    Route::post('/question/add', [QuestionsController::class, 'Add']);
                    Route::post('/questions/{questions}/edit', [QuestionsController::class, 'Edit']);
                    Route::post('/questions/{questions}/delete', [QuestionsController::class, 'Delete']);
                    Route::post('/questions/{questions}/answers/add', [AnswersController::class, 'Add']);
                    Route::post('/questions/{questions}/answers/{answers}/edit', [AnswersController::class, 'Edit']);
                    Route::post('/questions/{questions}/answers/{answers}/delete', [AnswersController::class, 'Delete']);
                });
            });
        });
    });

    //! Admin && Teacher
    Route::middleware('auth:admin,teacher')->group(function () {
        Route::group(['prefix' => '/teacher/courses'], function () {
            Route::post('/{course}/enroll', [EnrollmentController::class, 'TeacherEnroll'])->name('teacher.enroll');

            Route::post('/', [CourseController::class, 'TeacherCourses'])->name('teacher.course');
            Route::post('/add', [CourseController::class, 'Add'])->name('add.course');
            Route::post('/{course}/edit', [CourseController::class, 'Edit'])->name('edit.course');
            Route::post('/{course}/delete', [CourseController::class, 'Delete'])->name('delete.course');

            //! Sections
            Route::group(['prefix' => '/{course}/sectiones'], function () {
                Route::post('/', [SectionController::class, 'TeacherSections'])->name('teacher.section');
                Route::post('/add', [SectionController::class, 'Add'])->name('add.section');
                Route::post('/{section}/edit', [SectionController::class, 'Edit'])->name('edit.section');
                Route::post('/{section}/delete', [SectionController::class, 'Delete'])->name('delete.section');

                //! Lessons
                Route::group(['prefix' => '/{section}/lessones'], function () {
                    Route::post('/', [LessonController::class, 'TeacherLessones'])->name('teacher.lesson');
                    Route::post('/add', [LessonController::class, 'Add'])->name('add.lesson');
                    Route::post('/{lesson}/edit', [LessonController::class, 'Edit'])->name('edit.lesson');
                    Route::post('/{lesson}/delete', [LessonController::class, 'Delete'])->name('delete.lesson');
                });
            });
        });
    });
});
