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

class AnswersController extends Controller
{
  public function Add(Request $request, Course $course, Section $section, Lesson $lesson, Questions $questions)
  {
    $user = Auth::user();
    $request->validate([
      'answer' => 'required|string|min:5|max:5000',
    ]);

    $answer = Answers::create([
      'question_id' => $questions->id,
      'user_email' => $user->email,
      'answer' => $request->answer,
    ]);

    if (!$answer) {
      Log::createLog(
        'Add_Answer',
        "ساخت پاسخ جدید توسط کاربر با مشکل مواجه شد",
        [
          'question_id' => $questions->id,
          'Answer' => $answer,
        ],
        $user->email
      );

      return response()->json([
        'success' => false,
        'message' => 'ساخت جواب با مشکل مواجه شده'
      ]);
    }

    Log::createLog(
      'Add_Answer',
      "پاسخ جدید توسط کاربر ایجاد شد",
      [
        'user' => $user->email,
        'question_id' => $questions->id,
        'Answer' => $answer,
      ],
      $user->email
    );

    return response()->json([
      'success' => true,
      'message' => 'جواب با موفقیت ایجاد شد'
    ]);
  }

  public function Edit(Request $request, Course $course, Section $section, Lesson $lesson, Questions $questions, Answers $answers)
  {
    $user = Auth::user();
    if ($user->email !== $answers->user_email) {
      Log::createLog(
        'Edit_Answer',
        "کاربر دسترسی لازم برای ویرایش کردن این پاسخ را ندارد",
        [
          'question_id' => $questions->id,
          'Answer' => $answers,
        ],
        $user->email
      );

      return response()->json([
        'success' => false,
        'message' => 'شما دسترسی لازم برای ویرایش این پاسخ را ندارید'
      ]);
    }

    $request->validate([
      'answer' => 'required|string|min:5|max:5000',
    ]);

    $oldAnswers = $request->answer;
    $answer = $answers->update([
      'answer' => $request->answer,
    ]);



    if (!$answer) {
      Log::createLog(
        'Edit_Answer',
        "ویرایش جواب توسط کاربر با مشکل مواجه شده",
        [
          'question_id' => $questions->id,
          'OldAnswer' => $oldAnswers,
          'NewAnswer' => $answer,
        ],
        $user->email
      );


      return response()->json([
        'success' => false,
        'message' => 'ویرایش جواب با مشکل مواجه شده'
      ]);
    }

    Log::createLog(
      'Edit_Answer',
      "ویرایش جواب توسط کاربر انجام شد",
      [
        'question_id' => $questions->id,
        'OldAnswer' => $oldAnswers,
        'NewAnswer' => $answer,
      ],
      $user->email
    );

    return response()->json([
      'success' => true,
      'message' => 'جواب با موفقیت ویرایش شد'
    ]);
  }

  public function Delete(Request $request, Course $course, Section $section, Lesson $lesson, Questions $questions, Answers $answers)
  {
    $user = Auth::user();

    if ($user->email !== $answers->user_email) {
      Log::createLog(
        'Delete_Answer',
        "کاربر دسترسی لازم برای حذف کردن این جواب را ندارد",
        [
          'lesson_id' => $lesson->id,
          'question_id' => $questions->id,
          'Answer' => $answers,
        ],
        $user->email
      );

      return response()->json([
        'success' => false,
        'message' => 'شما دسترسی لازم برای حذف کردن این جواب را ندارید'
      ]);
    }

    Log::createLog(
      'Delete_Answer',
      "جواب توسط کاربر پاک شد",
      [
        'lesson_id' => $lesson->id,
        'question_id' => $questions->id,
        'Answer' => $answers,
      ],
      $user->email
    );
    $answers->delete();

    return response()->json([
      'success' => true,
      'message' => 'جواب با موفقیت پاک شد'
    ]);
  }
}
