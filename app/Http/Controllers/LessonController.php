<?php

namespace App\Http\Controllers;

use App\Models\Log;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Answers;
use App\Models\Section;
use App\Models\Questions;
use Illuminate\Http\Request;
use App\Models\RegisteredCourse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Console\Question\Question;

class LessonController extends Controller
{
    public function ShowLesson(Request $request, Course $course, Section $section, Lesson $lesson)
    {
        $user = Auth::user();

        if (!$lesson) {
            Log::createLog(
                'Show_Lessons',
                "کاربر آموزش را پیدا نکرد",
                [
                    'course_id' => $course->id,
                    'section_id' => $section->id,
                ],
                $user->email
            );

            return response()->json([
                'success' => true,
                'message' => 'آموزش یافت نشد'
            ]);
        } else {
            $questions = Questions::where('lesson_id', $lesson->id)->get();

            $lessonQuestions = [];
            foreach ($questions as $question) {
                $answers = Answers::where('question_id', $question->id)->get();
                $questionsAnswers = [];

                foreach ($answers as $answer) {
                    $questionsAnswers[] = [
                        [
                            'user_email' => $user->email,
                            'answer' => $answer->answer,
                            'like_count' => $answer->like_count,
                            'like_link' => route('like', [
                                'course' => $course,
                                'section' => $section,
                                'lesson' => $lesson,
                                'questions' => $question->id,
                                'answers' => $answer->id
                            ]),
                            'dislike_count' => $answer->dislike_count,
                            'dislike_link' => route('dislike', [
                                'course' => $course,
                                'section' => $section,
                                'lesson' => $lesson,
                                'questions' => $question->id,
                                'answers' => $answer->id
                            ]),
                        ]
                    ];
                };

                $lessonQuestions[] = [
                    'user_email' => $user->email,
                    'question' => $question->question,
                    'answers' => $questionsAnswers,
                ];
            }

            $result[] = [
                'title' => $lesson->title,
                'description' => $lesson->description,
                'video_rul' => $lesson->video_url,
                'file_url' => $lesson->file_url,
                'Q&A' => $lessonQuestions
            ];
        }

        return response()->json([
            'success' => true,
            'result' => $result,
        ]);
    }

    public function StudentLessones(Course $course, Section $section, Lesson $lesson, Questions $questions, Answers $answers)
    {
        $user = Auth::user();
        $registeredCourse = RegisteredCourse::where([
            'user_email' => $user->email,
            'course_id' => $course->id
        ])->first();

        if (!$registeredCourse->id) {
            Log::createLog(
                'Show_Lessons',
                "کاربر دسترسی به این دوره را ندارد",
                [
                    'course' => $registeredCourse->id,
                ],
                $user->email
            );

            return response()->json([
                'success' => true,
                'message' => 'شما در این دوره شرکت نکرده اید'
            ]);
        }

        $lessons = Lesson::where('section_id', $section->id)->get();
        if ($lessons->count() === 0) {
            return response()->json([
                'success' => true,
                'message' => 'برای این فصل هیچ آموزشی وجود ندارد'
            ]);
        }

        $id = 1;
        foreach ($lessons as $lesson) {
            $result[] = [
                'id' => $id++,
                'title' => $lesson->title,
                'description' => $lesson->description,
                'video_rul' => $lesson->video_url,
                'file_url' => $lesson->file_url,
                'lesson_link' => route('student.lesson', [
                    'course' => $course,
                    'section' => $section,
                    'lesson' => $lesson
                ])
            ];
        }

        return response()->json([
            'success' => true,
            'count' => count($result),
            'result' => $result,
        ]);
    }

    public function TeacherLessones(Request $request, Course $course, Section $section, Lesson $lesson)
    {
        $user = Auth::user();

        if ($user->id !== $course->teacher_id) {
            return response()->json([
                'success' => false,
                'message' => 'شما اجازه دسترسی به این بخش را ندارید'
            ]);
        }

        $lessons = Lesson::where('section_id', $section->id)->get();

        if ($lessons->count() === 0) {
            return response()->json([
                'success' => true,
                'message' => 'برای این دوره هیچ آموزشی وجود ندارد'
            ]);
        }


        $id = 1;
        foreach ($lessons as $lesson) {
            $result[] = [
                'id' => $id++,
                'title' => $lesson->title,
                'description' => $lesson->description,
                'video_rul' => $lesson->video_url,
                'file_url' => $lesson->file_url,
                'edit_lesson' => route('edit.lesson', [
                    'course' => $course,
                    'section' => $section,
                    'lesson' => $lesson
                ]),
                'delete_lesson' => route('delete.lesson', [
                    'course' => $course,
                    'section' => $section,
                    'lesson' => $lesson
                ]),
                'lesson_link' => route('student.lesson', [
                    'course' => $course,
                    'section' => $section,
                    'lesson' => $lesson
                ])
            ];
        }

        return response()->json([
            'success' => true,
            'count' => count($result),
            'result' => $result,
        ]);
    }

