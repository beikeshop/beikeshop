<?php

/**
 * CustomerUpdateRma.php
 */

namespace Beike\Mail;

use Beike\Models\Rma;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\App;

class CustomerUpdateRma extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    private Rma $rma;

    private string $fromStatus;

    public function __construct(Rma $rma, string $fromStatus)
    {
        $this->rma        = $rma;
        $this->fromStatus = $fromStatus;
    }

    public function build()
    {
        App::setLocale($this->rma->order?->locale ?? app()->getLocale());

        return $this->view('mails.rma_update', [
            'rma'         => $this->rma,
            'from_status' => $this->fromStatus,
        ]);
    }
}
