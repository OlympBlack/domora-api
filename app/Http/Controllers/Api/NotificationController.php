<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class NotificationController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return NotificationResource::collection(
            $request->user()->notifications()->latest()->paginate($request->integer('per_page', 20)),
        );
    }

    public function update(Request $request, Notification $notification): NotificationResource
    {
        abort_unless($notification->user_id === $request->user()->id, Response::HTTP_FORBIDDEN);
        $request->validate(['read' => ['sometimes', 'boolean']]);

        if ($request->boolean('read', true)) {
            $notification->update(['read_at' => now()]);
        }

        return new NotificationResource($notification);
    }
}
