<?php

namespace App\Mail;

use App\Utilities\SafeHtml;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class SendInvestorEmail extends Mailable
{
    use Queueable, SerializesModels;

    public $body;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($body)
    {
        // The body comes from a rich-text editor and is printed unescaped by the template
        $this->body = SafeHtml::purify((string) $body);
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->from(config('mail.from.address'))
            ->subject('Email to Investor')
            ->view('emails.send-investor-email')
            ->with([
                'body' => $this->body,
            ]);
    }
}
