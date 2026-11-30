<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\User;

class PlatformService
{
    public function audit(
        ?User $user,
        string $action,
        ?string $subjectType = null,
        ?int $subjectId = null,
        array $details = [],
        ?string $ip = null,
    ): AuditLog {
        return AuditLog::create([
            'user_id' => $user?->id,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'details' => $details,
            'ip' => $ip,
        ]);
    }

    public function notify(User $user, string $type, string $title, string $body, array $data = []): Notification
    {
        return Notification::create([
            'user_id' => $user->id,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'data' => $data,
        ]);
    }

    public function notifyAdmins(string $type, string $title, string $body, array $data = []): void
    {
        User::active()
            ->whereHas('roles', fn ($query) => $query->whereIn('slug', ['moderator', 'functional_admin', 'technical_admin', 'super_admin']))
            ->each(function (User $admin) use ($type, $title, $body, $data): void {
                $this->notify($admin, $type, $title, $body, $data);
            });
    }

    public function setting(string $key, mixed $default = null): string
    {
        return (string) (AppSetting::query()->where('key', $key)->value('value') ?? $default);
    }

    public function settingInt(string $key, int $default): int
    {
        return (int) $this->setting($key, (string) $default);
    }
}
