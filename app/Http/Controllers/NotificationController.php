<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Navigation\NavigationCountsService;
use App\Support\DateTimeFormat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Inertia;
use Inertia\Response;

/**
 * In-app notification center scoped strictly to the authenticated user.
 */
class NotificationController extends Controller {
    public function index(Request $request): Response {
        /** @var User $user */
        $user = $request->user();

        $notifications = $user->notifications()
            ->latest()
            ->paginate(20)
            ->through(static fn (DatabaseNotification $n): array => [
                'id' => $n->id,
                'title' => (string) ($n->data['title'] ?? 'Notifikasi'),
                'message' => (string) ($n->data['message'] ?? ''),
                'category' => (string) ($n->data['category'] ?? 'info'),
                'action_url' => isset($n->data['action_url']) ? (string) $n->data['action_url'] : null,
                'read_at' => $n->read_at ? DateTimeFormat::display($n->read_at) : null,
                'created_at' => $n->created_at !== null ? DateTimeFormat::display($n->created_at) : '—',
                'created_at_human' => $n->created_at?->diffForHumans() ?? '',
            ]);

        return Inertia::render('notifications/Index', [
            'notifications' => $notifications,
            'unreadCount' => $user->unreadNotifications()->count(),
        ]);
    }

    public function markAsRead(Request $request, string $id): RedirectResponse {
        /** @var User $user */
        $user = $request->user();

        $notification = $user->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();

        NavigationCountsService::forgetForUser($user->id);

        return back();
    }

    public function markAllAsRead(Request $request): RedirectResponse {
        /** @var User $user */
        $user = $request->user();

        $user->unreadNotifications->markAsRead();

        NavigationCountsService::forgetForUser($user->id);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Semua notifikasi ditandai sudah dibaca.']);

        return back();
    }
}
