<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;

/** The signed-in user's in-app notifications. Users only ever reach their own. */
class NotificationController extends Controller
{
    /** Items shown in the bell. */
    public const FEED_SIZE = 5;

    /** How often the browser asks for new notifications. */
    public const POLL_SECONDS = 30;

    public function index(Request $request): View
    {
        $user = $request->user();
        $filter = $request->query('filter') === 'unread' ? 'unread' : 'all';

        return view('notifications.index', [
            'layout' => match (true) {
                $user->isStaff() => 'layouts.workspace',
                $user->isPartner() => 'layouts.partner',
                default => 'layouts.portal',
            },
            'filter' => $filter,
            'unread' => $user->unreadNotifications()->count(),
            'notifications' => ($filter === 'unread' ? $user->unreadNotifications() : $user->notifications())
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    /** Mark one as read and follow its link. */
    public function open(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();

        $url = (string) ($notification->data['url'] ?? '');

        // Only same-site paths are followed (no open redirects).
        // Browsers treat "/\host" like "//host", so backslashes and control characters are refused too.
        return str_starts_with($url, '/') && ! str_starts_with($url, '//') && ! preg_match('/[\\\\\x00-\x1F]/', $url)
            ? redirect($url)
            : redirect()->route('notifications.index');
    }

    /**
     * Live feed for the bell: the unread count and the latest few, polled by
     * the browser (resources/js/live-notifications.js). Small, private, never
     * cached, and links go through notifications.open like the page does.
     */
    public function feed(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'unread' => $user->unreadNotifications()->count(),
            'items' => $user->notifications()->take(self::FEED_SIZE)->get()->map(fn (DatabaseNotification $n) => [
                'id' => $n->id,
                'title' => (string) ($n->data['title'] ?? 'Notification'),
                'body' => (string) ($n->data['body'] ?? ''),
                'icon' => (string) ($n->data['icon'] ?? 'bell'),
                'unread' => $n->read_at === null,
                'time' => $n->created_at?->diffForHumans(),
                'url' => route('notifications.open', $n->id),
            ])->all(),
            'next_poll_seconds' => self::POLL_SECONDS,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('status', 'All notifications marked as read.');
    }
}