    public function Add(Request $request, Course $course, Section $section)
    {
        $user = Auth::user();

        if ($user->id !== $course->teacher_id) {
            Log::createLog(
                'Add_Lesson',
                "کاربر دسترسی لازم برای ایجاد جلسه جدید را ندارد",
                [
                    'course_id' => $course->id,
                    'section_id' => $section->id,
                    'course_teacher' => $course->teacher_id,
                ],
                $user->email
            );


            return response()->json([
                'success' => false,
                'message' => 'شما دسترسی لازم برای ایجاد جسله را ندارید'
            ]);
        }

        $request->validate([
            'title' => 'required|string|min:5|max:255',
            'description' => 'required|string|min:5|max:5000',
            // 'video' => 'required|mimes:mp4,mov,avi,webm',
            'file' => 'nullable|file|mimes:pdf,doc,docx,zip|max:10240',
        ]);

        $data = $request->only(['title', 'description', 'video_url']);
        $data['section_id'] = $section->id;

        if ($request->has('video')) {
            $videoName = time() . '_' . $request->file('video')->getClientOriginalName();
            $request->file('video')->storeAs('/video/lesson', $videoName);
            $data['video_url'] = $videoName;

            Log::createLog(
                'Add_Lesson',
                "کاربر برای ایجاد جلسه ویدیو جدید آپلود کرد",
                [
                    'course_teacher' => $course->teacher_id,
                    'lesson_id' => $course->id,
                    'Video' => $videoName
                ],
                $user->email
            );
        }

        if ($request->hasFile('file')) {
            $fileName = time() . '_' . $request->file('file')->getClientOriginalName();
            $request->file('file')->storeAs('/file/lesson', $fileName);
            $data['file_url'] = $fileName;

            Log::createLog(
                'Add_Lesson',
                "کاربر برای ایجاد جلسه فایل جدید آپلود کرد",
                [
                    'course_teacher' => $course->teacher_id,
                    'lesson_id' => $course->id,
                    'File' => $fileName
                ],
                $user->email
            );
        }

        $lesson = Lesson::create($data);

        if (!$lesson) {
            Log::createLog(
                'Add_Lesson',
                "کاربر موفق به ایجاد جلسه نشد",
                [
                    'course_id' => $course->id,
                    'section_id' => $section->id,
                ],
                $user->email
            );

            return response()->json([
                'success' => false,
                'error' => 'ایجاد آموزش ناموفق بود'
            ]);
        }
        Log::createLog(
            'Add_Lesson',
            "جلسه جدید توسط کاربر ایجاد شد",
            [
                'course_id' => $course->id,
                'section_id' => $section->id,
                'lesson_id' => $lesson->id,
                'Lesson' => $lesson,
            ],
            $user->email
        );

        return response()->json([
            'success' => true,
            'message' => 'آموزش با موفقیت ایجاد شد',
        ]);
    }

