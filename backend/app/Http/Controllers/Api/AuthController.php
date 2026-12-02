<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MeResource;
use App\Models\Device;
use App\Rules\IranMobile;
use App\Services\Auth\OtpService;
use App\Services\Sms\LogSmsGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function requestCode(Request $request, OtpService $otp): JsonResponse
    {
        $data = $request->validate(['phone' => ['required', new IranMobile]]);
        $otp->request($data['phone']);

        $res = ['message' => 'کد ورود ارسال شد.', 'ttl' => config('cineprogram.otp.ttl_minutes') * 60];
        // Local development without an SMS account: return the code so the app can log in.
        if (app()->isLocal() && config('cineprogram.sms.driver') === 'log' && ($last = end(LogSmsGateway::$sent))) {
            $res['dev_code'] = preg_replace('/\D/', '', $last['text']);
        }

        return response()->json($res);
    }

    public function verify(Request $request, OtpService $otp): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', new IranMobile],
            'code' => ['required', 'string'],
            'name' => ['nullable', 'string', 'max:80'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = $otp->verify($data['phone'], strtr($data['code'], array_combine(mb_str_split('۰۱۲۳۴۵۶۷۸۹'), range(0, 9))), $data['name'] ?? null);
        $token = $user->createToken($data['device_name'] ?? 'mobile')->plainTextToken;

        return response()->json(['token' => $token, 'user' => new MeResource($user->load('tenants'))]);
    }

    public function me(Request $request): MeResource
    {
        return new MeResource($request->user()->load('tenants'));
    }

    public function update(Request $request): MeResource
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80'], 'avatar' => ['nullable', 'image', 'max:4096']]);
        $user = $request->user();
        $user->name = $data['name'];
        if ($request->hasFile('avatar')) {
            $user->avatar_path = $request->file('avatar')->store('avatars', config('cineprogram.avatar_disk'));
        }
        $user->save();

        return new MeResource($user->load('tenants'));
    }

    public function registerDevice(Request $request): JsonResponse
    {
        $data = $request->validate(['token' => ['required', 'string', 'max:255'], 'platform' => ['required', 'in:ios,android,web']]);
        Device::updateOrCreate(['push_token' => $data['token']], ['user_id' => $request->user()->id, 'platform' => $data['platform'], 'last_seen_at' => now()]);

        return response()->json(['ok' => true]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['ok' => true]);
    }
}
