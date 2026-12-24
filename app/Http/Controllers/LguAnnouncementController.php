<?php

namespace App\Http\Controllers;

use App\Models\LguAnnouncement;
use App\Modules\Messaging\Application\FarmerMessaging;
use App\Support\LocalTime;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Announcements from one LGU agriculture office to every farmer registered in that municipality. */
class LguAnnouncementController extends Controller
{
    // Routes add EnsureFarmerMessagingInstalled; constructors stay side-effect free for route caching.
    public function __construct(private FarmerMessaging $messaging) {}

    public function index(Request $request): View
    {
        $data = $request->validate(['page' => ['nullable', 'integer', 'min:1', 'max:100000']]);

        return view('lgu_announcements.index', [
            'announcements' => $this->messaging->officeAnnouncements($request->user(), (int) ($data['page'] ?? 1)),
            'municipalityName' => $request->user()->municipality?->name,
            'today' => LocalTime::now()->toDateString(), 'latestDay' => LocalTime::now()->addYear()->toDateString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::forUser($request->user())->authorize('create', LguAnnouncement::class);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:'.(FarmerMessaging::MAX_TITLE + 40)],
            'body' => ['required', 'string', 'max:'.(FarmerMessaging::MAX_BODY + 200)],
            'expires_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:'.LocalTime::now()->toDateString(), 'before_or_equal:'.LocalTime::now()->addYear()->toDateString()],
        ], ['expires_on.after_or_equal' => 'Choose today or a later date.', 'expires_on.before_or_equal' => 'Choose a date within the next year.']);
        $this->messaging->publish($request->user(), $data);

        return redirect()->route('lgu-announcements.index')->with('success', 'Announcement published. Farmers of your LGU will see it in their portal and app.');
    }

    public function destroy(Request $request, LguAnnouncement $announcement): RedirectResponse
    {
        // Another office's announcement is indistinguishable from a missing one.
        abort_unless(Gate::forUser($request->user())->allows('delete', $announcement), 404);
        $this->messaging->withdraw($request->user(), $announcement);

        return redirect()->route('lgu-announcements.index')->with('success', 'Announcement withdrawn. Farmers no longer see it.');
    }
}
