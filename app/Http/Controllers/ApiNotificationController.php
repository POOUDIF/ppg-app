<?php

namespace App\Http\Controllers;


use App\Http\Controllers\Controller;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

class ApiNotificationController extends Controller
{
    public function markAsRead($id)
    {
        $notification = DatabaseNotification::find($id);
        $isRead = true;
        if (!$notification->read_at) {
            $isRead = false;
            $notification->read_at = now();
            $notification->save();

            // delete notification
            $notification->delete();
        }

        return response()->json([
            'status' => 200,
            'is_read' => $isRead,
            'message' => 'Successfull mark as read notification.'
        ]);
    }

    public function notificationApi(Request $request)
    {
        $notifications = auth('api_mobile')->user()->notifications;
        return response()->json(['data' => $notifications, 'total' => $notifications->count()]);
    }

    public function unreadNotificationApi(Request $request)
    {
        $unreadNotification = auth('api_mobile')->user()->unreadNotifications;
        return response()->json(['data' => $unreadNotification, 'total' => $unreadNotification->count()]);
    }

    public function markAsReadNotificationApi(Request $request, $notification_id = null)
    {
        foreach (auth('api_mobile')->user()->unreadNotifications as $notification) {
            $notification->markAsRead();
        }
        return response()->json([
            'status' => 200,
            'message' => 'Successfull mark as read all.'
        ]);
    }

    public function markAsReadApi(Request $request, DatabaseNotification $notification)
    {
        $notification->update(['read_at' => now()]);
        return response()->json([
            'status' => 200,
            'message' => 'Successfull mark as read notification.',
            'data' => $notification
        ]);
    }
}
