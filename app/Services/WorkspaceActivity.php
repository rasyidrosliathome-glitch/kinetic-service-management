<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\WorkspaceActivityNotification;

class WorkspaceActivity
{
    public function notifyRole(
        string $role,
        string $title,
        string $message,
        string $url,
        string $category,
        ?int $excludeUserId = null,
    ): void {
        $recipients = User::whereHas('roles', fn ($query) => $query
            ->where('name', $role)
            ->where('guard_name', 'web'));

        if ($excludeUserId !== null) {
            $recipients->where('users.id', '!=', $excludeUserId);
        }

        foreach ($recipients->get() as $recipient) {
            $this->notifyUser($recipient, $title, $message, $url, $category);
        }
    }

    public function notifyUser(
        User $recipient,
        string $title,
        string $message,
        string $url,
        string $category,
    ): void {
        $recipient->notify(new WorkspaceActivityNotification($title, $message, $url, $category));
    }
}