    public function Edit(Request $request, Course $course, Section $section, Lesson $lesson)
    {
        $user = Auth::user();

        if ($user->id !== $course->teacher_id) {
            Log::createLog(
                'Edit_Lesson',
                "کاربر دسترسی لازم برای ویرایش جلسه را ندارد",
                [
                    'lesson_id' => $lesson->id,
                    'course_teacher' => $course->teacher_id,
                ],
                $user->email
            );

            return response()->json([
                'success' => false,
                'message' => 'شما دسترسی لازم برای ویرایش جسله را ندارید'
            ]);
        }

        $request->validate([
            'title' => 'required|string|min:5|max:255',
            'description' => 'required|string|min:5|max:5000',
            // 'video' => 'required|mimes:mp4,mov,avi,webm',
            'file' => 'nullable|file|mimes:pdf,doc,docx,zip|max:10240',
        ]);
        return DB::transaction(function () use ($request, $course, $lesson, $user) {
            try {

                $data = $request->only(['title', 'description', 'video_url']);

                if ($request->hasFile('file')) {
                    if ($lesson->file_url) {
                        Log::createLog(
                            'Edit_Lesson',
                            "فایل جلسه حذف شد",
                            [
                                'course_teacher' => $course->teacher_id,
                                'lesson_id' => $course->id,
                                'File' => $lesson->file_url,
                            ],
                            $user->email
                        );

                        Storage::delete('/file/lesson/' . $lesson->file_url);
                    }
                    $fileName = time() . '_' . $request->file('file')->getClientOriginalName();
                    $request->file('file')->storeAs('/file/lesson', $fileName);
                    $data['file_url'] = $fileName;

                    Log::createLog(
                        'Edit_Lesson',
                        "کاربر برای ویرایش جلسه فایل جدید آپلود کرد",
                        [
                            'course_teacher' => $course->teacher_id,
                            'lesson_id' => $course->id,
                            'File' => $fileName
                        ],
                        $user->email
                    );
                } else {
                    if ($lesson->file_url) {
                        Log::createLog(
                            'Edit_Lesson',
                            "فایل جلسه حذف شد",
                            [
                                'course_teacher' => $course->teacher_id,
                                'lesson_id' => $course->id,
                                'File' => $lesson->file_url,
                            ],
                            $user->email
                        );
                        Storage::delete('/file/lesson/' . $lesson->file_url);
                        $data['file_url'] = Null;
                    }
                }

                if ($request->has('video')) {
                    if ($lesson->video_url) {
                        Log::createLog(
                            'Edit_Lesson',
                            "ویدیو جلسه حذف شد",
                            [
                                'course_teacher' => $course->teacher_id,
                                'lesson_id' => $course->id,
                                'Video' => $lesson->file_url,
                            ],
                            $user->email
                        );

                        Storage::delete('/video/lesson/' . $lesson->video_url);
                    }
                    $videoName = time() . '_' . $request->file('video')->getClientOriginalName();
                    $request->file('video')->storeAs('/video/lesson', $videoName);
                    $data['video_url'] = $videoName;

                    Log::createLog(
                        'Edit_Lesson',
                        "کاربر برای ویرایش جلسه ویدیو جدید آپلود کرد",
                        [
                            'course_teacher' => $course->teacher_id,
                            'lesson_id' => $course->id,
                            'Video' => $videoName
                        ],
                        $user->email
                    );
                } else {
                    if ($lesson->video_url) {
                        Storage::delete('/video/lesson/' . $lesson->video_url);
                        $data['video_url'] = Null;

                        Log::createLog(
                            'Edit_Lesson',
                            "ویدیو جلسه حذف شد",
                            [
                                'course_teacher' => $course->teacher_id,
                                'lesson_id' => $course->id,
                                'Video' => $lesson->file_url,
                            ],
                            $user->email
                        );
                    }
                }
                $oldLesson = $lesson;
                $lesson->update($data);

                Log::createLog(
                    'Edit_Lesson',
                    "جلسه توسط کاربر ویرایش شد",
                    [
                        'lesson_id' => $lesson->id,
                        'OldLesson' => $oldLesson,
                        'NewLesson' => $lesson,
                    ],
                    $user->email
                );

                return response()->json([
                    'success' => true,
                    'message' => 'آموزش با موفقیت ویرایش شد',
                ]);
            } catch (\Exception $e) {
                return response()->json([
                    'success' => false,
                    'error' => 'خطایی در ویرایش جلسه رخ داده است. لطفاً مجدداً تلاش کنید.'
                ]);
            }
        });
    }

    public function Delete(Course $course, Section $section, Lesson $lesson)
    {
        $user = Auth::user();

        if ($user->id !== $course->teacher_id) {
            Log::createLog(
                'Delete_Lesson',
                "کاربر دسترسی لازم برای حذف کردن این جواب را ندارد",
                [
                    'lesson_id' => $course->id,
                    'course_teacher' => $course->teacher_id,
                ],
                $user->email
            );

            return response()->json([
                'success' => false,
                'message' => 'شما دسترسی لازم برای ایجاد جسله را ندارید'
            ]);
        }

        if ($lesson->file_url) {
            Log::createLog(
                'Delete_Lesson',
                "فایل جلسه حذف شد",
                [
                    'course_teacher' => $course->teacher_id,
                    'lesson_id' => $lesson->id,
                    'File' => $lesson->file_url
                ],
                $user->email
            );

            Storage::delete('/file/lesson/' . $lesson->file_url);
        }
        if ($lesson->video_url) {
            Log::createLog(
                'Delete_Lesson',
                "ویدیو جلسه حذف شد",
                [
                    'course_teacher' => $course->teacher_id,
                    'lesson_id' => $lesson->id,
                    'Video' => $lesson->video_url
                ],
                $user->email
            );

            Storage::delete('/video/lesson/' . $lesson->video_url);
        }
        Log::createLog(
            'Delete_Lesson',
            "جلسه حذف شد",
            [
                'course_teacher' => $course->teacher_id,
                'lesson_id' => $lesson->id,
                'Lesson' => $lesson
            ],
            $user->email
        );

        $lesson->delete();

        return response()->json([
            'success' => true,
            'message' => 'آموزش با موفقیت پاک شد'
        ]);
    }
}
