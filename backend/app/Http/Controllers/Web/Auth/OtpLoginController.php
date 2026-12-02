<?php

namespace App\Http\Controllers\Web\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\IranMobile;
use App\Services\Auth\OtpService;
use App\Services\Sms\LogSmsGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class OtpLoginController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('Auth/Login');
    }

    public function send(Request $request, OtpService $otp): RedirectResponse
    {
        $data = $request->validate(['phone' => ['required', new IranMobile]]);
        $otp->request($data['phone']);
        $isNew = ! User::where('phone', User::normalizePhone($data['phone']))->exists();

        $otpFlash = ['phone' => User::normalizePhone($data['phone']), 'new' => $isNew];
        // Local development without an SMS account: show the code on screen.
        if (app()->isLocal() && config('cineprogram.sms.driver') === 'log' && ($last = end(LogSmsGateway::$sent))) {
            $otpFlash['dev_code'] = preg_replace('/\D/', '', $last['text']);
        }

        return back()->with('otp', $otpFlash)->with('success', 'کد ورود پیامک شد.');
    }

    public function verify(Request $request, OtpService $otp): RedirectResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string'],
            'code' => ['required', 'string'],
            'name' => ['nullable', 'string', 'max:80'],
        ]);

        $user = $otp->verify($data['phone'], $this->latin($data['code']), $data['name'] ?? null);
        Auth::login($user, true);
        $request->session()->regenerate();

        if ($token = $request->session()->pull('invite_token')) {
            return redirect()->route('invitations.show', $token);
        }

        // A platform admin without a workspace of their own lands on the admin panel.
        if ($user->is_super_admin && ! $user->tenants()->exists()) {
            return redirect()->intended(route('admin.dashboard'));
        }

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    private function latin(string $v): string
    {
        return strtr($v, ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9']);
    }
}
