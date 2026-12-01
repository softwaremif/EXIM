<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class StuffingCompleteReminder extends Mailable
{
    use Queueable, SerializesModels;

    /** @var object user PIC (login, email) */
    public $pic;

    /** @var array daftar shipment stuffing 100% & status Cont Leave (belum Set Complete Shipment) */
    public $shipments;

    /** @var array daftar shipment ECA H-1 / hari H / lewat yang no. container / pelat truk belum diisi */
    public $pending;

    /** @var string|null alamat asli kalau email dialihkan (mode uji) */
    public $originalTo;

    public function __construct($pic, array $shipments, ?string $originalTo = null, array $pending = [])
    {
        $this->pic = $pic;
        $this->shipments = $shipments;
        $this->originalTo = $originalTo;
        $this->pending = $pending;
    }

    public function build()
    {
        $parts = [];
        if ($this->pending) {
            $parts[] = count($this->pending) . ' SP data container belum lengkap';
        }
        if ($this->shipments) {
            $parts[] = count($this->shipments) . ' SP Cont Leave belum Set Complete';
        }

        return $this->subject('[EXIM] ' . implode(' · ', $parts))
            ->view('emails.stuffing-complete');
    }
}
