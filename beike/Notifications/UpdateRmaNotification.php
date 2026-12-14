<?php

/**
 * UpdateRmaNotification.php
 */

namespace Beike\Notifications;

use Beike\Channels\BkMailChannel;
use Beike\Mail\CustomerUpdateRma;
use Beike\Models\Rma;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class UpdateRmaNotification extends Notification implements ShouldQueue
{
    use Queueable;

    private Rma $rma;

    private string $fromStatus;

    public function __construct(Rma $rma, string $fromStatus)
    {
        $this->rma        = $rma;
        $this->fromStatus = $fromStatus;
    }

    public function via($notifiable)
    {
        $drivers[]  = 'database';
        $mailEngine = system_setting('base.mail_engine');
        $mailAlert  = system_setting('base.mail_customer') ?? [];

        if ($mailEngine && in_array('return', $mailAlert)) {
            $drivers[] = BkMailChannel::class;
        }

        return $drivers;
    }

    public function toMail($notifiable)
    {
        return (new CustomerUpdateRma($this->rma, $this->fromStatus))
            ->to($notifiable->email);
    }

    public function toArray($notifiable)
    {
        return [];
    }

    public function toDatabase()
    {
        return [
            'rma' => $this->rma,
        ];
    }
}
