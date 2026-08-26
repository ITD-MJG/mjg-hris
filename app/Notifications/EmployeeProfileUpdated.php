<?php

namespace App\Notifications;

use App\Models\Employee;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmployeeProfileUpdated extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Employee $employee, public array $changes)
    {
    }

    /**
     * Route the notification through mail only when SMTP is configured (R19).
     */
    public function via(object $notifiable): array
    {
        // In-app notification is always sent; email is optional behind a flag.
        $channels = ['database'];

        if (filter_var(config('app.notifications_email_enabled', false), FILTER_VALIDATE_BOOL)) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Employee profile updated')
            ->line($this->employee->full_name.' has updated their profile.')
            ->line('Changed fields: '.implode(', ', array_keys($this->changes)).'.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'employee_id' => $this->employee->id,
            'employee_name' => $this->employee->full_name,
            'changes' => $this->changes,
        ];
    }
}
