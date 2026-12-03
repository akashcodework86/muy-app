<?php

namespace App\Http\Controllers;

use App\Models\EventSeminarEntry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EventSeminarEntryController extends Controller
{
    private const VIEW_ROLES = ['state_admin', 'state_staff', 'hub_admin', 'district_staff'];

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && in_array($user->role, self::VIEW_ROLES, true), 403);

        $query = EventSeminarEntry::query()->orderByDesc('event_date')->orderByDesc('id');
        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
            $query->where(fn ($q) => $q->where('event_name', 'like', $like)
                ->orWhere('venue', 'like', $like)
                ->orWhere('brief', 'like', $like)
                ->orWhere('submitted_by_name', 'like', $like));
        }
        if ($request->filled('from')) {
            $query->whereDate('event_date', '>=', (string) $request->query('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('event_date', '<=', (string) $request->query('to'));
        }

        return view('event-seminars.index', [
            'rows' => $query->paginate(20)->withQueryString(),
            'canCreate' => $user->role === 'state_staff',
            'filters' => [
                'q' => $search,
                'from' => (string) $request->query('from', ''),
                'to' => (string) $request->query('to', ''),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()?->role === 'state_staff', 403);

        return view('event-seminars.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->role === 'state_staff', 403);

        $validated = $request->validate([
            'event_name' => ['required', 'string', 'max:255'],
            'event_date' => ['required', 'date', 'before_or_equal:today'],
            'venue' => ['required', 'string', 'max:255'],
            'brief' => ['required', 'string', 'max:5000'],
            'photos' => ['required', 'array', 'min:1', 'max:10'],
            'photos.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $paths = [];
        foreach ($request->file('photos', []) as $photo) {
            $path = $photo->store('event-seminars', 'local');
            if (! is_string($path) || $path === '') {
                foreach ($paths as $storedPath) {
                    Storage::disk('local')->delete($storedPath);
                }
                throw ValidationException::withMessages(['photos' => 'A photo could not be saved. Please try again.']);
            }
            $paths[] = $path;
        }

        EventSeminarEntry::query()->create([
            'event_name' => trim((string) $validated['event_name']),
            'event_date' => $validated['event_date'],
            'venue' => trim((string) $validated['venue']),
            'brief' => trim((string) $validated['brief']),
            'photos_json' => $paths,
            'submitted_by_user_id' => (int) $user->id,
            'submitted_by_name' => (string) $user->name,
        ]);

        return redirect()->route('event-seminars.index')->with('status', 'Event entry saved. It is now included in indicator 10.6.');
    }

    public function photo(Request $request, EventSeminarEntry $eventSeminarEntry, int $photoIndex): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user && in_array($user->role, self::VIEW_ROLES, true), 403);

        $path = $eventSeminarEntry->photos_json[$photoIndex] ?? null;
        abort_unless(is_string($path) && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }
}
