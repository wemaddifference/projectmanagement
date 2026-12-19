<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

class ProjectNotification extends Notification
{
    public function __construct(public string $message, public string $url, public string $icon = 'bell')
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['message' => $this->message, 'url' => $this->url, 'icon' => $this->icon];
    }

    /** Notify users (skipping the actor and duplicates). */
    public static function send(iterable $users, ?User $actor, string $message, string $url, string $icon = 'bell'): void
    {
        Collection::make($users)->filter()->unique('id')
            ->reject(fn (User $u) => $actor && $u->id === $actor->id)
            ->each(fn (User $u) => $u->notify(new self($message, $url, $icon)));
    }
}
