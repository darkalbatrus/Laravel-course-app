<?php

namespace App\Http\Controllers;

use App\Models\Log;
use App\Models\User;
use App\Models\Course;
use Illuminate\Http\Request;
use App\Models\RegisteredCourse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;


class CourseController extends Controller
{
    public function ShowCourses(Request $request)
    {
        $courses = Course::all();
        if (!$courses) {
            return response()->json([
                'success' => true,
                'message' => 'هیچ دوره آموزشی وجود ندارد'
            ]);
        }

        $id = 1;
        foreach ($courses as $course) {
            $teacher = User::where('id', $course->teacher_id)->first();
            $result[] = [
                'id' => $id++,
                'title' => $course->title,
                'description' => $course->description,
                'price' => $course->price,
                'teacher' => $teacher->firstname . ' ' . $teacher->lastname,
                'cover_image' => $course->cover_image,
            ];
        }

        return response()->json([
            'success' => true,
            'count' => count($result),
            'result' => $result,
        ]);
    }

    public function StudentCourses()
    {
        $user = Auth::user();
        $registeredCourses = RegisteredCourse::where('user_email', $user->email)->get();

        if ($registeredCourses->count() === 0) {
            return response()->json([
                'success' => true,
                'message' => 'شما در هیچ دوره ای شرکت نکرده اید'
            ]);
        }

        $id = 1;
        foreach ($registeredCourses as $registeredCourse) {
            $course = Course::where('id', $registeredCourse->course_id)->first();
            if (!$course) {
                return response()->json([
                    'message' => false,
                    'count' => 'دوره ای یافت نشد'
                ]);
            }

            $teacher = User::where('id', $course->teacher_id)->first();

            if ($teacher && $teacher->role !== 'teacher') {
                $teacherName = 'استاد نامعتبر';
            } else if ($teacher) {
                $teacherName = $teacher->firstname . ' ' . $teacher->lastname;
            } else {
                $teacherName = 'استاد نامشخص';
            }

            $result[] = [
                'id' => $id++,
                'title' => $course->title,
                'description' => $course->description,
                'teacher' => $teacherName,
                'image' => $course->cover_image,
                'section_link' => route('student.section', ['course' => $course])
            ];
        }

        return response()->json([
            'success' => true,
            'count' => count($result),
            'result' => $result,
        ]);
    }

    public function teacherCourses(Request $request)
    {
        $courses = Course::where('teacher_id', $request->user()->id)->get();

        if ($courses->count() === 0) {
            return response()->json([
                'success' => true,
                'message' => 'هیچ دوره آموزشی وجود ندارد'
            ]);
        }

        $id = 1;
        foreach ($courses as $course) {
            $registeredStudents = RegisteredCourse::where('course_id', $course->id)->get();

            if ($registeredStudents->count() === 0) {
                $studentsList = 'دانشجویی در دوره شرکت نکرده!';
            } else {
                foreach ($registeredStudents as $registeredStudent) {
                    $student = User::where('email', $registeredStudent->user_email)->first();
                    $studentsList[] = [
                        'id' => $id++,
                        'name' => $student->firstname . ' ' . $student->lastname,
                        'email' => $student->email,
                        'remove_student' => route('student.unenroll', [
                            'course' => $course->id,
                            'student_email' => $student->email,
                        ]),
                    ];
                }
            }

            $id = 1;
            $result[] = [
                'id' => $id++,
                'title' => $course->title,
                'description' => $course->description,
                'price' => $course->price,
                'cover_image' => $course->cover_image,
                'edit_course' => route('edit.course', [
                    'course' => $course->id,
                ]),
                'delete_course' => route('delete.course', [
                    'course' => $course->id,
                ]),
                'course_link' => route('teacher.section', [
                    'course' => $course->id,
                ]),
                'students' => $studentsList
            ];
        }

        return response()->json([
            'success' => true,
            'count' => count($result),
            'result' => $result,
        ]);
    }

    public function Add(Request $request)
    {
        $request->validate([
            'title' => 'required|string|min:5|max:255',
            'description' => 'required|string|min:5|max:5000',
            'price' => 'required|min:0|max:99999',
            'cover_image' => 'nullable|image|mimes:jpeg,png,jpg',
        ]);

        $user = Auth::user();

        $data = $request->only(['title', 'description', 'price']);
        $data['teacher_id'] = $user->id;


        if ($request->hasFile('cover_image')) {
            $filename = time() . '_' . $request->file('cover_image')->getClientOriginalName();
            $request->file('cover_image')->storeAs('/images/courses', $filename);
            $data['cover_image'] = $filename;

            Log::createLog(
                'Add_Course',
                "کاربر برای ایجاد فصل کاور جدید آپلود کرد",
                [
                    'course_teacher' => $user->id,
                    'Cover' => $filename,
                ],
                $user->email
            );
        }

        $course = Course::create($data);

        if (!$course) {
            Log::createLog(
                'Add_Course',
                "کاربر موفق به ایجاد فصل جدید نشد",
                [
                    'course_teacher' => $user->id,
                    'Course' => $course,
                ],
                $user->email
            );

            return response()->json([
                'success' => false,
                'error' => 'ایجاد دوره ناموفق بود'
            ]);
        }
        Log::createLog(
            'Add_Course',
            "کاربر فصل جدید ایجاد کرد",
            [
                'course_teacher' => $user->id,
                'Course' => $course,
            ],
            $user->email
        );

        return response()->json([
            'success' => true,
            'message' => 'دوره با موفقیت ایجاد شد',
        ]);
    }

