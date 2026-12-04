<?php

namespace App\Notifications;

use App\Models\ServiceRecord;
use App\Support\FormatHelper;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

class ServiceDue extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public ServiceRecord $record, public string $reminderKey = 'service') {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $record = $this->record;
        $vehicle = $record->vehicle;
        $days = $record->next_service_date
            ? (int) Carbon::today()->diffInDays($record->next_service_date, false)
            : 0;

        $subject = match (true) {
            $days < 0 => '[SIMARGA] Jadwal servis TERLAMBAT: '.$vehicle?->unit_code,
            $days === 0 => '[SIMARGA] Jadwal servis HARI INI: '.$vehicle?->unit_code,
            default => '[SIMARGA] Pengingat servis '.$vehicle?->unit_code.' (H-'.$days.')',
        };

        return (new MailMessage)
            ->subject($subject)
            ->greeting('Pengingat jadwal servis')
            ->line('Kendaraan: '.($vehicle?->displayName() ?? '-'))
            ->line('Jadwal servis: '.FormatHelper::date($record->next_service_date).' ('.$days.' hari)')
            ->line('Servis terakhir: '.FormatHelper::date($record->service_date))
            ->line('Uraian: '.$record->description)
            ->action('Lihat riwayat servis', url('/servis/riwayat'))
            ->line('Mohon ajukan permintaan servis bila diperlukan.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'service_due',
            'service_record_id' => $this->record->id,
            'vehicle' => $this->record->vehicle?->displayName(),
            'next_service_date' => $this->record->next_service_date?->toDateString(),
            'reminder_key' => $this->reminderKey,
            'message' => 'Jadwal servis '.$this->record->vehicle?->unit_code.' pada '.FormatHelper::date($this->record->next_service_date),
        ];
    }
}
