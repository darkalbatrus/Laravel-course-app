<?php

namespace App\Http\Controllers;

use App\Models\Log;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Answers;
use App\Models\Section;
use App\Models\Questions;
use App\Models\VoteStatus;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;

class VoteController extends Controller
{
    // public function CreateLog($key, $message, $data)
    // {
    //     Log::create([
    //         'key'     => $key,
    //         'message' => $message,
    //         'data'    => $data,
    //     ]);
    // }

    public function Like(Request $request, Course $course, Section $section, Lesson $lesson, Questions $questions, Answers $answers)
    {
        $user = Auth::user();

        $voteExist = VoteStatus::where([
            'user_email' => $user->email,
            'answer_id' => $answers->id
        ])->first();

        if ($voteExist) {
            if ($voteExist->vote === 0) {
                $answers->update(['dislike_count' => (($answers->dislike_count) - 1)]);

                Log::createLog(
                    'Add_Like',
                    "رای قبلی توسط کاربر حذف شد",
                    [
                        'user' => $user->email,
                        'answer_id' => $answers->id,
                        'Vote' => $voteExist,
                    ],
                    $user->email
                );

                $voteExist->delete();
            } elseif ($voteExist->vote === 1) {
                $answers->update(['like_count' => (($answers->like_count) - 1)]);

                Log::createLog(
                    'Add_Like',
                    "رای قبلی توسط کاربر حذف شد",
                    [
                        'user' => $user->email,
                        'answer_id' => $answers->id,
                        'Vote' => $voteExist,
                    ],
                    $user->email
                );

                $voteExist->delete();

                return response()->json([
                    'success' => true,
                    'message' => 'رای شما با موفقیت حذف شد'
                ]);
            }
        }

        $answers->update(['like_count' => (($answers->like_count) + 1)]);
        $vote = VoteStatus::create([
            'answer_id' => $answers->id,
            'user_email' => $user->email,
            'vote' => 1
        ]);

        Log::createLog(
            'Add_Like',
            "رای جدید توسط کاربر ایجاد شد",
            [
                'user' => $user->email,
                'answer_id' => $answers->id,
                'Vote' => $vote,
            ],
            $user->email
        );

        return response()->json([
            'success' => true,
            'message' => 'رای شما با موفقیت ثبت شد'
        ]);
    }

    public function DisLike(Request $request, Course $course, Section $section, Lesson $lesson, Questions $questions, Answers $answers)
    {
        $user = Auth::user();

        $voteExist = VoteStatus::where([
            'user_email' => $user->email,
            'answer_id' => $answers->id
        ])->first();

        if ($voteExist) {
            if ($voteExist->vote === 1) {
                $answers->update(['like_count' => (($answers->like_count) - 1)]);

                Log::createLog(
                    'Add_DisLike',
                    "رای قبلی توسط کاربر حذف شد",
                    [
                        'user' => $user->email,
                        'answer_id' => $answers->id,
                        'Vote' => $voteExist,
                    ],
                    $user->email
                );

                $voteExist->delete();
            } elseif ($voteExist->vote === 0) {
                $answers->update(['dislike_count' => (($answers->dislike_count) - 1)]);

                Log::createLog(
                    'Add_DisLike',
                    "رای قبلی توسط کاربر حذف شد",
                    [
                        'user' => $user->email,
                        'answer_id' => $answers->id,
                        'Vote' => $voteExist,
                    ],
                    $user->email
                );

                $voteExist->delete();

                return response()->json([
                    'success' => true,
                    'message' => 'رای شما با موفقیت حذف شد'
                ]);
            }
        }

        $answers->update(['dislike_count' => (($answers->dislike_count) + 1)]);
        $vote = VoteStatus::create([
            'answer_id' => $answers->id,
            'user_email' => $user->email,
            'vote' => 0
        ]);

        Log::createLog(
            'Add_DisLike',
            "رای جدید توسط کاربر ایجاد شد",
            [
                'user' => $user->email,
                'answer_id' => $answers->id,
                'Vote' => $vote,
            ],
            $user->email
        );

        return response()->json([
            'success' => true,
            'message' => 'رای شما با موفقیت ثبت شد'
        ]);
    }
}
