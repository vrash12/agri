<?php

namespace App\Http\Controllers;

use App\Models\FarmerMessage;
use App\Models\FarmerPortalAccount;
use App\Models\LguAnnouncement;
use App\Modules\Messaging\Application\FarmerMessaging;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** Farmer portal: the farmer's conversation with their own LGU office and its announcements. */
class FarmerPortalMessagesController extends Controller
{
    // Routes add EnsureFarmerMessagingInstalled; constructors stay side-effect free for route caching.
    public function __construct(private FarmerMessaging $messaging) {}

    public function messages(Request $request): View
    {
        $account = $this->account($request);
        $data = $request->validate(['before' => ['nullable', 'integer', 'min:1']]);
        $before = isset($data['before']) ? (int) $data['before'] : null;
        $thread = $this->messaging->farmerThread($account, $before);
        $officeName = FarmerMessaging::officeName($thread['conversation']);
        if ($before === null && $thread['messages']->isNotEmpty()) {
            $this->messaging->markReadByFarmer($account, (int) $thread['messages']->last()->id);
        }

        return view('farmer_portal.messages', [
            'account' => $account, 'officeName' => $officeName, 'older' => $thread['older'],
            'messages' => $thread['messages']->map(fn (FarmerMessage $message) => $this->messaging->present($message, 'farmer', 'You', $officeName)),
        ]);
    }

    public function send(Request $request): RedirectResponse
    {
        $request->validate(['body' => ['required', 'string', 'max:'.(FarmerMessaging::MAX_BODY + 200)]]);
        $this->messaging->sendFromFarmer($this->account($request), $request->input('body'));

        return redirect()->route('farmer-portal.messages')->with('success', 'Message sent to your agriculture office.');
    }

    public function updates(Request $request): JsonResponse
    {
        $data = $request->validate(['after' => ['required', 'integer', 'min:0']]);
        $conversation = $this->messaging->conversationForFarmer($this->account($request));
        $officeName = FarmerMessaging::officeName($conversation);

        return response()->json([
            'messages' => $this->messaging->messagesAfter($conversation, (int) $data['after'])
                ->map(fn (FarmerMessage $message) => $this->messaging->present($message, 'farmer', 'You', $officeName))->values(),
        ]);
    }

    public function read(Request $request): Response
    {
        $data = $request->validate(['up_to' => ['required', 'integer', 'min:1']]);
        $this->messaging->markReadByFarmer($this->account($request), (int) $data['up_to']);

        return response()->noContent();
    }

    public function announcements(Request $request): View
    {
        $account = $this->account($request);
        $data = $request->validate(['page' => ['nullable', 'integer', 'min:1', 'max:100000']]);
        $page = (int) ($data['page'] ?? 1);
        $announcements = $this->messaging->farmerAnnouncements($account, $page);
        // The first page holds the newest announcements; seeing it clears the notification.
        if ($page === 1 && $announcements->isNotEmpty()) {
            $this->messaging->markAnnouncementsRead($account, (int) collect($announcements->items())->max(fn (LguAnnouncement $item) => $item->id));
        }

        return view('farmer_portal.announcements', ['account' => $account, 'announcements' => $announcements]);
    }

    private function account(Request $request): FarmerPortalAccount
    {
        /** @var FarmerPortalAccount $account */
        $account = $request->attributes->get('farmerPortalAccount');

        return $account;
    }
}
