<?php

namespace App\Livewire\Users;

use App\Http\Requests\UserRequest;
use App\Models\Driver;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class UserIndex extends Component
{
    use WithPagination;

    #[Url(as: 'q', history: true)]
    public string $search = '';

    public bool $showForm = false;

    public ?int $userId = null;

    public string $name = '';

    public string $username = '';

    public string $email = '';

    public string $phone = '';

    public string $password = '';

    public string $role = User::ROLE_DRIVER;

    public bool $is_active = true;

    public string $sim_number = '';

    public string $sim_type = 'B1';

    public string $sim_valid_until = '';

    public ?int $confirmingDeleteId = null;

    public function mount(): void
    {
        Gate::authorize('viewAny', User::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        Gate::authorize('create', User::class);
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        Gate::authorize('update', User::class);
        $user = User::query()->with('driver')->findOrFail($id);

        $this->userId = $user->id;
        $this->name = $user->name;
        $this->username = $user->username;
        $this->email = $user->email;
        $this->phone = (string) $user->phone;
        $this->password = '';
        $this->role = $user->getRoleNames()->first() ?? User::ROLE_DRIVER;
        $this->is_active = (bool) $user->is_active;
        $this->sim_number = (string) $user->driver?->sim_number;
        $this->sim_type = (string) ($user->driver?->sim_type ?? 'B1');
        $this->sim_valid_until = $user->driver?->sim_valid_until?->format('Y-m-d') ?? '';
        $this->showForm = true;
    }

    public function save(): void
    {
        $user = $this->userId ? User::query()->findOrFail($this->userId) : new User;
        Gate::authorize($this->userId ? 'update' : 'create', $user);

        $request = UserRequest::createFrom(request());
        $request->setContainer(app());
        $request->ignoreUserId = $user->exists ? $user->id : null;

        $validated = $this->validate($request->rules(), $request->messages(), $request->attributes());

        if ($this->userId && $user->isKasubag() && $this->role !== User::ROLE_KASUBAG) {
            $kasubagCount = User::query()->role(User::ROLE_KASUBAG)->count();
            if ($kasubagCount <= 1) {
                $this->addError('role', 'Minimal harus ada satu user dengan role Kasubag.');

                return;
            }
        }

        DB::transaction(function () use ($validated, $user) {
            $data = [
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'is_active' => $this->is_active,
            ];

            if (! empty($validated['password'])) {
                $data['password'] = $validated['password'];
            }

            if ($user->exists) {
                $user->update($data);
            } else {
                $data['email_verified_at'] = now();
                $user = User::query()->create($data);
            }

            $user->syncRoles([$this->role]);

            if ($this->role === User::ROLE_DRIVER) {
                Driver::query()->updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'sim_number' => $validated['sim_number'] ?? '-',
                        'sim_type' => $validated['sim_type'] ?? 'B1',
                        'sim_valid_until' => $validated['sim_valid_until'] ?? now()->addYears(2),
                        'phone' => $validated['phone'] ?? '-',
                        'is_active' => $this->is_active,
                    ]
                );
            } else {
                $user->driver?->update(['is_active' => $this->is_active]);
            }
        });

        session()->flash('success', $this->userId ? 'Data pengguna berhasil diperbarui.' : 'Pengguna baru berhasil ditambahkan.');
        $this->showForm = false;
        $this->resetForm();
    }

    public function toggleActive(int $id): void
    {
        Gate::authorize('update', User::class);
        $user = User::query()->findOrFail($id);

        if ($user->id === auth()->id()) {
            session()->flash('error', 'Anda tidak dapat menonaktifkan akun sendiri.');

            return;
        }

        $user->update(['is_active' => ! $user->is_active]);
        $user->driver?->update(['is_active' => $user->is_active]);
        session()->flash('success', 'Status pengguna diperbarui.');
    }

    public function resetPassword(int $id): void
    {
        Gate::authorize('update', User::class);
        $user = User::query()->findOrFail($id);

        $default = 'Password123';
        $user->update(['password' => $default]);

        activity('user')->causedBy(auth()->user())->performedOn($user)
            ->withProperties(['aksi' => 'reset password'])->log('Reset password pengguna ' . $user->username);

        session()->flash('success', 'Password ' . $user->name . ' direset menjadi: ' . $default);
    }

    public function confirmDelete(int $id): void
    {
        $this->confirmingDeleteId = $id;
    }

    public function delete(): void
    {
        $user = User::query()->findOrFail($this->confirmingDeleteId);
        Gate::authorize('delete', $user);

        if ($user->id === auth()->id()) {
            session()->flash('error', 'Anda tidak dapat menghapus akun sendiri.');
            $this->confirmingDeleteId = null;

            return;
        }

        if ($user->isKasubag() && User::query()->role(User::ROLE_KASUBAG)->count() <= 1) {
            session()->flash('error', 'Minimal harus ada satu user dengan role Kasubag.');
            $this->confirmingDeleteId = null;

            return;
        }

        DB::transaction(function () use ($user) {
            $user->update(['is_active' => false]);
            $user->delete();
        });

        $this->confirmingDeleteId = null;
        session()->flash('success', 'Pengguna berhasil dihapus.');
    }

    public function cancelForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset(['userId', 'name', 'username', 'email', 'phone', 'password', 'sim_number', 'sim_valid_until']);
        $this->role = User::ROLE_DRIVER;
        $this->is_active = true;
        $this->sim_type = 'B1';
        $this->resetValidation();
    }

    public function render()
    {
        $users = User::query()
            ->with(['roles', 'driver'])
            ->when($this->search, function ($query) {
                $term = $this->search;
                $query->where(fn ($q) => $q->where('name', 'like', "%{$term}%")
                    ->orWhere('username', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%"));
            })
            ->orderBy('name')
            ->paginate(10);

        return view('livewire.users.user-index', [
            'users' => $users,
            'roles' => [
                User::ROLE_KASUBAG => 'Kasubag Rumah Tangga',
                User::ROLE_PJ_GARASI => 'Penanggung Jawab Garasi',
                User::ROLE_DRIVER => 'Driver',
            ],
        ])->title('Manajemen Pengguna');
    }
}
