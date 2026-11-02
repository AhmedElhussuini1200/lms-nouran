<?php

namespace App\Http\Controllers\Dashboard\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Validation\ValidationException;

class AdminAuthController extends Controller
{
    public function __construct()
    {
        $this->middleware('guest:admin')->except('logout');
    }

    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);
        if (Auth::guard('admin')->attempt($credentials, $request->has('remember_me'))) {
            $request->session()->regenerate();
            $user = Auth::guard('admin')->user();

            // Check if blocked
            if ($user->is_blocked) {
                Auth::guard('admin')->logout();

                throw ValidationException::withMessages([
                    'email' => [__('Your account has been banned by the administration')],
                ]);
            }

            // توجيه حسب نوع المستخدم (admin / teacher / student / parent)
            switch ($user->type) {
                case 'admin':
                    $redirectTo = route('admin.index');
                    break;
                case 'teacher':
                case 'student':
                case 'parent':
                    // الكل يروح على /admin و DashboardService يختار الـ view حسب النوع
                    $redirectTo = route('admin.index');
                    break;
                default:
                    Auth::guard('admin')->logout();

                    throw ValidationException::withMessages([
                        'email' => [__('Your account type is not allowed to login')],
                    ]);
            }

            return response()->json(['url' => $redirectTo]);
        }

        throw ValidationException::withMessages([
            'password' => __('بيانات الدخول غير صحيحة'),
        ]);
    }

    public function logout(Request $request)
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('admin.login-form');
    }

    // ------------------ Password Reset (admin guard) ------------------

    public function showLinkRequestForm()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLinkEmail(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $status = Password::broker('admins')->sendResetLink(
            $request->only('email')
        );

        // نفس الرد لو الإيميل مش موجود عشان محدش يكتشف الحسابات
        return in_array($status, [Password::RESET_LINK_SENT, Password::INVALID_USER])
            ? back()->with('success', __('تم إرسال رابط الاستعادة — تحقق من بريدك'))
            : back()->withErrors(['email' => __($status)]);
    }

    public function showResetForm(string $token)
    {
        return view('auth.reset-password', ['token' => $token]);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email|exists:admins,email',
            'password' => 'required|min:8|confirmed',
        ]);

        $status = Password::broker('admins')->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('admin.login-form')->with('success', __('تم تغيير كلمة المرور — سجل الدخول'))
            : back()->withErrors(['email' => __($status)]);
    }
}
