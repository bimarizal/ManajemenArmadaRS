<?php

namespace App\Livewire\Audit;

use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Activitylog\Models\Activity;

#[Layout('layouts.app')]
class AuditLogIndex extends Component
{
    use WithPagination;

    #[Url(as: 'q', history: true)]
    public string $search = '';

    #[Url(as: 'log', history: true)]
    public string $logName = '';

    #[Url(as: 'dari', history: true)]
    public string $start = '';

    #[Url(as: 'sampai', history: true)]
    public string $end = '';

    public ?int $detailId = null;

    public function mount(): void
    {
        Gate::authorize('audit.view');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedLogName(): void
    {
        $this->resetPage();
    }

    public function updatedStart(): void
    {
        $this->resetPage();
    }

    public function updatedEnd(): void
    {
        $this->resetPage();
    }

    public function showDetail(int $id): void
    {
        Gate::authorize('audit.view');
        $this->detailId = $id;
    }

    public function closeDetail(): void
    {
        $this->detailId = null;
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->logName = '';
        $this->start = '';
        $this->end = '';
        $this->resetPage();
    }

    public function render()
    {
        $activities = Activity::query()
            ->with('causer')
            ->when($this->search, function ($query) {
                $term = $this->search;
                $query->where(function ($q) use ($term) {
                    $q->where('description', 'like', "%{$term}%")
                        ->orWhereHas('causer', fn ($c) => $c->where('name', 'like', "%{$term}%"));
                });
            })
            ->when($this->logName, fn ($q) => $q->where('log_name', $this->logName))
            ->when($this->start, fn ($q) => $q->whereDate('created_at', '>=', $this->start))
            ->when($this->end, fn ($q) => $q->whereDate('created_at', '<=', $this->end))
            ->latest()
            ->paginate(20);

        $logNames = Activity::query()
            ->select('log_name')
            ->whereNotNull('log_name')
            ->distinct()
            ->orderBy('log_name')
            ->pluck('log_name');

        $detail = $this->detailId ? Activity::query()->with('causer')->find($this->detailId) : null;

        return view('livewire.audit.audit-log-index', [
            'activities' => $activities,
            'logNames' => $logNames,
            'detail' => $detail,
        ])->title('Audit Log');
    }
}
