<?php

namespace App\Livewire\Admin\User;

use App\Models\Role;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class UserIndex extends Component
{
    public string $search     = '';
    public bool   $showModal  = false;
    public ?int   $editingId  = null;

    public string  $name                   = '';
    public string  $nama_penanggung_jawab   = '';
    public string  $email                  = '';
    public string  $no_hp                  = '';
    public string  $password               = '';
    public ?int    $role_id                = null;
    public string  $nama_dinas             = '';
    public string  $alias                  = '';

    public function openCreateModal(): void
    {
        $this->reset(['editingId', 'name', 'nama_penanggung_jawab', 'email', 'no_hp', 'password', 'role_id', 'nama_dinas', 'alias']);
        $operatorRole = Role::where('name', 'operator')->first();
        $this->role_id = $operatorRole?->id;
        $this->showModal = true;
    }

    public function openEditModal(int $id): void
    {
        $user = User::findOrFail($id);
        $this->editingId              = $user->id;
        $this->name                   = $user->name;
        $this->nama_penanggung_jawab  = $user->nama_penanggung_jawab ?? '';
        $this->email                  = $user->email;
        $this->no_hp                  = $user->no_hp ?? '';
        $this->password               = '';
        $this->role_id                = $user->role_id;
        $this->nama_dinas             = $user->nama_dinas ?? '';
        $this->alias                  = $user->alias ?? '';
        $this->showModal              = true;
    }

    public function save(): void
    {
        $operatorRole = Role::where('name', 'operator')->first();
        $isOperator   = $this->role_id == $operatorRole?->id;

        $noHpRules = $isOperator
            ? [
                'nullable',
                'string',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $trimmed = (string) preg_replace('/\s+/', ' ', trim((string) $value));

                    if ($trimmed === '') {
                        return;
                    }

                    if (preg_match('/^(?:\+62|62|0)(?:[\s-]?[0-9])+$/', $trimmed) !== 1) {
                        $fail('Format No. HP tidak valid. Gunakan nomor HP Indonesia yang diawali 08, 628, atau +628 (contoh: 081234567890).');
                        return;
                    }

                    $normalized = $this->normalizeNoHp($trimmed);

                    if (preg_match('/^(\+62|62|0)8[1-9][0-9]{6,10}$/', $normalized) !== 1 || strlen($normalized) > 20) {
                        $fail('Format No. HP tidak valid. Gunakan nomor HP Indonesia yang diawali 08, 628, atau +628 (contoh: 081234567890).');
                    }
                },
            ]
            : ['nullable'];

        $rules = [
            'name'                  => 'required|string|max:255',
            'nama_penanggung_jawab' => $isOperator ? 'required|string|max:255' : 'nullable|string|max:255',
            'email'                 => 'required|email|max:255|unique:users,email,' . $this->editingId,
            'no_hp'                 => $noHpRules,
            'role_id'               => 'required|exists:roles,id',
            'nama_dinas'            => $isOperator ? 'required|string|max:255' : 'nullable|string|max:255',
            'alias'                 => 'nullable|string|max:50',
        ];

        if (! $this->editingId) {
            $rules['password'] = 'required|min:6';
        } else {
            $rules['password'] = 'nullable|min:6';
        }

        $messages = [
            'name.required'                  => 'Nama lengkap wajib diisi.',
            'name.max'                       => 'Nama lengkap maksimal 255 karakter.',
            'nama_penanggung_jawab.required' => 'Nama penanggung jawab wajib diisi.',
            'nama_penanggung_jawab.max'      => 'Nama penanggung jawab maksimal 255 karakter.',
            'email.required'                 => 'Email wajib diisi.',
            'email.email'                    => 'Format email tidak valid.',
            'email.max'                      => 'Email maksimal 255 karakter.',
            'email.unique'                   => 'Email sudah terdaftar pada akun lain.',
            'no_hp.string'                   => 'Format No. HP tidak valid.',
            'role_id.required'               => 'Role wajib dipilih.',
            'role_id.exists'                 => 'Role yang dipilih tidak valid.',
            'nama_dinas.required'            => 'Nama perangkat daerah wajib diisi.',
            'nama_dinas.max'                 => 'Nama perangkat daerah maksimal 255 karakter.',
            'alias.max'                      => 'Singkatan / alias maksimal 50 karakter.',
            'password.required'              => 'Password wajib diisi.',
            'password.min'                   => 'Password minimal 6 karakter.',
        ];

        $this->validate($rules, $messages);

        $selectedRole = Role::find($this->role_id);
        // Admin tidak perlu nama_dinas/alias/penanggung_jawab
        $isAdmin                  = $selectedRole && $selectedRole->name === 'admin';
        $finalNamaDinas           = $isAdmin ? null : ($this->nama_dinas ?: null);
        $finalAlias               = $isAdmin ? null : ($this->alias ?: null);
        $finalNamaPenanggungJawab = $isAdmin ? null : ($this->nama_penanggung_jawab ?: null);
        $normalizedNoHp           = $this->normalizeNoHp($this->no_hp);
        $finalNoHp                = $isAdmin ? null : ($normalizedNoHp !== '' ? $normalizedNoHp : null);

        $data = [
            'name'                  => $this->name,
            'nama_penanggung_jawab' => $finalNamaPenanggungJawab,
            'email'                 => $this->email,
            'no_hp'                 => $finalNoHp,
            'role_id'               => $this->role_id,
            'nama_dinas'            => $finalNamaDinas,
            'alias'                 => $finalAlias,
        ];

        if (! empty($this->password)) {
            $data['password'] = Hash::make($this->password);
        }

        User::updateOrCreate(
            ['id' => $this->editingId],
            $data
        );

        $this->showModal = false;
        session()->flash('success', 'Data User berhasil disimpan.');
    }

    private function normalizeNoHp(string $value): string
    {
        return (string) preg_replace('/[\s-]+/', '', trim($value));
    }

    public function deleteUser(int $id): void
    {
        if ($id === auth()->id()) {
            session()->flash('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
            return;
        }

        $user = User::findOrFail($id);
        $user->delete();
        session()->flash('success', 'User berhasil dihapus.');
        $this->dispatch('trash-count-updated', count: app(\App\Services\AdminTrashService::class)->totalCount());
    }

    public function render()
    {
        $query = User::with(['role']);

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('name', 'like', "%{$this->search}%")
                  ->orWhere('email', 'like', "%{$this->search}%")
                  ->orWhere('nama_dinas', 'like', "%{$this->search}%");
            });
        }

        $users = $query->orderBy('name')->get();

        return view('livewire.admin.user.index', [
            'users'      => $users,
            'roles'      => Role::all(),
            'breadcrumb' => [
                'Kelola User' => null,
            ],
        ]);
    }
}
