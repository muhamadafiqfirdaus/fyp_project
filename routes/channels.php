<?php

use App\Models\MentorshipRequest;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('mentorship.request.{requestId}', function ($user, $requestId) {
    $request = MentorshipRequest::query()->whereKey($requestId)->first();

    if (! $request) {
        return false;
    }

    return (int) $request->student_id === (int) $user->id
        || (int) $request->alumni_id === (int) $user->id;
});
