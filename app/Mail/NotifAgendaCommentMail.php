<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class NotifAgendaCommentMail extends Mailable
{
    use Queueable, SerializesModels;

    public $comment, $url;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($comment, $url)
    {
        $this->comment = $comment;
        $this->url = $url;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        $subjectMail = $this->comment->employee->fullname . ' has submitted a new comment in agenda of ' . $this->comment->subAgenda->title;
        return $this->subject($subjectMail)
            ->view('emails.notifAgendaCommentMail');
    }
}
