<?php

namespace App\Notifications;

use App\Models\VehicleDocument;
use App\Support\FormatHelper;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DocumentExpiring extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public VehicleDocument $document, public string $reminderKey = 'doc') {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $document = $this->document;
        $vehicle = $document->vehicle;
        $days = $document->daysUntilExpiry();

        $subject = match (true) {
            $days < 0 => '[SIMARGA] Dokumen TERLAMBAT: '.$document->typeLabel().' '.$vehicle?->unit_code,
            $days === 0 => '[SIMARGA] Dokumen jatuh tempo HARI INI: '.$document->typeLabel().' '.$vehicle?->unit_code,
            default => '[SIMARGA] Pengingat dokumen '.$document->typeLabel().' '.$vehicle?->unit_code.' (H-'.$days.')',
        };

        $message = (new MailMessage)
            ->subject($subject)
            ->greeting('Pengingat dokumen kendaraan')
            ->line('Kendaraan: '.($vehicle?->displayName() ?? '-'))
            ->line('Jenis dokumen: '.$document->typeLabel())
            ->line('Nomor: '.($document->document_number ?: '-'))
            ->line('Jatuh tempo: '.FormatHelper::date($document->expired_date).' ('.$document->expiryLabel().')');

        if ($days < 0) {
            $message->line('**Dokumen sudah melewati jatuh tempo.** Mohon segera diperpanjang.');
        }

        return $message->action('Lihat dokumen', url('/dokumen'))
            ->line('Abaikan notifikasi ini bila dokumen sudah diperbarui.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'document_expiring',
            'vehicle_document_id' => $this->document->id,
            'vehicle' => $this->document->vehicle?->displayName(),
            'document_type' => $this->document->typeLabel(),
            'expired_date' => $this->document->expired_date?->toDateString(),
            'days_left' => $this->document->daysUntilExpiry(),
            'reminder_key' => $this->reminderKey,
            'message' => 'Dokumen '.$this->document->typeLabel().' '.$this->document->vehicle?->unit_code.' '.$this->document->expiryLabel(),
        ];
    }
}
