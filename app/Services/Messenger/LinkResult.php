<?php

namespace App\Services\Messenger;

use App\Enums\LinkStatus;
use App\Models\User;

final class LinkResult
{
    private function __construct(
        public readonly LinkStatus $status,
        public readonly ?User $user = null,
        public readonly ?string $previousChatId = null,
    ) {}

    /** $previousChatId: اگه کاربر «تغییر حساب» داده، شناسه‌ی حساب قبلی */
    public static function linked(User $user, ?string $previousChatId = null): self
    {
        return new self(LinkStatus::Linked, $user, $previousChatId);
    }

    public static function alreadyLinked(User $user): self
    {
        return new self(LinkStatus::AlreadyLinked, $user);
    }

    public static function invalidToken(): self
    {
        return new self(LinkStatus::InvalidToken);
    }

    public static function chatTaken(): self
    {
        return new self(LinkStatus::ChatTaken);
    }
}
