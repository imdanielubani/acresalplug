<?php

namespace App\Http\Controllers;

use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $filter = $request->query('filter') === 'unread' ? 'unread' : 'all';

        $notifications = ($filter === 'unread' ? $user->unreadNotifications() : $user->notifications())
            ->paginate(15)
            ->withQueryString();

        $counts = [
            'all' => $user->notifications()->count(),
            'unread' => $user->unreadNotifications()->count(),
        ];

        return view('notifications.index', compact('notifications', 'filter', 'counts'));
    }

    public function show(Request $request, string $id)
    {
        $notification = $request->user()->notifications()->findOrFail($id);

        if (is_null($notification->read_at)) {
            $notification->markAsRead();
        }

        $data = is_array($notification->data) ? $notification->data : [];
        $applicationId = $data['application_id'] ?? null;
        $attachment = is_array($data['attachment'] ?? null) ? $data['attachment'] : [];

        $attachmentType = $attachment['type']
            ?? $data['file_type']
            ?? (! empty($data['review_id']) ? 'review' : null);

        $attachmentId = $attachment['id']
            ?? $data['file_id']
            ?? ($attachmentType === 'review' ? ($data['review_id'] ?? null) : null);

        // Notifications created before attachments were stored: find the review by its comment
        if (! $attachmentType && $applicationId && ! empty($data['comment'])) {
            $review = Review::query()
                ->where('eia_application_id', $applicationId)
                ->where('comment', $data['comment'])
                ->whereNotNull('file_path')
                ->latest('id')
                ->first();

            if ($review) {
                $attachmentType = 'review';
                $attachmentId = $review->id;
                $attachment['name'] ??= 'Reviewer attachment';
            }
        }

        $attachmentUrl = null;
        if ($applicationId && $attachmentType) {
            $attachmentUrl = route('applications.file', array_filter([
                'application' => $applicationId,
                'type' => $attachmentType,
                'id' => $attachmentId,
            ]));
        } elseif (! empty($data['attachment_url']) || ! empty($data['file_url'])) {
            $rawUrl = $data['attachment_url'] ?? $data['file_url'];
            $path = parse_url($rawUrl, PHP_URL_PATH);
            $query = parse_url($rawUrl, PHP_URL_QUERY);
            $attachmentUrl = $path ? $path.($query ? '?'.$query : '') : $rawUrl;
        }

        $attachmentName = $attachment['name']
            ?? $data['attachment_name']
            ?? $data['file_name']
            ?? ($attachmentUrl ? 'Attached file' : null);

        $rawTargetUrl = $data['url'] ?? '';
        $targetPath = is_string($rawTargetUrl) && $rawTargetUrl !== ''
            ? parse_url($rawTargetUrl, PHP_URL_PATH)
            : null;
        $targetQuery = is_string($rawTargetUrl) && $rawTargetUrl !== ''
            ? parse_url($rawTargetUrl, PHP_URL_QUERY)
            : null;
        $targetUrl = $targetPath
            ? $targetPath.($targetQuery ? '?'.$targetQuery : '')
            : null;

        return view('notifications.show', compact(
            'notification',
            'data',
            'attachmentUrl',
            'attachmentName',
            'targetUrl'
        ));
    }

    /** Marks one notification as read and goes to the page it is about. */
    public function open(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        // Keep only the path, so the link works whatever host the app is opened on
        $path = parse_url($notification->data['url'] ?? '', PHP_URL_PATH);

        return redirect($path ?: route('dashboard'));
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('status', 'All notifications marked as read.');
    }

    public function destroy(Request $request, string $id): RedirectResponse
    {
        $request->user()->notifications()->findOrFail($id)->delete();

        return back()->with('status', 'Notification deleted.');
    }
}