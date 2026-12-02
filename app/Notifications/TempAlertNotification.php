<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushMessage;
use NotificationChannels\WebPush\WebPushChannel;

class TempAlertNotification extends Notification
{
    use Queueable;

    protected string $title;
    protected string $body;
    protected string $url;

    public function __construct(string $title, string $body, string $url = '/dtop')
    {
        $this->title = $title;
        $this->body  = $body;
        $this->url   = $url;
    }

    public function via($notifiable): array
    {
        return [WebPushChannel::class];
    }

    public function toWebPush($notifiable, $notification): WebPushMessage
    {
        return (new WebPushMessage)
            ->title($this->title)
            ->icon('/favicon.ico')
            ->body($this->body)
            ->data(['url' => $this->url]);
    }
}