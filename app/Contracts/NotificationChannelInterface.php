<?php

namespace App\Contracts;

use App\Models\Notification;

interface NotificationChannelInterface
{
    public function send(Notification $notification): bool;

    public function name(): string;
}
