<?php

namespace App\Notifications;

use App\Models\ProblemReport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class HeavyProblemReported extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public ProblemReport $report) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $report = $this->report;
        $vehicle = $report->vehicle;

        return (new MailMessage)
            ->subject('[SIMARGA] Kerusakan Berat: '.$vehicle->displayName())
            ->greeting('Laporan kerusakan berat')
            ->line('Kendaraan '.$vehicle->displayName().' dilaporkan mengalami kerusakan **berat**.')
            ->line('Masalah: '.$report->title)
            ->line('Pelapor: '.($report->reporter?->name ?? 'Driver'))
            ->line('Waktu: '.$report->created_at?->translatedFormat('d/m/Y H:i'))
            ->line('Unit otomatis ditandai **Rusak** dan tidak dapat dipakai sampai ditangani.')
            ->action('Lihat laporan', url('/pj/masalah'))
            ->line('Mohon segera ditindaklanjuti.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'problem_heavy',
            'problem_report_id' => $this->report->id,
            'vehicle' => $this->report->vehicle?->displayName(),
            'title' => $this->report->title,
            'severity' => $this->report->severity,
            'message' => 'Kerusakan berat dilaporkan untuk '.$this->report->vehicle?->displayName(),
        ];
    }
}
