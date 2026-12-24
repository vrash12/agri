<?php

namespace App\Http\Controllers;

use App\Models\Farmer;
use App\Models\FarmerConversation;
use App\Models\FarmerMessage;
use App\Models\FarmerPortalAccount;
use App\Modules\Messaging\Application\FarmerMessaging;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Office inbox for farmer messages: Municipal Staff and Head of the farmer's own LGU only. */
class FarmerMessagesController extends Controller
{
    // Routes add EnsureFarmerMessagingInstalled; constructors stay side-effect free for route caching.
    public function __construct(private FarmerMessaging $messaging) {}

    public function index(Request $request): View
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:80'], 'filter' => ['nullable', 'in:all,unread'],
            'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ]);
        $user = $request->user();
        $conversations = $this->messaging->inbox($user, $data['q'] ?? null, ($data['filter'] ?? 'all') === 'unread', (int) ($data['page'] ?? 1));

        return view('farmer_messages.index', [
            'conversations' => $conversations, 'search' => $data['q'] ?? '', 'filter' => $data['filter'] ?? 'all',
            'unread' => $this->messaging->staffUnreadCount($user), 'municipalityName' => $user->municipality?->name,
        ]);
    }

    public function start(Request $request, Farmer $farmer): RedirectResponse
    {
        abort_unless(Gate::forUser($request->user())->allows('start', [FarmerConversation::class, $farmer]), 404);

        return redirect()->route('farmer-messages.show', $this->messaging->conversationWith($request->user(), $farmer));
    }

    public function show(Request $request, FarmerConversation $conversation): View
    {
        $this->visible($request, $conversation);
        $data = $request->validate(['before' => ['nullable', 'integer', 'min:1']]);
        $before = isset($data['before']) ? (int) $data['before'] : null;
        $thread = $this->messaging->staffThread($request->user(), $conversation, $before);
        $conversation->load(['farmer:id,municipality_id,first_name,middle_name,last_name,ext_name', 'municipality:id,name']);
        $farmerName = FarmerMessaging::farmerName($conversation->farmer);
        $officeName = FarmerMessaging::officeName($conversation);
        // Opening the newest page means the office has seen these messages.
        if ($before === null && $thread['messages']->isNotEmpty()) {
            $this->messaging->markReadByStaff($request->user(), $conversation, (int) $thread['messages']->last()->id);
        }

        return view('farmer_messages.show', [
            'conversation' => $conversation, 'farmerName' => $farmerName, 'officeName' => $officeName, 'older' => $thread['older'],
            'messages' => $thread['messages']->map(fn (FarmerMessage $message) => $this->messaging->present($message, 'staff', $farmerName, $officeName)),
            'canReply' => Gate::forUser($request->user())->allows('reply', $conversation),
            'portalActive' => FarmerPortalAccount::query()->where('farmer_id', $conversation->farmer_id)
                ->where('municipality_id', $conversation->municipality_id)->where('is_active', true)->whereNotNull('activated_at')->exists(),
        ]);
    }

    public function reply(Request $request, FarmerConversation $conversation): RedirectResponse|JsonResponse
    {
        $this->visible($request, $conversation);
        $request->validate(['body' => ['required', 'string', 'max:'.(FarmerMessaging::MAX_BODY + 200)]]);
        $message = $this->messaging->sendFromStaff($request->user(), $conversation, $request->input('body'));
        if ($request->expectsJson()) {
            $conversation->load(['farmer:id,first_name,middle_name,last_name,ext_name', 'municipality:id,name']);

            return response()->json(['message' => $this->messaging->present($message->load('author:id,name'), 'staff', FarmerMessaging::farmerName($conversation->farmer), FarmerMessaging::officeName($conversation))], 201);
        }

        return redirect()->route('farmer-messages.show', $conversation)->with('success', 'Message sent. The farmer will see it in their portal and app.');
    }

    public function updates(Request $request, FarmerConversation $conversation): JsonResponse
    {
        $this->visible($request, $conversation);
        $data = $request->validate(['after' => ['required', 'integer', 'min:0']]);
        $conversation->load(['farmer:id,first_name,middle_name,last_name,ext_name', 'municipality:id,name']);
        $farmerName = FarmerMessaging::farmerName($conversation->farmer);
        $officeName = FarmerMessaging::officeName($conversation);

        return response()->json([
            'messages' => $this->messaging->messagesAfter($conversation, (int) $data['after'])
                ->map(fn (FarmerMessage $message) => $this->messaging->present($message, 'staff', $farmerName, $officeName))->values(),
        ]);
    }

    public function read(Request $request, FarmerConversation $conversation): Response
    {
        $this->visible($request, $conversation);
        $data = $request->validate(['up_to' => ['required', 'integer', 'min:1']]);
        $this->messaging->markReadByStaff($request->user(), $conversation, (int) $data['up_to']);

        return response()->noContent();
    }

    public function unread(Request $request): JsonResponse
    {
        return response()->json(['unread' => $this->messaging->staffUnreadCount($request->user())]);
    }

    /** Another office's conversation is indistinguishable from a missing one. */
    private function visible(Request $request, FarmerConversation $conversation): void
    {
        abort_unless(Gate::forUser($request->user())->allows('view', $conversation), 404);
    }
}
