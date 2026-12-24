<?php

namespace App\Http\Controllers;

use App\Models\FarmerMessage;
use App\Models\FarmerPortalAccount;
use App\Models\LguAnnouncement;
use App\Modules\Messaging\Application\FarmerMessaging;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Mobile API (bearer session): the same farmer messages and announcements as the web portal. */
class FarmerMobileMessagesController extends Controller
{
    // Routes add EnsureFarmerMessagingInstalled; constructors stay side-effect free for route caching.
    public function __construct(private FarmerMessaging $messaging) {}

    public function messages(Request $request): JsonResponse
    {
        $account = $this->account($request);
        $data = $request->validate(['before' => ['nullable', 'integer', 'min:1']]);
        $thread = $this->messaging->farmerThread($account, isset($data['before']) ? (int) $data['before'] : null);
        $officeName = FarmerMessaging::officeName($thread['conversation']);

        return response()->json([
            'data' => $thread['messages']->map(fn (FarmerMessage $message) => $this->messaging->present($message, 'farmer', 'You', $officeName))->values(),
            'older' => $thread['older'], 'office' => $officeName,
            'unread' => $this->messaging->farmerUnread($account)['messages'], 'as_of' => now()->toIso8601String(),
        ]);
    }

    public function send(Request $request): JsonResponse
    {
        $request->validate(['body' => ['required', 'string', 'max:'.(FarmerMessaging::MAX_BODY + 200)]]);
        $account = $this->account($request);
        $message = $this->messaging->sendFromFarmer($account, $request->input('body'));
        $officeName = FarmerMessaging::officeName($this->messaging->conversationForFarmer($account));

        return response()->json(['message' => $this->messaging->present($message, 'farmer', 'You', $officeName)], 201);
    }

    public function read(Request $request): Response
    {
        $data = $request->validate(['up_to' => ['required', 'integer', 'min:1']]);
        $this->messaging->markReadByFarmer($this->account($request), (int) $data['up_to']);

        return response()->noContent();
    }

    public function announcements(Request $request): JsonResponse
    {
        $data = $request->validate(['page' => ['nullable', 'integer', 'between:1,10000']]);
        $page = $this->messaging->farmerAnnouncements($this->account($request), (int) ($data['page'] ?? 1));

        return response()->json([
            'data' => collect($page->items())->map(fn (LguAnnouncement $item) => [
                'id' => (int) $item->id, 'title' => (string) $item->title, 'body' => (string) $item->body,
                'published_at' => $item->published_at?->toIso8601String(), 'published_label' => FarmerMessaging::when($item->published_at),
                'expires_at' => $item->expires_at?->toIso8601String(),
            ])->values(),
            'page' => $page->currentPage(), 'next_page' => $page->hasMorePages() ? $page->currentPage() + 1 : null, 'as_of' => now()->toIso8601String(),
        ]);
    }

    public function readAnnouncements(Request $request): Response
    {
        $data = $request->validate(['up_to' => ['required', 'integer', 'min:1']]);
        $this->messaging->markAnnouncementsRead($this->account($request), (int) $data['up_to']);

        return response()->noContent();
    }

    public function notifications(Request $request): JsonResponse
    {
        return response()->json($this->messaging->farmerUnread($this->account($request)) + ['as_of' => now()->toIso8601String()]);
    }

    private function account(Request $request): FarmerPortalAccount
    {
        /** @var FarmerPortalAccount $account */
        $account = $request->attributes->get('farmerMobileAccount');

        return $account;
    }
}
