<?php

namespace App\Notifications;

use App\Models\Intake;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class IntakeNotification extends Notification
{
    protected $intake;
    protected $type;
    protected $frequency;

    public function __construct(Intake $intake, string $type, string $frequency = null)
    {
        $this->intake = $intake;
        $this->type = $type;
        $this->frequency = $frequency;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'CustomDatabaseChannel'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $subject = '';
        $message = '';

        switch ($this->type) {
            case 'intake_created':
                $subject = "New Herbal Intake Recorded: {$this->intake->herb_name}";
                $message = "You've started tracking {$this->intake->herb_name} for {$this->intake->medicinal_use}. "
                    . "Your intake will run for {$this->intake->duration_days} days.";
                break;

            case 'daily_reminder':
                $subject = "Time to take your herbal intake: {$this->intake->herb_name}";
                $message = "Reminder: It's time to take {$this->intake->herb_name} ({$this->frequency}). "
                    . "Medicinal use: {$this->intake->medicinal_use}. "
                    . "Preparation: {$this->intake->preparation}";
                break;

            case 'intake_ending':
                $daysLeft = $this->intake->getEndDateAttribute()->diffInDays(now());
                $subject = "{$this->intake->herb_name} intake ending soon";
                $message = "Your herbal intake of {$this->intake->herb_name} will end in {$daysLeft} days. "
                    . "Consider consulting with a healthcare provider about your experience.";
                break;

            case 'intake_ended':
                $subject = "Your {$this->intake->herb_name} intake has completed";
                $message = "Your herbal intake of {$this->intake->herb_name} for {$this->intake->medicinal_use} "
                    . "has completed the {$this->intake->duration_days}-day period.";
                break;
        }

        return (new MailMessage)
            ->subject($subject)
            ->line($message)
            ->action('View Intake Details', url('/dashboard'))
            ->line('Stay healthy with HerbGuard!');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        $title = '';
        $message = '';

        switch ($this->type) {
            case 'intake_created':
                $title = "New Herbal Intake: {$this->intake->herb_name}";
                $message = "Started tracking {$this->intake->herb_name} for {$this->intake->medicinal_use} ({$this->intake->duration_days} days)";
                break;

            case 'daily_reminder':
                $title = "Reminder: Take {$this->intake->herb_name}";
                $message = "Time to take {$this->intake->herb_name} ({$this->frequency}). Prep: {$this->intake->preparation}";
                break;

            case 'intake_ending':
                $daysLeft = $this->intake->getEndDateAttribute()->diffInDays(now());
                $title = "{$this->intake->herb_name} ending soon";
                $message = "Your intake will end in {$daysLeft} days.";
                break;

            case 'intake_ended':
                $title = "{$this->intake->herb_name} intake completed";
                $message = "Your {$this->intake->duration_days}-day intake period has finished.";
                break;
        }

        return [
            'type' => $this->type,
            'title' => $title,
            'message' => $message,
            'herb_name' => $this->intake->herb_name,
            'intake_id' => $this->intake->id,
        ];
    }
}
