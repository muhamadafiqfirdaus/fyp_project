<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class EngagementLevelUp extends Notification
{
    use Queueable;

    /**
     * @param  array{key:string,name:string,min_points:int}  $level
     */
    public function __construct(
        private readonly array $level
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'engagement_level_up',
            'title' => 'New engagement level reached',
            'message' => 'You are now a '.$this->level['name'].'. Keep mentoring to climb higher.',
            'level_key' => $this->level['key'],
            'level_min' => $this->level['min_points'],
            'url' => route('alumni.engagement'),
        ];
    }
}
