<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ValidatesAttendanceMediaUploads;
use App\Models\DistrictBlock;
use App\Models\TrainingPackage;
use App\Support\IncubateeAttendeeCounts;
use App\Support\TodayOnlyDate;
use App\Support\WorkshopDashboardCsvExport;
use App\Services\LegacyApplicationServiceCaseSupport;
use App\Services\TrainingPackageMonthSessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TrainingPackageAttendanceController extends Controller
{
    use ValidatesAttendanceMediaUploads;

    private function extraSessionsEnabled(): bool
    {
        return (bool) config('features.training_package_extra_sessions', false);
    }

    public function __construct(
        private TrainingPackageMonthSessionService $monthSessions,
        private LegacyApplicationServiceCaseSupport $legacyApplications,
    ) {}

    public function create(Request $request): View
    {
        $user = $request->user()->load('district');
        abort_unless($this->canSubmit($user->role), 403);

        $districtId = (int) ($user->district_id ?: 0);
        $blocks = $districtId > 0 ? DistrictBlock::orderedNamesForDistrict($districtId) : [];
        $incubatees = $this->onboardedIncubateesForDistrict($districtId, trim((string) $request->query('q', '')))
            ->values();
        $totalOnboardedCount = $this->onboardedIncubateesCountForDistrict($districtId);

        if (! Schema::hasTable('training_packages')) {
            return view('staff.training-packages.form', array_merge(
                $this->monthPlanViewData($districtId, $request),
                [
                    'user' => $user,
                    'blocks' => $blocks,
                    'incubatees' => $incubatees,
                    'totalOnboardedCount' => $totalOnboardedCount,
                    'migrationMissing' => true,
                ]
            ));
        }

        return view('staff.training-packages.form', array_merge(
            $this->monthPlanViewData($districtId, $request),
            [
                'user' => $user,
                'blocks' => $blocks,
                'incubatees' => $incubatees,
                'totalOnboardedCount' => $totalOnboardedCount,
                'migrationMissing' => false,
            ]
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user()->load('district');
        abort_unless($this->canSubmit($user->role), 403);

        if (! Schema::hasTable('training_packages')) {
            return redirect()
                ->route('staff.training-packages.create')
                ->withErrors(['training_packages' => 'Training packages table is missing. Please run migrations first.']);
        }

        $asDraft = $this->isSaveAsDraft($request);
        $rules = array_merge([
            'session_date' => TodayOnlyDate::rules(),
            'training_batch_name' => ['nullable', 'string', 'max:191'],
            'training_packages' => ['required', 'array', 'min:1'],
            'training_packages.*' => ['required', Rule::in(['t1', 't2', 't3', 't4'])],
        ], $this->selectedIncubateesRules($asDraft), $this->attendanceMediaValidationRules());

        if (Schema::hasColumn('training_packages', 'workshop_delivery')) {
            $rules['workshop_delivery'] = ['required', Rule::in(['virtual', 'physical'])];
        }

        $monthPlanningEnabled = Schema::hasTable('training_package_month_sessions');

        if ($monthPlanningEnabled) {
            $allowedSessionModes = $this->extraSessionsEnabled()
                ? ['planned', 'extra']
                : ['planned'];
            $rules['session_mode'] = ['required', Rule::in($allowedSessionModes)];
            $rules['plan_year'] = ['required', 'integer', 'min:2000', 'max:'.(now()->year + 1)];
            $rules['plan_month'] = ['required', 'integer', 'min:1', 'max:12'];

            if ($this->extraSessionsEnabled() && $request->input('session_mode') === 'extra') {
                $rules['extra_session_name'] = ['required', 'string', 'max:191'];
                $rules['month_session_id'] = ['nullable', 'prohibited'];
            } else {
                $rules['month_session_id'] = ['required', 'integer', 'min:1'];
            }
        }

        if ($uploadErrors = $this->attendanceMediaUploadErrors($request)) {
            return back()->withInput()->withErrors($uploadErrors);
        }

        $validated = $request->validate($rules, $this->selectedIncubateesMessages());

        $districtId = (int) ($user->district_id ?: 0);
        abort_unless($districtId > 0, 422, 'District assignment is required to submit attendance.');

        $monthSession = null;
        $sessionMode = (string) ($validated['session_mode'] ?? 'planned');
        if ($monthPlanningEnabled) {
            if ($sessionMode === 'planned') {
                $monthSession = $this->monthSessions->findOpenSlotForDistrict((int) $validated['month_session_id'], $districtId);
                if (! $monthSession) {
                    return back()
                        ->withInput()
                        ->withErrors(['month_session_id' => 'Selected session is unavailable or already filled for your district.']);
                }

                try {
                    $this->monthSessions->assertSessionDateMatchesSlot($monthSession, (string) $validated['session_date']);
                } catch (\Illuminate\Validation\ValidationException $exception) {
                    return back()->withInput()->withErrors($exception->errors());
                }
            }
        }

        $selectedResult = $this->resolveSelectedIncubatees(
            $districtId,
            (array) ($validated['selected_incubatees'] ?? []),
            $asDraft,
        );
        if ($selectedResult instanceof RedirectResponse) {
            return $selectedResult;
        }
        [$selectedIds, $snapshots] = $selectedResult;

        $selectedModules = collect((array) $validated['training_packages'])
            ->map(fn ($m): string => strtolower(trim((string) $m)))
            ->filter(fn (string $m): bool => in_array($m, ['t1', 't2', 't3', 't4'], true))
            ->unique()
            ->values();

        $mediaItems = [];
        foreach ((array) $request->file('attendance_media', []) as $media) {
            if (! $media) {
                continue;
            }
            $mediaPath = $media->store('training-package-attendance-media');
            $mime = (string) ($media->getClientMimeType() ?? '');
            $type = Str::startsWith($mime, 'image/')
                ? 'image'
                : (Str::startsWith($mime, 'video/') ? 'video' : 'document');
            $mediaItems[] = [
                'path' => $mediaPath,
                'original_name' => (string) $media->getClientOriginalName(),
                'mime' => $mime,
                'size_bytes' => (int) ($media->getSize() ?? 0),
                'type' => $type,
            ];
        }

        $attributes = [
            'submitted_by_user_id' => (int) $user->id,
            'submitted_by_name' => (string) $user->name,
            'event_date' => $validated['session_date'],
            'district_id' => $districtId,
            'district_name' => (string) ($user->district?->name ?? ''),
            'month_session_id' => $monthSession?->id,
            'block' => null,
            'training_batch_name' => trim((string) ($validated['training_batch_name'] ?? '')) ?: null,
            'training_packages' => $selectedModules->all(),
            'attendance_file_path' => null,
            'attendance_file_name' => null,
            'attendance_file_mime' => null,
            'attendance_file_size_bytes' => null,
            'attendance_media_json' => $mediaItems,
            'selected_incubatee_ids' => $selectedIds->all(),
            'selected_incubatees_snapshot' => $snapshots->all(),
        ];
        if (Schema::hasColumn('training_packages', 'is_draft')) {
            $attributes['is_draft'] = $asDraft;
        }
        if (Schema::hasColumn('training_packages', 'workshop_delivery')) {
            $attributes['workshop_delivery'] = (string) $validated['workshop_delivery'];
        }
        $this->mergeLegacyTrainingPackageColumn($attributes, $selectedModules);

        $created = DB::transaction(function () use ($monthPlanningEnabled, $sessionMode, $districtId, $validated, $user, &$monthSession, $attributes): TrainingPackage {
            if ($monthPlanningEnabled && $sessionMode === 'extra') {
                $monthSession = $this->monthSessions->createExtraSlotForDistrictMonth(
                    $districtId,
                    (int) $validated['plan_year'],
                    (int) $validated['plan_month'],
                    (string) $validated['extra_session_name'],
                    (int) $user->id,
                    (string) $validated['session_date'],
                );
            }

            $attributes['month_session_id'] = $monthSession?->id;

            return TrainingPackage::query()->create($attributes);
        });

        if ($asDraft) {
            return redirect()
                ->route('staff.training-packages.edit', $created)
                ->with('status', 'Draft saved. Add more incubatees and submit when you have at least '.TrainingPackage::MIN_ATTENDEES.'.');
        }

        return redirect()
            ->route('staff.training-packages.dashboard')
            ->with('status', 'Training package attendance submitted.');
    }

    public function dashboard(Request $request): View
    {
        $user = $request->user();
        abort_unless($this->canViewDashboard($user->role), 403);

        if (! Schema::hasTable('training_packages')) {
            return view('staff.training-packages.dashboard', [
                'rows' => collect(),
                'migrationMissing' => true,
                'isPaginated' => false,
            ]);
        }

        $query = TrainingPackage::query()->with(['district:id,name', 'submitter:id,name', 'monthSession:id,session_name,is_extra']);

        if ($user->role === 'district_staff') {
            $query->where('district_id', (int) ($user->district_id ?: 0));
        }

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
            $query->where(function ($q) use ($like): void {
                $q->where('submitted_by_name', 'like', $like)
                    ->orWhere('district_name', 'like', $like)
                    ->orWhere('block', 'like', $like)
                    ->orWhere('training_batch_name', 'like', $like);
            });
        }

        $package = $this->applyTrainingPackageFilter($query, $request);

        if ($request->filled('from')) {
            $query->whereDate('event_date', '>=', (string) $request->query('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('event_date', '<=', (string) $request->query('to'));
        }

        $eventPeriod = $this->applyEventPeriodFilter($query, $request);

        $totalsQuery = clone $query;
        $this->excludeDraftsFromQuery($totalsQuery);
        $allForTotals = $totalsQuery->get(['selected_incubatee_ids', 'selected_incubatees_snapshot']);
        $this->enrichSnapshotGenders($allForTotals);
        $totals = IncubateeAttendeeCounts::sumForRecords($allForTotals);

        $rows = $query
            ->orderByDesc('event_date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $this->enrichSnapshotGenders($rows->getCollection());

        $filterYear = (int) ($eventPeriod['event_year'] !== '' ? $eventPeriod['event_year'] : now()->year);

        return view('staff.training-packages.dashboard', [
            'rows' => $rows,
            'migrationMissing' => false,
            'isPaginated' => true,
            'totals' => $totals,
            'currentRole' => (string) $user->role,
            'yearOptions' => $this->trainingPackageYearOptions(),
            'monthOptions' => $this->trainingPackageMonthOptions($filterYear),
            'filters' => [
                'q' => $search,
                'training_package' => $package,
                'from' => (string) $request->query('from', ''),
                'to' => (string) $request->query('to', ''),
                'event_year' => $eventPeriod['event_year'],
                'event_month' => $eventPeriod['event_month'],
            ],
            'exportRoute' => $this->exportRouteForRole((string) $user->role),
        ]);
    }

    public function show(Request $request, TrainingPackage $trainingPackage): View
    {
        $user = $request->user();
        abort_unless($this->canViewDashboard((string) $user->role), 403);
        $this->assertCanAccessRecord((string) $user->role, (int) ($user->district_id ?: 0), $trainingPackage);

        $trainingPackage->loadMissing(['district:id,name', 'submitter:id,name', 'monthSession:id,session_name,is_extra']);

        return view('staff.training-packages.show', [
            'row' => $trainingPackage,
            'applicantSnapshots' => $this->enrichedApplicantSnapshots($trainingPackage),
            'currentRole' => (string) $user->role,
            'canEdit' => (string) $user->role === 'district_staff'
                && (int) $trainingPackage->submitted_by_user_id === (int) $user->id,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $user = $request->user();
        abort_unless($this->canViewDashboard((string) $user->role), 403);

        $query = TrainingPackage::query()->with(['district:id,name', 'submitter:id,name', 'monthSession:id,session_name,is_extra']);
        if ($user->role === 'district_staff') {
            $query->where('district_id', (int) ($user->district_id ?: 0));
        }

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
            $query->where(function ($q) use ($like): void {
                $q->where('submitted_by_name', 'like', $like)
                    ->orWhere('district_name', 'like', $like)
                    ->orWhere('block', 'like', $like)
                    ->orWhere('training_batch_name', 'like', $like);
            });
        }

        $this->applyTrainingPackageFilter($query, $request);

        if ($request->filled('from')) {
            $query->whereDate('event_date', '>=', (string) $request->query('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('event_date', '<=', (string) $request->query('to'));
        }

        $this->applyEventPeriodFilter($query, $request);
        $this->excludeDraftsFromQuery($query);

        $rows = $query->orderByDesc('event_date')->orderByDesc('id')->get();

        return WorkshopDashboardCsvExport::trainingPackages(
            $rows,
            'training-packages-'.now()->format('Ymd_His').'.csv'
        );
    }

    public function exportSingle(Request $request, TrainingPackage $trainingPackage): StreamedResponse
    {
        $user = $request->user();
        abort_unless($this->canViewDashboard((string) $user->role), 403);
        $this->assertCanAccessRecord((string) $user->role, (int) ($user->district_id ?: 0), $trainingPackage);

        return WorkshopDashboardCsvExport::trainingPackages(
            collect([$trainingPackage]),
            'training-package-'.$trainingPackage->id.'-'.now()->format('Ymd_His').'.csv'
        );
    }

    public function edit(Request $request, TrainingPackage $trainingPackage): View
    {
        $user = $request->user()->load('district');
        $this->assertCanEdit($trainingPackage, (int) $user->id);

        $blocks = DistrictBlock::orderedNamesForDistrict((int) ($trainingPackage->district_id ?: 0));

        $incubatees = $this->onboardedIncubateesForDistrict((int) ($trainingPackage->district_id ?: 0))
            ->values();

        $trainingPackage->loadMissing('monthSession');

        return view('staff.training-packages.edit', [
            'user' => $user,
            'row' => $trainingPackage,
            'blocks' => $blocks,
            'incubatees' => $incubatees,
            'totalOnboardedCount' => $this->onboardedIncubateesCountForDistrict((int) ($trainingPackage->district_id ?: 0)),
            'selectedIds' => collect((array) $trainingPackage->selected_incubatee_ids)->map(fn ($id): int => (int) $id)->all(),
        ]);
    }

    public function update(Request $request, TrainingPackage $trainingPackage): RedirectResponse
    {
        $user = $request->user();
        $this->assertCanEdit($trainingPackage, (int) $user->id);

        if ($uploadErrors = $this->attendanceMediaUploadErrors($request)) {
            return back()->withInput()->withErrors($uploadErrors);
        }

        $asDraft = $this->isSaveAsDraft($request, $trainingPackage);
        $updateRules = array_merge([
            'session_date' => TodayOnlyDate::rulesAllowingExisting($trainingPackage->event_date?->toDateString()),
            'training_batch_name' => ['nullable', 'string', 'max:191'],
            'training_packages' => ['required', 'array', 'min:1'],
            'training_packages.*' => ['required', Rule::in(['t1', 't2', 't3', 't4'])],
        ], $this->selectedIncubateesRules($asDraft, $trainingPackage), $this->attendanceMediaValidationRules());

        if (Schema::hasColumn('training_packages', 'workshop_delivery')) {
            $updateRules['workshop_delivery'] = ['required', Rule::in(['virtual', 'physical'])];
        }

        $validated = $request->validate($updateRules, $this->selectedIncubateesMessages());

        $districtId = (int) ($trainingPackage->district_id ?: 0);
        $selectedResult = $this->resolveSelectedIncubatees(
            $districtId,
            (array) ($validated['selected_incubatees'] ?? []),
            $asDraft,
            'One or more selected incubatees are invalid for this district.',
            $trainingPackage,
        );
        if ($selectedResult instanceof RedirectResponse) {
            return $selectedResult;
        }
        [$selectedIds, $snapshots] = $selectedResult;

        $trainingPackage->loadMissing('monthSession');
        if ($trainingPackage->monthSession) {
            try {
                $this->monthSessions->assertSessionDateMatchesSlot($trainingPackage->monthSession, (string) $validated['session_date']);
            } catch (\Illuminate\Validation\ValidationException $exception) {
                return back()->withInput()->withErrors($exception->errors());
            }
        }

        $selectedModules = collect((array) $validated['training_packages'])
            ->map(fn ($m): string => strtolower(trim((string) $m)))
            ->filter(fn (string $m): bool => in_array($m, ['t1', 't2', 't3', 't4'], true))
            ->unique()
            ->values();

        if ($request->hasFile('attendance_media')) {
            $this->deleteExistingMediaFiles($trainingPackage);
            $mediaItems = [];
            foreach ((array) $request->file('attendance_media', []) as $media) {
                if (! $media) {
                    continue;
                }
                $mediaPath = $media->store('training-package-attendance-media');
                $mime = (string) ($media->getClientMimeType() ?? '');
                $type = Str::startsWith($mime, 'image/')
                    ? 'image'
                    : (Str::startsWith($mime, 'video/') ? 'video' : 'document');
                $mediaItems[] = [
                    'path' => $mediaPath,
                    'original_name' => (string) $media->getClientOriginalName(),
                    'mime' => $mime,
                    'size_bytes' => (int) ($media->getSize() ?? 0),
                    'type' => $type,
                ];
            }
            $trainingPackage->attendance_media_json = $mediaItems;
        }

        $trainingPackage->event_date = $validated['session_date'];
        $trainingPackage->block = null;
        $trainingPackage->training_batch_name = trim((string) ($validated['training_batch_name'] ?? '')) ?: null;
        if (Schema::hasColumn('training_packages', 'workshop_delivery')) {
            $trainingPackage->workshop_delivery = (string) $validated['workshop_delivery'];
        }
        $trainingPackage->training_packages = $selectedModules->all();
        if (Schema::hasColumn('training_packages', 'training_package')) {
            $trainingPackage->training_package = (string) ($selectedModules->first() ?? 't1');
        }
        $trainingPackage->selected_incubatee_ids = $selectedIds->all();
        $trainingPackage->selected_incubatees_snapshot = $snapshots->all();
        if (Schema::hasColumn('training_packages', 'is_draft')) {
            $trainingPackage->is_draft = $asDraft;
        }
        $trainingPackage->save();

        if ($asDraft) {
            return redirect()
                ->route('staff.training-packages.edit', $trainingPackage)
                ->with('status', 'Draft saved. Add more incubatees and submit when you have at least '.TrainingPackage::MIN_ATTENDEES.'.');
        }

        return redirect()
            ->route('staff.training-packages.dashboard')
            ->with('status', 'Training package attendance submitted.');
    }

    public function downloadAttachment(Request $request, TrainingPackage $trainingPackage): StreamedResponse
    {
        $this->assertCanAccessRecord($request->user()->role, (int) ($request->user()->district_id ?: 0), $trainingPackage);

        // Keep attachment paths private. Only accept an index into this authorised record.
        $index = filter_var($request->query('index', 0), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        abort_if($index === false, 404);
        $media = collect((array) $trainingPackage->attendance_media_json)->get($index);
        abort_if(! is_array($media), 404);
        $path = (string) ($media['path'] ?? '');
        abort_unless(preg_match('#^training-package-attendance-media/[A-Za-z0-9_-]+\.[A-Za-z0-9]+$#D', $path), 404);
        abort_unless(Storage::exists($path), 404);

        $filename = basename(str_replace('\\', '/', (string) ($media['original_name'] ?? basename($path))));
        $filename = preg_replace('/[\x00-\x1F\x7F]/', '', $filename) ?: basename($path);
        $mime = (string) (Storage::mimeType($path) ?: 'application/octet-stream');
        $headers = [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ];

        // Never render arbitrary uploaded content (including SVG/HTML) in the app origin.
        if ($request->boolean('inline') && in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
            return Storage::response($path, $filename, $headers + ['Content-Type' => $mime], 'inline');
        }

        return Storage::download($path, $filename, $headers + ['Content-Type' => 'application/octet-stream']);
    }

    private function onboardedIncubateesForDistrict(int $districtId, string $search = ''): Collection
    {
        if ($districtId <= 0) {
            return collect();
        }

        return $this->onboardedPhase3ApplicantsForDistrict($districtId, $search)
            ->sortBy(fn (array $row): string => mb_strtolower((string) ($row['name'] ?? '')))
            ->values();
    }

    private function onboardedPhase3ApplicantsForDistrict(int $districtId, string $search = ''): Collection
    {
        $payloadValue = fn (string $path): string => DB::connection()->getDriverName() === 'sqlite'
            ? "json_extract(cs.payload, '$.{$path}')"
            : "JSON_UNQUOTE(JSON_EXTRACT(cs.payload, '$.{$path}'))";

        $query = DB::table('onboarding_batch_cfa as obc')
            ->join('onboarding_batches as ob', 'ob.id', '=', 'obc.onboarding_batch_id')
            ->join('cfa_submissions as cs', 'cs.id', '=', 'obc.cfa_submission_id')
            ->where('ob.status', 'locked')
            ->whereNotNull('ob.locked_at')
            ->where('cs.district_id', $districtId)
            ->selectRaw("
                cs.id as incubatee_id,
                cs.source as cfa_source,
                cs.applicant_name as name,
                cs.application_no as application_no,
                cs.phone as phone,
                {$payloadValue('gender')} as gender,
                {$payloadValue('village')} as village,
                {$payloadValue('block')} as block_name,
                ob.id as onboarding_batch_id,
                ob.name as onboarding_batch_name
            ");

        if ($search !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
            $query->where(function ($q) use ($like): void {
                $q->where('cs.applicant_name', 'like', $like)
                    ->orWhere('cs.application_no', 'like', $like)
                    ->orWhere('cs.phone', 'like', $like);
            });
        }

        $rows = $query
            ->orderByDesc('obc.created_at')
            ->get()
            ->map(fn ($row): array => [
                'incubatee_id' => (int) $row->incubatee_id,
                'source' => 'phase3',
                '_cfa_source' => strtolower(trim((string) ($row->cfa_source ?? ''))),
                'name' => (string) ($row->name ?? ''),
                'application_no' => (string) ($row->application_no ?? ''),
                'phone' => (string) ($row->phone ?? ''),
                'gender' => (string) ($row->gender ?? ''),
                'village' => (string) ($row->village ?? ''),
                'block_name' => (string) ($row->block_name ?? ''),
                'onboarding_batch_id' => (int) ($row->onboarding_batch_id ?? 0),
                'onboarding_batch_name' => (string) ($row->onboarding_batch_name ?? ''),
            ])
            ->unique('incubatee_id')
            ->values();

        return $this->enrichLegacyApplicantLocations($rows);
    }

    /**
     * Mirrored Phase 2 CFA rows only carry partial legacy data in the local payload. Resolve their
     * authoritative block/village from rbiphase2.rbi_applicant_details via application number.
     */
    private function enrichLegacyApplicantLocations(Collection $rows): Collection
    {
        $legacyApplicationNumbers = $rows
            ->filter(fn (array $row): bool => in_array(
                (string) ($row['_cfa_source'] ?? ''),
                ['legacy_phase2', 'rbiphase2'],
                true
            ))
            ->pluck('application_no')
            ->map(fn ($number): string => trim((string) $number))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $legacyDetails = $legacyApplicationNumbers === []
            ? []
            : $this->legacyApplications->applicantSnapshotsByLegacyApplicationNumbers($legacyApplicationNumbers);

        return $rows
            ->map(function (array $row) use ($legacyDetails): array {
                $isLegacy = in_array(
                    (string) ($row['_cfa_source'] ?? ''),
                    ['legacy_phase2', 'rbiphase2'],
                    true
                );

                if ($isLegacy) {
                    $applicationNumber = mb_strtolower(trim((string) ($row['application_no'] ?? '')));
                    $details = $legacyDetails[$applicationNumber] ?? null;

                    if (is_array($details)) {
                        $legacyBlock = trim((string) ($details['block_name'] ?? ''));
                        $legacyVillage = trim((string) ($details['village'] ?? ''));

                        if ($legacyBlock !== '') {
                            $row['block_name'] = $legacyBlock;
                        }
                        if ($legacyVillage !== '') {
                            $row['village'] = $legacyVillage;
                        }
                    }
                }

                unset($row['_cfa_source']);

                return $row;
            })
            ->values();
    }

    private function onboardedIncubateesCountForDistrict(int $districtId): int
    {
        if ($districtId <= 0) {
            return 0;
        }

        return $this->onboardedPhase3ApplicantCountForDistrict($districtId);
    }

    private function onboardedPhase3ApplicantCountForDistrict(int $districtId): int
    {
        return (int) DB::table('onboarding_batch_cfa as obc')
            ->join('onboarding_batches as ob', 'ob.id', '=', 'obc.onboarding_batch_id')
            ->join('cfa_submissions as cs', 'cs.id', '=', 'obc.cfa_submission_id')
            ->where('ob.status', 'locked')
            ->whereNotNull('ob.locked_at')
            ->where('cs.district_id', $districtId)
            ->distinct('cs.id')
            ->count('cs.id');
    }

    /**
     * @param  list<int|string>  $rawIds
     */
    private function normalizeSelectedIncubateeIds(array $rawIds): Collection
    {
        return collect($rawIds)
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id !== 0)
            ->unique()
            ->values();
    }

    private function snapshotsForSelectedIncubatees(int $districtId, Collection $selectedIds): Collection
    {
        $snapshotMap = $this->onboardedIncubateesForDistrict($districtId)
            ->keyBy(fn (array $row): int => (int) $row['incubatee_id']);

        return $selectedIds
            ->map(fn (int $id): ?array => $snapshotMap->get($id))
            ->filter()
            ->values();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function enrichedApplicantSnapshots(TrainingPackage $trainingPackage): array
    {
        $snapshots = collect((array) $trainingPackage->selected_incubatees_snapshot)
            ->map(fn ($snap): array => is_array($snap) ? $snap : [])
            ->values();

        $legacyApplicationIds = [];
        $legacyApplicationNumbers = [];

        foreach ($snapshots as $snap) {
            if (! $this->snapshotNeedsLegacyDetailEnrichment($snap)) {
                continue;
            }

            $legacyApplicationId = $this->legacyApplicationIdFromSnapshot($snap);
            if ($legacyApplicationId > 0) {
                $legacyApplicationIds[] = $legacyApplicationId;
            }

            $incubateeId = (int) ($snap['incubatee_id'] ?? 0);
            if ($incubateeId > 0) {
                $legacyApplicationIds[] = $incubateeId;
            }

            $applicationNumber = trim((string) ($snap['application_no'] ?? ''));
            if ($applicationNumber !== '') {
                $legacyApplicationNumbers[] = $applicationNumber;
            }
        }

        // Scope legacy ID lookups to applicants belonging to this training package's district so
        // that a legacy applicant from a different district can never be merged into this record.
        $packageDistrictId = (int) ($trainingPackage->district_id ?: 0);
        if ($legacyApplicationIds !== [] && $packageDistrictId > 0) {
            $allowedLegacyIds = $this->legacyApplications->legacyApplicationIdsInLaravelDistrict($packageDistrictId);
            $legacyApplicationIds = array_values(array_intersect($legacyApplicationIds, $allowedLegacyIds));
        }

        $legacyDetailsById = $this->legacyApplications->applicantSnapshotsByLegacyApplicationIds($legacyApplicationIds);
        $legacyDetailsByApplicationNumber = $this->legacyApplications->applicantSnapshotsByLegacyApplicationNumbers($legacyApplicationNumbers);

        return $snapshots
            ->map(function (array $snap) use ($legacyDetailsById, $legacyDetailsByApplicationNumber): array {
                if (! $this->snapshotNeedsLegacyDetailEnrichment($snap)) {
                    return $snap;
                }

                $details = $this->resolveLegacyApplicantDetails($snap, $legacyDetailsById, $legacyDetailsByApplicationNumber);
                if ($details === null) {
                    return $snap;
                }

                return $this->mergeLegacyApplicantDetailsIntoSnapshot($snap, $details);
            })
            ->all();
    }

    private function isLegacyPhase2ApplicantSnapshot(array $snap): bool
    {
        return ($snap['source'] ?? '') === 'legacy_phase2' || (int) ($snap['incubatee_id'] ?? 0) < 0;
    }

    private function snapshotNeedsLegacyDetailEnrichment(array $snap): bool
    {
        if ($this->isLegacyPhase2ApplicantSnapshot($snap)) {
            return true;
        }

        foreach (['gender', 'village', 'block_name'] as $field) {
            if (trim((string) ($snap[$field] ?? '')) === '') {
                return true;
            }
        }

        return false;
    }

    private function legacyApplicationIdFromSnapshot(array $snap): int
    {
        $legacyApplicationId = (int) ($snap['legacy_application_id'] ?? 0);
        if ($legacyApplicationId > 0) {
            return $legacyApplicationId;
        }

        $incubateeId = (int) ($snap['incubatee_id'] ?? 0);

        return $incubateeId < 0 ? abs($incubateeId) : 0;
    }

    /**
     * @param  array<int, array<string, string>>  $legacyDetailsById
     * @param  array<string, array<string, mixed>>  $legacyDetailsByApplicationNumber
     * @return array<string, mixed>|null
     */
    private function resolveLegacyApplicantDetails(
        array $snap,
        array $legacyDetailsById,
        array $legacyDetailsByApplicationNumber,
    ): ?array {
        $legacyApplicationId = $this->legacyApplicationIdFromSnapshot($snap);
        if ($legacyApplicationId > 0 && isset($legacyDetailsById[$legacyApplicationId])) {
            return array_merge(
                ['legacy_application_id' => $legacyApplicationId],
                $legacyDetailsById[$legacyApplicationId]
            );
        }

        $incubateeId = (int) ($snap['incubatee_id'] ?? 0);
        if ($incubateeId > 0 && isset($legacyDetailsById[$incubateeId])) {
            return array_merge(
                ['legacy_application_id' => $incubateeId],
                $legacyDetailsById[$incubateeId]
            );
        }

        $applicationNumber = mb_strtolower(trim((string) ($snap['application_no'] ?? '')));
        if ($applicationNumber !== '' && isset($legacyDetailsByApplicationNumber[$applicationNumber])) {
            return $legacyDetailsByApplicationNumber[$applicationNumber];
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $snap
     * @param  array<string, mixed>  $details
     * @return array<string, mixed>
     */
    private function mergeLegacyApplicantDetailsIntoSnapshot(array $snap, array $details): array
    {
        foreach (['name', 'application_no', 'phone', 'gender', 'village', 'block_name'] as $field) {
            $detailValue = trim((string) ($details[$field] ?? ''));
            if ($detailValue !== '') {
                $snap[$field] = $detailValue;
            }
        }

        $legacyApplicationId = (int) ($details['legacy_application_id'] ?? 0);
        if ($legacyApplicationId > 0) {
            $snap['legacy_application_id'] = $legacyApplicationId;
            $snap['incubatee_id'] = -1 * $legacyApplicationId;
        }

        $snap['source'] = 'legacy_phase2';

        return $snap;
    }

    /**
     * @return array{event_year: string, event_month: string}
     */
    private function applyEventPeriodFilter($query, Request $request): array
    {
        $eventYear = $request->filled('event_year') ? (int) $request->query('event_year') : null;
        $eventMonth = $request->filled('event_month') ? max(1, min(12, (int) $request->query('event_month'))) : null;

        if ($eventYear !== null && $eventMonth !== null) {
            $query->whereYear('event_date', $eventYear)->whereMonth('event_date', $eventMonth);
        } elseif ($eventYear !== null) {
            $query->whereYear('event_date', $eventYear);
        } elseif ($eventMonth !== null) {
            $query->whereMonth('event_date', $eventMonth);
        }

        return [
            'event_year' => $eventYear !== null ? (string) $eventYear : '',
            'event_month' => $eventMonth !== null ? (string) $eventMonth : '',
        ];
    }

    /**
     * @return list<int>
     */
    private function trainingPackageYearOptions(): array
    {
        return range((int) now()->year + 1, 2000);
    }

    /**
     * @return Collection<int, string>
     */
    private function trainingPackageMonthOptions(int $calendarYear): Collection
    {
        return collect(range(1, 12))->mapWithKeys(
            fn (int $month): array => [$month => now()->setDate($calendarYear, $month, 1)->format('F')]
        );
    }

    private function deleteExistingMediaFiles(TrainingPackage $trainingPackage): void
    {
        foreach ((array) $trainingPackage->attendance_media_json as $media) {
            if (! is_array($media)) {
                continue;
            }
            $path = (string) ($media['path'] ?? '');
            if ($path !== '' && Storage::exists($path)) {
                Storage::delete($path);
            }
        }
    }

    private function mergeLegacyTrainingPackageColumn(array &$attributes, Collection $selectedModules): void
    {
        if (! Schema::hasColumn('training_packages', 'training_package')) {
            return;
        }

        $attributes['training_package'] = (string) ($selectedModules->first() ?? 't1');
    }

    private function applyTrainingPackageFilter($query, Request $request): string
    {
        $package = trim((string) $request->query('training_package', ''));
        if (! in_array($package, ['t1', 't2', 't3', 't4'], true)) {
            return '';
        }

        $hasLegacyColumn = Schema::hasColumn('training_packages', 'training_package');
        $query->where(function ($q) use ($package, $hasLegacyColumn): void {
            if ($hasLegacyColumn) {
                $q->where('training_package', $package);
            }

            if ($hasLegacyColumn) {
                $q->orWhereJsonContains('training_packages', $package);
            } else {
                $q->whereJsonContains('training_packages', $package);
            }
        });

        return $package;
    }

    /**
     * @return array{
     *     monthPlanningEnabled:bool,
     *     planYear:int,
     *     planMonth:int,
     *     monthSlots:\Illuminate\Support\Collection,
     *     monthExtraSlots:\Illuminate\Support\Collection,
     *     monthSummary:array{required:int,filled:int,remaining:int,extra_filled:int},
     *     monthOptions:\Illuminate\Support\Collection
     * }
     */
    private function monthPlanViewData(int $districtId, Request $request): array
    {
        $monthPlanningEnabled = Schema::hasTable('training_package_month_sessions');
        $planYear = (int) $request->query('plan_year', now()->year);
        $planMonth = max(1, min(12, (int) $request->query('plan_month', now()->month)));

        $monthSlots = $monthPlanningEnabled
            ? $this->monthSessions->slotsForDistrictMonth($districtId, $planYear, $planMonth)
            : collect();

        $monthExtraSlots = $monthPlanningEnabled
            ? $this->monthSessions->extraSlotsForDistrictMonth($districtId, $planYear, $planMonth)
            : collect();

        $monthSummary = $monthPlanningEnabled
            ? $this->monthSessions->districtMonthSummary($districtId, $planYear, $planMonth)
            : ['required' => 0, 'filled' => 0, 'remaining' => 0, 'extra_filled' => 0];

        $monthOptions = collect(range(1, 12))->mapWithKeys(fn (int $month): array => [
            $month => now()->setDate($planYear, $month, 1)->format('F'),
        ]);

        return [
            'monthPlanningEnabled' => $monthPlanningEnabled,
            'extraSessionsEnabled' => $this->extraSessionsEnabled(),
            'planYear' => $planYear,
            'planMonth' => $planMonth,
            'monthSlots' => $monthSlots,
            'monthExtraSlots' => $monthExtraSlots,
            'monthSummary' => $monthSummary,
            'monthOptions' => $monthOptions,
        ];
    }

    /**
     * Batch-enrich missing/empty genders in the in-memory snapshots of a collection of training
     * package rows, mirroring the same logic used by enrichedApplicantSnapshots() on the show page.
     *
     * Covers two cases:
     *   – Phase 2 applicants (incubatee_id < 0): always re-fetch from legacy DB.
     *   – Phase 3 applicants with empty stored gender: look up by application_no in legacy DB.
     *
     * Only TWO legacy-DB queries are made for the whole collection (one by ID, one by application_no)
     * regardless of how many rows are on the page. Model instances are mutated in memory only —
     * nothing is written to the database.
     *
     * @param  \Illuminate\Support\Collection<int, TrainingPackage>  $rows
     */
    private function enrichSnapshotGenders(Collection $rows): void
    {
        if (! $this->legacyApplications->legacyDbAvailable()) {
            return;
        }

        $legacyIds = [];
        $applicationNumbers = [];

        foreach ($rows as $row) {
            foreach ((array) ($row->selected_incubatees_snapshot ?? []) as $snap) {
                if (! is_array($snap)) {
                    continue;
                }

                $incubateeId = (int) ($snap['incubatee_id'] ?? 0);
                $storedGender = trim((string) ($snap['gender'] ?? ''));

                if ($incubateeId < 0) {
                    // Phase 2 applicant — always enrich from legacy DB.
                    $legacyIds[] = abs($incubateeId);
                } elseif ($storedGender === '') {
                    // Phase 3 applicant with no stored gender — try legacy lookup by application_no.
                    // Also try positive incubatee_id as a legacy ID (mirrors show-page behaviour).
                    if ($incubateeId > 0) {
                        $legacyIds[] = $incubateeId;
                    }
                    $appNo = trim((string) ($snap['application_no'] ?? ''));
                    if ($appNo !== '') {
                        $applicationNumbers[] = $appNo;
                    }
                }
            }
        }

        $legacyDetailsById = $legacyIds !== []
            ? $this->legacyApplications->applicantSnapshotsByLegacyApplicationIds(
                array_values(array_unique($legacyIds))
            )
            : [];

        $legacyDetailsByAppNo = $applicationNumbers !== []
            ? $this->legacyApplications->applicantSnapshotsByLegacyApplicationNumbers(
                array_values(array_unique($applicationNumbers))
            )
            : [];

        if ($legacyDetailsById === [] && $legacyDetailsByAppNo === []) {
            return;
        }

        foreach ($rows as $row) {
            $snapshots = (array) ($row->selected_incubatees_snapshot ?? []);
            $changed = false;

            foreach ($snapshots as $i => $snap) {
                if (! is_array($snap)) {
                    continue;
                }

                $incubateeId = (int) ($snap['incubatee_id'] ?? 0);
                $storedGender = trim((string) ($snap['gender'] ?? ''));
                $needsEnrichment = $incubateeId < 0 || $storedGender === '';

                if (! $needsEnrichment) {
                    continue;
                }

                $enrichedGender = '';

                // Phase 2: lookup by abs(incubatee_id) as legacy application ID.
                if ($incubateeId < 0) {
                    $enrichedGender = (string) ($legacyDetailsById[abs($incubateeId)]['gender'] ?? '');
                }

                // Phase 3 fallback: try positive incubatee_id as legacy application ID.
                if ($enrichedGender === '' && $incubateeId > 0) {
                    $enrichedGender = (string) ($legacyDetailsById[$incubateeId]['gender'] ?? '');
                }

                // Last resort: lookup by application_no.
                if ($enrichedGender === '') {
                    $appNoKey = mb_strtolower(trim((string) ($snap['application_no'] ?? '')));
                    if ($appNoKey !== '') {
                        $enrichedGender = (string) ($legacyDetailsByAppNo[$appNoKey]['gender'] ?? '');
                    }
                }

                if ($enrichedGender !== '' && $enrichedGender !== $storedGender) {
                    $snapshots[$i]['gender'] = $enrichedGender;
                    $changed = true;
                }
            }

            if ($changed) {
                $row->selected_incubatees_snapshot = $snapshots;
            }
        }
    }

    private function exportRouteForRole(string $role): string
    {
        return match ($role) {
            'state_admin' => 'admin.training-packages.export',
            'state_staff' => 'spoc.training-packages.export',
            default => 'staff.training-packages.export',
        };
    }

    private function isSaveAsDraft(Request $request, ?TrainingPackage $existing = null): bool
    {
        if ($existing !== null && ! $existing->isDraft()) {
            return false;
        }

        return $request->boolean('save_as_draft');
    }

    /**
     * @return array<string, list<string>>
     */
    private function selectedIncubateesRules(bool $asDraft, ?TrainingPackage $existing = null): array
    {
        if ($asDraft) {
            return [
                'selected_incubatees' => ['nullable', 'array'],
                'selected_incubatees.*' => ['integer', 'not_in:0'],
            ];
        }

        if ($existing !== null && ! $existing->isDraft()) {
            return [
                'selected_incubatees' => ['required', 'array', 'min:1'],
                'selected_incubatees.*' => ['integer', 'not_in:0'],
            ];
        }

        return [
            'selected_incubatees' => ['required', 'array', 'min:'.TrainingPackage::MIN_ATTENDEES],
            'selected_incubatees.*' => ['integer', 'not_in:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function selectedIncubateesMessages(): array
    {
        $min = TrainingPackage::MIN_ATTENDEES;

        return [
            'selected_incubatees.required' => "Select at least {$min} incubatees to submit. Save draft if you need to add more later.",
            'selected_incubatees.min' => "Select at least {$min} incubatees to submit. Save draft if you need to add more later.",
        ];
    }

    /**
     * @param  array<int, mixed>  $rawIds
     * @return RedirectResponse|array{0: Collection<int, int>, 1: Collection<int, array<string, mixed>>}
     */
    private function resolveSelectedIncubatees(
        int $districtId,
        array $rawIds,
        bool $asDraft,
        string $invalidMessage = 'One or more selected incubatees are invalid for your district.',
        ?TrainingPackage $existing = null,
    ): RedirectResponse|array {
        $selectedIds = $this->normalizeSelectedIncubateeIds($rawIds);
        $enforceMin = ! $asDraft && ($existing === null || $existing->isDraft());

        if ($selectedIds->isEmpty()) {
            if ($asDraft) {
                return [$selectedIds, collect()];
            }

            return back()->withInput()->withErrors([
                'selected_incubatees' => $enforceMin
                    ? $this->selectedIncubateesMessages()['selected_incubatees.min']
                    : 'Select at least one incubatee.',
            ]);
        }

        $snapshots = $this->snapshotsForSelectedIncubatees($districtId, $selectedIds);
        if ($snapshots->isEmpty() || $snapshots->count() !== $selectedIds->count()) {
            return back()->withInput()->withErrors(['selected_incubatees' => $invalidMessage]);
        }

        if ($enforceMin && $selectedIds->count() < TrainingPackage::MIN_ATTENDEES) {
            return back()->withInput()->withErrors([
                'selected_incubatees' => $this->selectedIncubateesMessages()['selected_incubatees.min'],
            ]);
        }

        return [$selectedIds, $snapshots];
    }

    private function excludeDraftsFromQuery($query): void
    {
        if (! Schema::hasColumn('training_packages', 'is_draft')) {
            return;
        }

        $query->where(function ($q): void {
            $q->where('is_draft', false)->orWhereNull('is_draft');
        });
    }

    private function canSubmit(string $role): bool
    {
        return $role === 'district_staff';
    }

    private function canViewDashboard(string $role): bool
    {
        return in_array($role, ['district_staff', 'state_staff', 'state_admin'], true);
    }

    private function assertCanEdit(TrainingPackage $row, int $userId): void
    {
        abort_unless((int) $row->submitted_by_user_id === $userId, 403);
    }

    private function assertCanAccessRecord(string $role, int $userDistrictId, TrainingPackage $row): void
    {
        if ($role === 'state_admin' || $role === 'state_staff') {
            return;
        }

        if ($role === 'district_staff' && (int) ($row->district_id ?: 0) === $userDistrictId) {
            return;
        }

        abort(403);
    }
}
