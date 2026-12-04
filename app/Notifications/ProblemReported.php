<?php

namespace App\Notifications;

use App\Models\ProblemReport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ProblemReported extends Notification implements ShouldQueue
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
            ->subject('[SIMARGA] Laporan Masalah: '.$vehicle->displayName())
            ->greeting('Laporan masalah kendaraan')
            ->line('Kendaraan '.$vehicle->displayName().' dilaporkan mengalami masalah ('.$report->severityLabel().').')
            ->line('Masalah: '.$report->title)
            ->line('Pelapor: '.($report->reporter?->name ?? 'Driver'))
            ->action('Lihat laporan', url('/pj/masalah'))
            ->line('Mohon diperiksa dan diverifikasi.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'problem',
            'problem_report_id' => $this->report->id,
            'vehicle' => $this->report->vehicle?->displayName(),
            'title' => $this->report->title,
            'severity' => $this->report->severity,
            'message' => 'Laporan masalah baru untuk '.$this->report->vehicle?->displayName(),
        ];
    }
}
