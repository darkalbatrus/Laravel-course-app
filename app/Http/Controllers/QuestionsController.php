<?php

namespace App\Http\Controllers;

use App\Models\Log;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Answers;
use App\Models\Section;
use App\Models\Questions;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;

class QuestionsController extends Controller
{
    public function checkAnswerAvailable($questionId)
    {
        $avaibleAnswer = Answers::Where('question_id', $questionId)->get();
        if ($avaibleAnswer->count() === 0) {
            return true;
        } else {
            return false;
        }
    }

    public function Add(Request $request, Course $course, Section $section, Lesson $lesson)
    {
        $user = Auth::user();
        $request->validate([
            'question' => 'required|string|min:5|max:5000',
        ]);

        $question = Questions::create([
            'lesson_id' => $lesson->id,
            'user_email' => $user->email,
            'question' => $request->question,
        ]);

        if (!$question) {
            Log::createLog(
                'Add_Question',
                'ساخت سوال با مشکل مواجه شده',
                [
                    'course_id' => $course->id,
                    'lesson_id' => $lesson->id,
                    'course_teacher' => $course->teacher_id,
                ],
                $user->email
            );
            return response()->json([
                'success' => false,
                'message' => 'ساخت سوال با مشکل مواجه شده'
            ]);
        }

        Log::createLog(
            'Add_Question',
            'کاربر سوال جدید را ایجاد کرد',
            [
                'course_id' => $course->id,
                'lesson_id' => $lesson->id,
                'course_teacher' => $course->teacher_id,
                'Question' => $question->question,
            ],
            $user->email
        );
        return response()->json([
            'success' => true,
            'message' => 'سوال با موفقیت ایجاد شد'
        ]);
    }

    public function Edit(Request $request, Course $course, Section $section, Lesson $lesson, Questions $question)
    {
        $user = Auth::user();
        if ($user->email !== $question->user_email) {
            Log::createLog(
                'Edit_Question',
                "کاربر دسترسی لازم برای ویرایش سوال را ندارد",
                [
                    'course_id' => $course->id,
                    'lesson_id' => $lesson->id,
                    'course_teacher' => $course->teacher_id,
                    'Question' => $question->question,
                ],
                $user->email
            );

            return response()->json([
                'success' => false,
                'message' => 'شما دسترسی لازم برای ویرایش سوال را ندارید'
            ]);
        }

        if (!$this->checkAnswerAvailable($question->id)) {
            Log::createLog(
                'Edit_Question',
                "کاربر نتوانست سوال را پاک کند چون جواب دارد",
                [
                    'course_id' => $course->id,
                    'lesson_id' => $lesson->id,
                    'course_teacher' => $course->teacher_id,
                    'Question' => $question->question,
                ],
                $user->email
            );

            return response()->json([
                'success' => false,
                'message' => 'شما نمیتوانید سوال که برای آن جواب داده شده است را ویرایش کنید'
            ]);
        }

        $request->validate([
            'question' => 'required|string|min:5|max:5000',
        ]);

        $oldQuestion = $question;
        $question = $question->update([
            'question' => $request->question,
        ]);

        if (!$question) {
            return response()->json([
                'success' => false,
                'message' => 'ویرایش سوال با مشکل مواجه شده'
            ]);
        }

        Log::createLog(
            'Edit_Question',
            "سوال توسط کاربر ویرایش شد",
            [
                'course_id' => $course->id,
                'lesson_id' => $lesson->id,
                'course_teacher' => $course->teacher_id,
                'OldQuestion' => $oldQuestion->question,
                'NewQuestion' => $question,
            ],
            $user->email
        );

        return response()->json([
            'success' => true,
            'message' => 'سوال با موفقیت ویرایش شد'
        ]);
    }

    public function Delete(Request $request, Course $course, Section $section, Lesson $lesson, Questions $question)
    {
        $user = Auth::user();

        if ($user->email !== $question->user_email) {
            Log::createLog(
                'Delete_Question',
                "کاربر دسترسی لازم برای ویرایش سوال را ندارد",
                [
                    'course_id' => $course->id,
                    'lesson_id' => $lesson->id,
                    'course_teacher' => $course->teacher_id,
                    'Question' => $question->question,
                ],
                $user->email
            );

            return response()->json([
                'success' => false,
                'message' => 'شما دسترسی لازم برای حذف سوال را ندارید'
            ]);
        }

        if (!$this->checkAnswerAvailable($question->id)) {
            Log::createLog(
                'Delete_Question',
                "کاربر نتوانست سوال را پاک کند چون جواب دارد",
                [
                    'course_id' => $course->id,
                    'lesson_id' => $lesson->id,
                    'course_teacher' => $course->teacher_id,
                    'Question' => $question->question,
                ],
                $user->email
            );

            return response()->json([
                'success' => false,
                'message' => 'شما نمیتوانید سوال که برای آن جواب داده شده است را حذف کنید'
            ]);
        }

        Log::createLog(
            'Delete_Question',
            'سوال با موفقیت پاک شد',
            [
                'course_id' => $course->id,
                'lesson_id' => $lesson->id,
                'course_teacher' => $course->teacher_id,
                'Question' => $question->question,
            ],
            $user->email
        );

        $question->delete();

        return response()->json([
            'success' => true,
            'message' => 'سوال با موفقیت پاک شد'
        ]);
    }
}