    public function Edit(Request $request, Course $course)
    {
        $user = Auth::user();

        if ($user->id !== $course->teacher_id) {
            Log::createLog(
                'Edit_Course',
                "کاربر دسترسی لازم برای ویرایش دوره را ندارد",
                [
                    'course_teacher' => $course->teacher_id,
                    'course_id' => $course->id,
                ],
                $user->email
            );

            return response()->json([
                'success' => false,
                'erorr' => 'شما اجازه دسترسی به این دوره را ندارید!'
            ]);
        }

        $request->validate([
            'title' => 'required|string|min:5|max:255',
            'description' => 'required|string|min:10|max:5000',
            'price' => 'required|numeric|min:0|max:9999',
            'cover_image' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        return DB::transaction(function () use ($request, $course, $user) {
            try {
                $data = $request->only(['title', 'description', 'price']);

                if ($request->hasFile('cover_image')) {
                    if ($course->cover_image) {
                        Log::createLog(
                            'Edit_Course',
                            'کاور دوره حذف شد',
                            [
                                'course_id' => $course->id,
                                'course_teacher' => $course->teacher_id,
                                'Cover' => $course->file_url
                            ],
                            $user->email
                        );

                        Storage::delete('/images/courses/' . $course->cover_image);
                        $data['cover_image'] = Null;
                    }
                    $filename = time() . '_' . $request->file('cover_image')->getClientOriginalName();
                    $request->file('cover_image')->storeAs('/images/courses', $filename);
                    $data['cover_image'] = $filename;

                    Log::createLog(
                        'Edit_Course',
                        'کاور جدید دوره آپلود شد',
                        [
                            'course_id' => $course->id,
                            'course_teacher' => $course->teacher_id,
                            'Cover' => $filename
                        ],
                        $user->email
                    );
                } else {
                    if ($course->cover_image) {
                        Log::createLog(
                            'Edit_Course',
                            'کاور دوره حذف شد',
                            [
                                'course_id' => $course->id,
                                'course_teacher' => $course->teacher_id,
                                'Cover' => $course->file_url
                            ],
                            $user->email
                        );

                        Storage::delete('/images/courses/' . $course->cover_image);
                        $data['cover_image'] = Null;
                    }
                }
                $oldCourse = $course;
                $course->update($data);

                Log::createLog(
                    'Edit_Course',
                    'دوره توسط کاربر ویرایش شد',
                    [
                        'course_id' => $course->id,
                        'course_teacher' => $course->teacher_id,
                        'OldCourse' => $oldCourse,
                        'NewCourse' => $course,
                    ],
                    $user->email
                );

                return response()->json([
                    'success' => true,
                    'message' => 'دوره با موفقیت آپدیت شد',
                ]);
            } catch (\Exception $e) {
                return response()->json([
                    'success' => false,
                    'error' => 'خطایی در ویرایش دوره رخ داده است. لطفاً مجدداً تلاش کنید.'
                ]);
            }
        });
    }

    public function Delete(Course $course)
    {
        $user = Auth::user();

        if ($user->id !== $course->teacher_id) {
            Log::createLog(
                'Delete_Course',
                "کاربر دسترسی لازم برای حذف کردن این دوره را ندارد",
                [
                    'course_id' => $course->id,
                    'course_teacher' => $user->id,
                    'Course' => $course,
                ],
                $user->email
            );

            return response()->json([
                'success' => false,
                'message' => 'شما دسترسی لازم را ندارید'
            ]);
        }

        if ($course->cover_image) {
            Log::createLog(
                'Delete_Course',
                "کاور دوره حذف شد",
                [
                    'course_id' => $course->id,
                    'course_teacher' => $course->teacher_id,
                    'Cover' => $course->cover_image
                ],
                $user->email
            );

            Storage::delete('/images/courses/' . $course->cover_image);
        }

        Log::createLog(
            'Delete_Course',
            "دوره حذف شد",
            [
                'course_id' => $course->id,
                'course_teacher' => $course->teacher_id,
                'Course' => $course
            ],
            $user->email
        );

        $course->delete();

        return response()->json([
            'success' => true,
            'message' => 'دوره با موفقیت پاک شد'
        ]);
    }
}
