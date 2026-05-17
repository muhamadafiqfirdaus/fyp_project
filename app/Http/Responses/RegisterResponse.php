<?php

namespace App\Http\Responses;

use App\Models\User;
use App\Services\EmailOtpService;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;

class RegisterResponse implements RegisterResponseContract
{
    /**
     * Create an HTTP response that represents the object.
     *
     * @param  Request  $request
     */
    public function toResponse($request)
    {
        $user = $request->user();

        if ($user instanceof User) {
            app(EmailOtpService::class)->send($user, force: true);
        }

        return redirect()
            ->route('verification.otp.show')
            ->with('status', 'We sent a verification code to your email.');
    }
}
