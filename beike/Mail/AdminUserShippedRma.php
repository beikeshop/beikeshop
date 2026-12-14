<?php

/**
 * AdminUserShippedRma.php
 */

namespace Beike\Mail;

use Beike\Models\Rma;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AdminUserShippedRma extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    private Rma $rma;

    public function __construct(Rma $rma)
    {
        $this->rma = $rma;
    }

    public function build()
    {
        return $this->view('mails.admin_rma_shipped', ['rma' => $this->rma]);
    }
}
