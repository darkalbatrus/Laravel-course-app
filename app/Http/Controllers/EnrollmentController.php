<?php

namespace App\Http\Controllers;

use App\Models\Log;
use App\Models\Course;
use Illuminate\Http\Request;
use App\Models\RegisteredCourse;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Auth;

class EnrollmentController extends Controller
{
    public function Enroll(Request $request, Course $course)
    {
        $user = Auth::user();
        if (!$course) {
            return response()->json([
                'success' => false,
                'message' => 'دوره یافت نشد'
            ]);
        }

        $existEnrollment = RegisteredCourse::where([
            'user_email' => $user->email,
            'course_id' => $course->id
        ])->first();

        if ($existEnrollment) {
            Log::createLog(
                'Enroll',
                "کاربر قبلا در دوره شرکت کرده و قصد شرکت مجدد در دوره را داشته است",
                [
                    'course_id' => $course->id
                ],
                $user->email
            );

            return response()->json([
                'success' => true,
                'message' => 'شما قبلا در دوره شرکت کردید!',
            ]);
        }

        if ($course->price == 0) {
            RegisteredCourse::create([
                'user_email' => $user->email,
                'course_id' => $course->id,
            ]);

            Log::createLog(
                'Enroll',
                'کاربر در دوره ثبت نام کرد',
                [
                    'user_email' => $user->email,
                    'course_id' => $course->id,
                ],
                $user->email
            );

            return response()->json([
                'success' => true,
                'message' => 'شما با موفقیت ثبت نام شدید',
            ]);
        }

        Log::createLog(
            'Enroll',
            'به علت شرایط دوره کاربر در دوره نتوانست شرکت کند',
            [
                'user_email' => $user->email,
                'course_id' => $course->id,
            ],
            $user->email
        );

        return response()->json([
            'success' => false,
            'message' => 'در حال حاضر امکان خرید این دوره وجود ندارد',
        ]);
    }

    public function TeacherEnroll(Request $request, Course $course)
    {
        $user = Auth::user();
        if (!User::where(['email' => $request->email, 'register' => true, 'role' => 'student'])->first()) {
            Log::createLog(
                'Teacher_Enroll',
                'استاد به علت نبودن دانشجو نتوانست دانشجو رو به دوره اضافه کند',
                [
                    'course_id' => $course->id,
                ],
                $user->email,
            );

            return response()->json([
                'success' => false,
                'message' => 'کاربر یافت نشد'
            ]);
        }

        if (!$course) {
            return response()->json([
                'success' => false,
                'message' => 'دوره یافت نشد'
            ]);
        }


        $existEnrollment = RegisteredCourse::where([
            'user_email' => $request->email,
            'course_id' => $course->id
        ])->first();

        if ($existEnrollment) {
            Log::createLog(
                'Teacher_Enroll',
                'استاد به علت شرکت دانشجو در دوره نتوانست دانشجو رو به دوره اضافه کند',
                [
                    'course_id' => $course->id,
                ],
                $user->email,
            );

            return response()->json([
                'success' => true,
                'message' => 'داشنجو قبلا در دوره شرکت کرده است',
            ]);
        } else {
            Log::createLog(
                'Teacher_Enroll',
                'استاد داشنجو را به دوره اضافه کرد',
                [
                    'user_email' => $request->email,
                    'course_id' => $course->id,
                ],
                $user->email,
            );

            RegisteredCourse::create([
                'user_email' => $request->email,
                'course_id' => $course->id,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'دانشجو با موفقیت در دوره ثبت نام شد',
        ]);
    }

    public function Unenroll(Request $request, Course $course)
    {
        $user = $request->user();
        $enrollment = RegisteredCourse::where([
            'student_email' => $user->email,
            'course_id' => $course
        ])->first();

        if (!$enrollment) {
            return response()->json([
                'success' => false,
                'message' => 'شما اصلا در این دوره شرکت نکردید'
            ]);
        }

        Log::createLog(
            'Unenroll',
            'دانشجو از دوره حذف شد',
            [
                'user_email' => $request->email,
                'course_id' => $course->id,
            ],
            $user->email,
        );

        $enrollment->delete();

        return response()->json([
            'success' => true,
            'message' => 'دانشجو از دوره حذف شد',
        ]);
    }
}
