<?php

namespace App\Livewire\Components;

use App\Notifications\PengingatKelengkapanModul;
use App\Services\NotifikasiKelengkapanService;
use Livewire\Attributes\On;
use Livewire\Component;

class NotifikasiBell extends Component
{
    #[On('notifikasi-diperbarui')]
    public function refreshNotifikasi(): void
    {
        // Trigger re-render
    }

    public function tandaiDibaca(string $notificationId): void
    {
        $user = auth()->user();
        if (! $user) {
            return;
        }

        $notification = $user->notifications()->where('id', $notificationId)->first();
        if ($notification && $notification->read_at === null) {
            $notification->markAsRead();
        }
    }

    public function tandaiSemuaDibaca(): void
    {
        $user = auth()->user();
        if (! $user) {
            return;
        }

        $user->unreadNotifications()
            ->where('type', PengingatKelengkapanModul::class)
            ->update(['read_at' => now()]);
    }

    public function render()
    {
        $user = auth()->user();
        $tahun = (int) date('Y');

        if (! $user) {
            return view('livewire.components.notifikasi-bell', [
                'isAdmin' => false,
                'badgeCount' => 0,
                'ringkasan' => null,
            ]);
        }

        $service = app(NotifikasiKelengkapanService::class);
        $isAdmin = $user->isAdmin();
        $ringkasan = $isAdmin
            ? $service->ringkasanUntukAdmin($tahun)
            : $service->ringkasanUntukOperator($user, $tahun);

        return view('livewire.components.notifikasi-bell', [
            'isAdmin' => $isAdmin,
            'badgeCount' => (int) ($ringkasan['badge_count'] ?? 0),
            'ringkasan' => $ringkasan,
        ]);
    }
}
