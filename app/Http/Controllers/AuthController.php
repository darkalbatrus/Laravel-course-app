<?php

namespace App\Http\Controllers;

use App\Models\Log;
use App\Models\User;
use App\Models\Verify;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    public function SendVerifyCode($email)
    {
        $emailHash = md5($email);
        $verifyFind = Verify::find($emailHash);
        $verifyCode = rand(1000, 9999);

        if ($verifyFind && $verifyFind->expires_at > now()) {
            Log::createLog(
                'Send_Code',
                "کد به علت معتبر بودن کد قبلی ارسال نشد",
                [],
                $email
            );

            return false;
        }

        if ($verifyFind) {
            $verifyFind->update([
                'code' => $verifyCode,
                'expires_at' => now()->addSeconds(30)
            ]);

            Log::createLog(
                'Send_Code',
                "کد مجدد برای کاربر ایجاد شد",
                [],
                $email
            );
        } else {
            Verify::create([
                'id' => $emailHash,
                'code' => $verifyCode,
                'expires_at' => now()->addSeconds(30),
            ]);

            Log::createLog(
                'Send_Code',
                "کد جدید برای کاربر ایجاد شد",
                [],
                $email
            );
        }

        $mail = Mail::raw("کد تایید : $verifyCode", function ($message) use ($email) {
            $message->to($email);
            $message->subject('کد تأیید ایمیل');
        });

        Log::createLog(
            'Send_Code',
            "کد تایید از طریق ایمیل ارسال شد",
            [
                "Mail_Send" => $mail,
            ],
            $email
        );

        return true;
    }

    public function ResendVerifyCode(Request $request)
    {
        $request->validate([
            'email' => 'required|email|min:3|max:100',
        ]);

        $user = User::where('email', $request->email)->first();

        if ($user->register === 1) {
            return response()->json([
                'success' => false,
                'error' => 'کاربر قبلاً تایید شده است'
            ]);
        }

        if ($this->SendVerifyCode($request->email)) {
            return response()->json([
                'success' => true,
                'message' => 'کد تأیید جدید به ایمیل شما ارسال شد'
            ]);
        } else {
            return response()->json([
                'success' => false,
                'error' => 'کد قبلی هنوز معتبر است. لطفاً صبر کنید.'
            ]);
        }
    }

    public function SignupForm(Request $request)
    {
        $request->validate([
            'firstname' => 'required|min:3|max:200',
            'lastname' => 'required|min:3|max:200',
            'email' => 'required|email|min:3|max:100',
            'password' => 'required|min:5|max:100|confirmed',
            'phone' => 'required|min:11|max:11'
        ]);

        $user = User::where('email', $request->email)->first();

        if ($user && $user->register === 1) {
            Log::createLog(
                'Signup',
                "کاربر با ایمیل تکراری قصد ثبت نام داشته است",
                [
                    "Repeated_Email" => $request->email,
                ],
                $user->email
            );

            return response()->json([
                'success' => false,
                'error' => 'این ایمیل ثبت نام شده است'
            ]);
        }


        if ($user && $user->register === 0) {
            $this->SendVerifyCode($request->email);
        } else {
            $signupForm = User::create([
                'firstname' => $request->firstname,
                'lastname' => $request->lastname,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'phone' => $request->phone,
            ]);

            Log::createLog(
                'Signup',
                "اطلاعات ثبت نامی کاربر در دیتابیس ذخیره شد",
                [
                    "User_SignUp" => $signupForm,
                ],
                $user->email
            );
        }

        if (!$this->SendVerifyCode($request->email)) {
            return response()->json([
                'success' => false,
                'error' => 'اشکال در ارسال کد به کاربر'
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'کد تأیید به ایمیل شما ارسال شد',
        ]);
    }

    public function SignupVerify(Request $request)
    {
        $request->validate([
            'email' => 'required|email|min:3|max:100',
            'verification_code' => 'required|min:4|max:4',
        ]);

        $code = $request->verification_code;
        $email = $request->email;
        $emailHash = md5($email);

        $user = User::where('email', $email)->first();

        if ($user->register === 1) {
            return response()->json([
                'success' => false,
                'error' => 'کاربر قبلاً تایید شده است'
            ]);
        }

        $userVerify = Verify::where([
            'id' => $emailHash,
            'code' => $code
        ])->first();

        if (!$userVerify) {
            Log::createLog(
                'Signup',
                "کاربر کد تایید اشتباه وارد کرد",
                [],
                $user->email
            );

            return response()->json([
                'success' => false,
                'error' => 'کد تأیید نامعتبر است',
                'resend_link' => route('verification.resend', ['email' => $email])

            ]);
        }

        if ($userVerify->expires_at < now()) {
            return response()->json([
                'success' => false,
                'error' => 'کد منقضی شده است',
                'resend_link' => route('verification.resend', ['email' => $email])
            ]);
        }

        $user->update([
            'register' => 1,
            'email_verified_at' => now()
        ]);

        Log::createLog(
            'Signup',
            "کاربر ثبت نام خود را تکمیل کرد و کد تایید ثبت شد",
            [],
            $user->email
        );

        $userVerify->delete();
        $token = $user->createToken($user->email)->plainTextToken;

        Log::createLog(
            'Signup',
            "کاربر پس از تایید کد , وارد شد",
            [],
            $user->email
        );

        return response()->json([
            'success' => true,
            'message' => 'ایمیل با موفقیت تأیید شد',
            'token' => $token,
        ]);
    }

    public function LoginForm(Request $request)
    {
        $request->validate([
            'email' => 'required|email|min:3|max:100',
            'password' => 'required|min:5|max:100',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            Log::createLog(
                'Login',
                "کابر ایمیل اشتباهی وارد کرد",
                [],
                $user->email
            );

            return response()->json([
                'success' => false,
                'error' => 'ایمیل وارد شده یافت نشد'
            ]);
        }

        $existToken = $user->tokens()->firstWhere('name', $user->email);

        if ($existToken) {
            return response()->json([
                'success' => false,
                'error' => 'شما قبلاً وارد شده اید',
            ]);
        }

        if ($user->register === 0 || !$user->email_verified_at) {
            return response()->json([
                'success' => false,
                'error' => 'لطفاً ابتدا ایمیل خود را تأیید کنید.',
                'resend_link' => route('verification.resend', ['email' => $user->email])
            ]);
        }

        if (!Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'error' => 'رمز عبور وارد شده اشتباه است',
            ]);
        }

        $user->tokens()->delete();
        $token = $user->createToken($user->email)->plainTextToken;

        Log::createLog(
            'Login',
            "کاربر لاگین شد",
            [
                "token" => $token
            ],
            $user->email
        );

        return response()->json([
            'success' => true,
            'message' => 'شما با موفقیت وارد شدید',
            'token' => $token
        ]);
    }

    // public function logout(Request $request)
    // {
    //     if (!$request->header('auth_token')) {
    //         return response()->json([
    //             'success' => false,
    //             'error' => 'توکن احراز هویت ارائه نشده است'
    //         ]);
    //     }

    //     $accessToken = PersonalAccessToken::findToken($request->header('auth_token'));

    //     if (!$accessToken) {
    //         return response()->json([
    //             'success' => false,
    //             'error' => 'توکن نامعتبر است'
    //         ]);
    //     }

    //     $accessToken->delete();

    //     if (Auth::check()) {
    //         Auth::logout();
    //     }

    //     return response()->json([
    //         'success' => true,
    //         'message' => 'خروج موفقیت آمیز بود'
    //     ]);
    // }
}
