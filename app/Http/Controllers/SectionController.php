<?php

namespace App\Http\Controllers;

use App\Models\Log;
use App\Models\Course;
use App\Models\Section;
use Illuminate\Http\Request;
use App\Models\RegisteredCourse;
use Illuminate\Support\Facades\Auth;

class SectionController extends Controller
{
    public function StudentSectiones(Course $course)
    {
        $user = Auth::user();
        $registeredCourse = RegisteredCourse::where([
            'user_email' => $user->email,
            'course_id' => $course->id
        ])->first();

        if (!$registeredCourse->id) {
            return response()->json([
                'success' => true,
                'message' => 'شما در این دوره شرکت نکرده اید'
            ]);
        }

        $sectiones = Section::where('course_id', $course->id)->get();

        if ($sectiones->count() === 0) {
            return response()->json([
                'success' => true,
                'message' => 'برای این دوره هیچ فصلی وجود ندارد'
            ]);
        }

        $id = 1;
        foreach ($sectiones as $section) {
            $result[] = [
                'id' => $id++,
                'title' => $section->title,
                'section_link' => route('student.section', [
                    'course' => $course,
                    'section' => $section,
                ])
            ];
        }

        return response()->json([
            'success' => true,
            'count' => count($result),
            'result' => $result,
        ]);
    }

    public function TeacherSections(Course $course, Section $section)
    {
        $user = Auth::user();

        if ($user->id !== $course->teacher_id) {
            return response()->json([
                'success' => false,
                'message' => 'شما اجازه دسترسی به این بخش را ندارید'
            ]);
        }

        $sectiones = Section::where('course_id', $course->id)->get();

        if ($sectiones->count() === 0) {
            return response()->json([
                'success' => true,
                'message' => 'برای این فصل هیچ دوره آموزشی وجود ندارد'
            ]);
        }

        $id = 1;
        foreach ($sectiones as $section) {
            $result[] = [
                'id' => $id++,
                'title' => $section->title,
                'section_link' => route('teacher.lesson', [
                    'course' => $course,
                    'section' => $section,
                ]),
                'edit_lesson' => route('edit.section', [
                    'course' => $course,
                    'section' => $section,
                ]),
                'delete_lesson' => route('delete.section', [
                    'course' => $course,
                    'section' => $section,
                ]),
                'lesson_link' => route('teacher.lesson', [
                    'course' => $course,
                    'section' => $section,
                ])
            ];
        }

        return response()->json([
            'success' => true,
            'count' => count($result),
            'result' => $result,
        ]);
    }

    public function Add(Request $request, Course $course)
    {
        $user = Auth::user();

        if ($user->id !== $course->teacher_id) {
            Log::createLog(
                'Add_Section',
                "کاربر دسترسی لازم برای ایجاد فصل جدید را ندارد",
                [
                    'course_id' => $course->id,
                    'course_teacher' => $course->teacher_id,
                ],
                $user->email
            );

            return response()->json([
                'success' => false,
                'message' => 'شما اجازه دسترسی به این بخش را ندارید'
            ]);
        }

        $request->validate([
            'title' => 'required|string|min:5|max:255',
        ]);

        $section = Section::create([
            'title' => $request->title,
            'course_id' => $course->id,
        ]);

        if (!$section) {
            Log::createLog(
                'Add_Section',
                "کاربر موفق به ایجاد فصل نشد",
                [
                    'course_id' => $course->id,
                    'course_teacher' => $course->teacher_id,
                ],
                $user->email
            );

            return response()->json([
                'success' => false,
                'message' => 'ساخت فصل با مشکل مواجه شده'
            ]);
        }

        Log::createLog(
            'Add_Section',
            "فصل جدید توسط کاربر ایجاد شد",
            [
                'course_id' => $course->id,
                'course_teacher' => $course->teacher_id,
                'Section' => $section,
            ],
            $user->email
        );

        return response()->json([
            'success' => true,
            'message' => 'فصل با موفقیت ایجاد شد'
        ]);
    }

    public function edit(Request $request, Course $course, Section $section)
    {
        $user = Auth::user();

        if ($user->id !== $course->teacher_id) {
            Log::createLog(
                'Edit_Section',
                "کاربر دسترسی لازم برای ویرایش فصل جدید را ندارد",
                [
                    'course_id' => $course->id,
                    'section_id' => $section->id,
                    'course_teacher' => $course->teacher_id,
                ],
                $user->email
            );

            return response()->json([
                'success' => false,
                'message' => 'شما اجازه دسترسی به این بخش را ندارید'
            ]);
        }

        $request->validate([
            'title' => 'required|string|min:5|max:255',
        ]);

        $oldSection = $section;
        $section->update([
            'title' => $request->title
        ]);

        Log::createLog(
            'Edit_Section',
            "فصل توسط کاربر ویرایش شد",
            [
                'course_id' => $course->id,
                'section_id' => $section->id,
                'course_teacher' => $course->teacher_id,
                'OldSection' => $oldSection,
                'NewSection' => $section,
            ],
            $user->email
        );

        return response()->json([
            'success' => true,
            'message' => 'فصل با موفقیت ویرایش شد',
        ]);
    }

    public function delete(Course $course, Section $section)
    {
        $user = Auth::user();

        if ($user->id !== $course->teacher_id) {
            Log::createLog(
                'Delete_Section',
                "کاربر دسترسی لازم برای ویرایش فصل جدید را ندارد",
                [
                    'course_id' => $course->id,
                    'section_id' => $section->id,
                    'course_teacher' => $course->teacher_id,
                ],
                $user->email
            );

            return response()->json([
                'success' => false,
                'message' => 'شما دسترسی لازم را ندارید'
            ]);
        }

        Log::createLog(
            'Delete_Section',
            "جلسه حذف شد",
            [
                'course_id' => $course->id,
                'section_id' => $section->id,
                'course_teacher' => $course->teacher_id,
                'Section' => $section
            ],
            $user->email
        );

        $section->delete();

        return response()->json([
            'success' => true,
            'message' => 'دوره با موفقیت پاک شد'
        ]);
    }
}
