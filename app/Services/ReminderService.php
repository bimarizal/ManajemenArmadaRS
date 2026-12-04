<?php

namespace App\Services;

use App\Models\ReminderLog;
use App\Models\ServiceRecord;
use App\Models\User;
use App\Models\VehicleDocument;
use App\Notifications\DocumentExpiring;
use App\Notifications\ServiceDue;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

/**
 * Mengirim pengingat dokumen (pajak/STNK/KIR) dan jadwal servis.
 *
 * Aturan penting: setiap pengingat hanya dikirim SEKALI per
 * (dokumen/servis, kunci pengingat, kanal, tanggal) sehingga
 * menjalankan scheduler berkali-kali tidak menghasilkan duplikat.
 */
class ReminderService
{
    /**
     * Titik pengingat dokumen dalam hari sebelum jatuh tempo.
     *
     * @var array<int, int>
     */
    public const DOCUMENT_OFFSETS = [60, 30, 14, 7, 0];

    /**
     * Jalankan seluruh pengingat.
     *
     * @return array{documents:int,services:int}
     */
    public function runAll(): array
    {
        return [
            'documents' => $this->runDocumentReminders(),
            'services' => $this->runServiceReminders(),
        ];
    }

    /**
     * Pengingat dokumen kendaraan.
     */
    public function runDocumentReminders(): int
    {
        $sent = 0;
        $recipients = $this->recipients();

        if ($recipients->isEmpty()) {
            return 0;
        }

        $documents = VehicleDocument::query()
            ->with('vehicle')
            ->where('is_active', true)
            ->whereDate('expired_date', '<=', Carbon::today()->addDays(max(self::DOCUMENT_OFFSETS)))
            ->get();

        foreach ($documents as $document) {
            $keys = $this->documentReminderKeys($document);

            foreach ($keys as $key) {
                if ($this->alreadySent($document, $key)) {
                    continue;
                }

                Notification::send($recipients, new DocumentExpiring($document, $key));

                $this->logSent($document, $key, $recipients);
                $sent++;
            }
        }

        return $sent;
    }

    /**
     * Pengingat jadwal servis berikutnya.
     */
    public function runServiceReminders(): int
    {
        $sent = 0;
        $recipients = $this->recipients();

        if ($recipients->isEmpty()) {
            return 0;
        }

        $records = ServiceRecord::query()
            ->with('vehicle')
            ->whereNotNull('next_service_date')
            ->whereDate('next_service_date', '<=', Carbon::today()->addDays(30))
            ->get();

        foreach ($records as $record) {
            $keys = $this->serviceReminderKeys($record);

            foreach ($keys as $key) {
                if ($this->alreadySent($record, $key)) {
                    continue;
                }

                Notification::send($recipients, new ServiceDue($record, $key));

                $this->logSent($record, $key, $recipients);
                $sent++;
            }
        }

        return $sent;
    }

    /**
     * Kunci pengingat dokumen yang relevan hari ini.
     *
     * @return array<int, string>
     */
    public function documentReminderKeys(VehicleDocument $document): array
    {
        $days = $document->daysUntilExpiry();
        $keys = [];

        // Pengingat pada titik H-60/30/14/7/0
        if (in_array($days, self::DOCUMENT_OFFSETS, true)) {
            $keys[] = 'doc:'.$days;
        }

        // Setelah jatuh tempo: pengingat harian (kunci per tanggal agar tidak duplikat)
        if ($days < 0) {
            $keys[] = 'doc:overdue:'.Carbon::today()->toDateString();
        }

        return $keys;
    }

    /**
     * Kunci pengingat servis yang relevan hari ini.
     *
     * @return array<int, string>
     */
    public function serviceReminderKeys(ServiceRecord $record): array
    {
        if (! $record->next_service_date) {
            return [];
        }

        $days = (int) Carbon::today()->diffInDays($record->next_service_date, false);
        $keys = [];

        if (in_array($days, [30, 14, 7, 0], true)) {
            $keys[] = 'service:'.$days;
        }

        if ($days < 0) {
            $keys[] = 'service:overdue:'.Carbon::today()->toDateString();
        }

        return $keys;
    }

    /**
     * Penerima pengingat: semua Kasubag & PJ Garasi yang aktif.
     *
     * @return Collection<int, User>
     */
    public function recipients(): Collection
    {
        return User::query()
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereHas('roles', fn ($q) => $q->whereIn('name', ['kasubag', 'pj_garasi']));
            })
            ->get();
    }

    private function alreadySent(VehicleDocument|ServiceRecord $model, string $key): bool
    {
        return ReminderLog::alreadySent(
            $model->getMorphClass(),
            (int) $model->getKey(),
            $key,
            'database'
        );
    }

    /**
     * @param  Collection<int, User>  $recipients
     */
    private function logSent(VehicleDocument|ServiceRecord $model, string $key, Collection $recipients): void
    {
        foreach ($recipients as $recipient) {
            ReminderLog::query()->firstOrCreate([
                'remindable_type' => $model->getMorphClass(),
                'remindable_id' => (int) $model->getKey(),
                'reminder_key' => $key,
                'channel' => 'database',
                'reminder_date' => Carbon::today()->toDateString(),
                'user_id' => $recipient->id,
            ], [
                'meta' => ['sent_at' => now()->toIso8601String()],
            ]);
        }
    }
}
