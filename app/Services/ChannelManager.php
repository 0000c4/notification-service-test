<?php

namespace App\Services;

use App\Contracts\NotificationChannelInterface;
use App\Services\Channels\EmailChannel;
use App\Services\Channels\TelegramChannel;
use InvalidArgumentException;

class ChannelManager
{
    /** @var array<string, NotificationChannelInterface> */
    private array $channels = [];

    public function __construct()
    {
        $this->register(new EmailChannel);
        $this->register(new TelegramChannel);
    }

    public function register(NotificationChannelInterface $channel): void
    {
        $this->channels[$channel->name()] = $channel;
    }

    public function get(string $name): NotificationChannelInterface
    {
        if (! isset($this->channels[$name])) {
            throw new InvalidArgumentException("Channel '{$name}' is not supported.");
        }

        return $this->channels[$name];
    }

    /**
     * @return array<string, NotificationChannelInterface>
     */
    public function all(): array
    {
        return $this->channels;
    }

    /**
     * @return string[]
     */
    public function names(): array
    {
        return array_keys($this->channels);
    }
}
