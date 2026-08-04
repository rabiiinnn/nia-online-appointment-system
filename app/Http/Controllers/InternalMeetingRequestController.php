<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Holiday;
use App\Models\InternalMeetingRequest;
use App\Models\User;
use App\Services\InternalRequestNotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InternalMeetingRequestController extends Controller
{
    public function __construct(private readonly InternalRequestNotificationService $notifications) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $scope = $request->query('scope', 'incoming');

        $requests = InternalMeetingRequest::query()
            ->with(['requester', 'targetDepartment', 'targetUser', 'responder'])
            ->when($scope === 'sent', fn ($query) => $query->where('requester_id', $user->id))
            ->when($scope !== 'sent', fn ($query) => $this->scopeIncomingRequests($query, $user))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $summary = [
            'incoming_pending' => InternalMeetingRequest::query()
                ->where('status', 'pending')
                ->tap(fn ($query) => $this->scopeIncomingRequests($query, $user))
                ->count(),
            'sent_pending' => InternalMeetingRequest::where('requester_id', $user->id)
                ->where('status', 'pending')
                ->count(),
        ];

        return view('internal-requests.index', compact('requests', 'scope', 'summary'));
    }

    public function create()
    {
        $departments = Department::active()->orderBy('name')->get();
        $employees = User::with('department')
            ->where('is_active', true)
            ->where('id', '!=', auth()->id())
            ->orderBy('name')
            ->get();

        return view('internal-requests.create', compact('departments', 'employees'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'target_department_id' => ['required', 'exists:departments,id'],
            'target_user_id' => [
                'nullable',
                'exists:users,id',
                function ($attribute, $value, $fail) use ($request) {
                    if (! $value) {
                        return;
                    }

                    $validTarget = User::where('id', $value)
                        ->where('is_active', true)
                        ->where('department_id', $request->target_department_id)
                        ->exists();

                    if (! $validTarget) {
                        $fail('Please choose an active employee from the selected department.');
                    }
                },
            ],
            'meeting_date' => ['required', 'date', 'after_or_equal:today'],
            'meeting_time' => ['nullable', 'date_format:H:i'],
            'subject' => ['required', 'string', 'max:255'],
            'agenda' => ['required', 'string', 'max:1500'],
            'priority' => ['required', Rule::in(['normal', 'high', 'urgent'])],
        ]);
        $this->ensureDateIsOpen($validated['meeting_date']);

        $internalRequest = InternalMeetingRequest::create([
            ...$validated,
            'requester_id' => $request->user()->id,
            'status' => 'pending',
        ]);

        $this->recordActivity(
            $internalRequest,
            'created',
            'Internal meeting request created',
            'Request submitted for review.',
            $request->user(),
            [
                'target_department_id' => $validated['target_department_id'],
                'target_user_id' => $validated['target_user_id'] ?? null,
            ]
        );

        $this->notifications->requested($internalRequest->fresh(['requester', 'targetUser']), $request->user());

        return redirect()
            ->route('internal-requests.index', ['scope' => 'sent'])
            ->with('success', 'Internal meeting request sent successfully.');
    }

    public function show(InternalMeetingRequest $internalRequest)
    {
        $this->authorizeRequestVisible($internalRequest, auth()->user());
        $internalRequest->load(['requester.department', 'targetDepartment', 'targetUser', 'responder', 'activities.actor']);
        $employees = User::where('is_active', true)
            ->where('department_id', $internalRequest->target_department_id)
            ->where('id', '!=', $internalRequest->target_user_id)
            ->orderBy('name')
            ->get();
        $canManage = $this->canManageRequest($internalRequest, auth()->user());

        return view('internal-requests.show', compact('internalRequest', 'employees', 'canManage'));
    }

    public function updateStatus(Request $request, InternalMeetingRequest $internalRequest)
    {
        $this->authorizeRequestManageable($internalRequest, $request->user());

        $validated = $request->validate([
            'status' => ['required', Rule::in(['accepted', 'rejected', 'completed'])],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $internalRequest = DB::transaction(function () use ($internalRequest, $request, $validated) {
            $lockedRequest = InternalMeetingRequest::whereKey($internalRequest->id)
                ->lockForUpdate()
                ->firstOrFail();
            $this->authorizeRequestManageable($lockedRequest, $request->user());
            $this->ensureStatusTransition($lockedRequest, $validated['status']);

            if ($validated['status'] === 'accepted') {
                if (! $lockedRequest->target_user_id || ! $lockedRequest->meeting_time) {
                    throw ValidationException::withMessages([
                        'status' => 'Assign the request to a specific employee and choose a generated meeting time before accepting it.',
                    ]);
                }

                $department = Department::whereKey($lockedRequest->target_department_id)
                    ->lockForUpdate()
                    ->firstOrFail();
                $lockedRequest->setRelation('targetDepartment', $department);
                $this->ensureTargetScheduleIsAvailable(
                    $lockedRequest,
                    $lockedRequest->meeting_date->toDateString(),
                    Carbon::parse($lockedRequest->meeting_time)->format('H:i')
                );
            }

            $lockedRequest->update([
                'status' => $validated['status'],
                'remarks' => $validated['remarks'] ?? $lockedRequest->remarks,
                'responded_by' => $request->user()->id,
                'responded_at' => now(),
            ]);

            $this->recordActivity(
                $lockedRequest,
                $validated['status'],
                'Internal request '.str_replace('_', ' ', $validated['status']),
                $validated['remarks'] ?? 'Status updated.',
                $request->user(),
                ['status' => $validated['status']]
            );

            return $lockedRequest;
        });

        $this->notifications->statusChanged(
            $internalRequest->fresh(['requester', 'targetUser']),
            $request->user()
        );

        return back()->with('success', 'Internal request updated successfully.');
    }

    public function forward(Request $request, InternalMeetingRequest $internalRequest)
    {
        $this->authorizeRequestManageable($internalRequest, $request->user());
        $this->ensureRequestIsOpen($internalRequest);

        $validated = $request->validate([
            'target_user_id' => [
                'required',
                'exists:users,id',
                function ($attribute, $value, $fail) use ($internalRequest) {
                    $validTarget = User::where('id', $value)
                        ->where('is_active', true)
                        ->where('department_id', $internalRequest->target_department_id)
                        ->exists();

                    if (! $validTarget) {
                        $fail('Please choose an active employee from this department.');
                    }
                },
            ],
            'remarks' => ['required', 'string', 'max:1000'],
        ]);

        $previousTarget = $internalRequest->targetUser;
        $newTarget = User::findOrFail($validated['target_user_id']);

        $internalRequest->update([
            'target_user_id' => $validated['target_user_id'],
            'status' => 'forwarded',
            'remarks' => $validated['remarks'],
            'responded_by' => $request->user()->id,
            'responded_at' => now(),
        ]);

        $this->recordActivity(
            $internalRequest,
            'forwarded',
            'Internal request forwarded',
            $validated['remarks'],
            $request->user(),
            [
                'from_user_id' => $previousTarget?->id,
                'from_user_name' => $previousTarget?->name,
                'to_user_id' => $newTarget->id,
                'to_user_name' => $newTarget->name,
            ]
        );

        $this->notifications->forwarded(
            $internalRequest->fresh(['requester', 'targetUser']),
            $request->user()
        );

        return back()->with('success', 'Internal request forwarded successfully.');
    }

    public function reschedule(Request $request, InternalMeetingRequest $internalRequest)
    {
        $this->authorizeRequestManageable($internalRequest, $request->user());
        $this->ensureRequestIsOpen($internalRequest);

        $validated = $request->validate([
            'meeting_date' => ['required', 'date', 'after_or_equal:today'],
            'meeting_time' => ['required', 'date_format:H:i'],
            'remarks' => ['required', 'string', 'max:1000'],
        ]);

        $internalRequest = DB::transaction(function () use ($internalRequest, $request, $validated) {
            $lockedRequest = InternalMeetingRequest::whereKey($internalRequest->id)
                ->lockForUpdate()
                ->firstOrFail();
            $this->authorizeRequestManageable($lockedRequest, $request->user());
            $this->ensureRequestIsOpen($lockedRequest);

            $department = Department::whereKey($lockedRequest->target_department_id)
                ->lockForUpdate()
                ->firstOrFail();
            $lockedRequest->setRelation('targetDepartment', $department);

            $this->ensureDateIsOpen($validated['meeting_date']);
            $this->ensureTargetScheduleIsAvailable(
                $lockedRequest,
                $validated['meeting_date'],
                $validated['meeting_time']
            );

            $currentTime = $lockedRequest->meeting_time
                ? Carbon::parse($lockedRequest->meeting_time)->format('H:i')
                : null;
            if ($lockedRequest->meeting_date->toDateString() === $validated['meeting_date']
                && $currentTime === $validated['meeting_time']) {
                throw ValidationException::withMessages([
                    'meeting_time' => 'Choose a different meeting date or time.',
                ]);
            }

            $lockedRequest->update([
                'meeting_date' => $validated['meeting_date'],
                'meeting_time' => $validated['meeting_time'],
                'status' => 'rescheduled',
                'remarks' => $validated['remarks'],
                'responded_by' => $request->user()->id,
                'responded_at' => now(),
            ]);

            $this->recordActivity(
                $lockedRequest,
                'rescheduled',
                'Internal request rescheduled',
                $validated['remarks'],
                $request->user(),
                [
                    'meeting_date' => $validated['meeting_date'],
                    'meeting_time' => $validated['meeting_time'],
                ]
            );

            return $lockedRequest;
        });

        $this->notifications->statusChanged(
            $internalRequest->fresh(['requester', 'targetUser']),
            $request->user()
        );

        return back()->with('success', 'Internal request rescheduled successfully.');
    }

    public function slots(Request $request, InternalMeetingRequest $internalRequest)
    {
        $this->authorizeRequestManageable($internalRequest, $request->user());
        $this->ensureRequestIsOpen($internalRequest);

        $validated = $request->validate([
            'date' => ['required', 'date', 'after_or_equal:today'],
        ]);
        $this->ensureDateIsOpen($validated['date']);

        $internalRequest->loadMissing('targetDepartment');
        $slots = $internalRequest->targetDepartment->getAvailableSlots(
            $validated['date'],
            null,
            $internalRequest->target_user_id,
            $internalRequest->id
        );

        return response()->json(['slots' => $slots]);
    }

    private function scopeIncomingRequests($query, User $user): void
    {
        if ($user->isAdmin()) {
            return;
        }

        $query->where(function ($query) use ($user) {
            $query->where('target_user_id', $user->id);

            if (($user->isDepartmentAdmin() || $user->isReceptionist()) && $user->department_id) {
                $query->orWhere('target_department_id', $user->department_id);
            }

            if ($user->isSecretary()) {
                $query->orWhereIn('target_user_id', $user->activeOfficerIds() ?: [0]);
            }
        });
    }

    private function authorizeRequestVisible(InternalMeetingRequest $request, User $user): void
    {
        if ($user->isAdmin() || $request->requester_id === $user->id || $request->target_user_id === $user->id) {
            return;
        }

        if (($user->isDepartmentAdmin() || $user->isReceptionist()) && $request->target_department_id === $user->department_id) {
            return;
        }

        if ($user->isSecretary() && in_array((int) $request->target_user_id, $user->activeOfficerIds(), true)) {
            return;
        }

        abort(403);
    }

    private function authorizeRequestManageable(InternalMeetingRequest $request, User $user): void
    {
        abort_unless($this->canManageRequest($request, $user), 403);
    }

    private function canManageRequest(InternalMeetingRequest $request, User $user): bool
    {
        if ($user->isAdmin() || (int) $request->target_user_id === (int) $user->id) {
            return true;
        }

        if (($user->isDepartmentAdmin() || $user->isReceptionist())
            && (int) $request->target_department_id === (int) $user->department_id) {
            return true;
        }

        return $user->isSecretary()
            && in_array((int) $request->target_user_id, $user->activeOfficerIds(), true);
    }

    private function ensureRequestIsOpen(InternalMeetingRequest $request): void
    {
        if (in_array($request->status, ['completed', 'rejected'], true)) {
            throw ValidationException::withMessages([
                'status' => 'A completed or rejected request cannot be changed.',
            ]);
        }
    }

    private function ensureStatusTransition(InternalMeetingRequest $request, string $newStatus): void
    {
        $allowed = match ($request->status) {
            'pending', 'forwarded', 'rescheduled' => ['accepted', 'rejected'],
            'accepted' => ['completed', 'rejected'],
            default => [],
        };

        if (! in_array($newStatus, $allowed, true)) {
            throw ValidationException::withMessages([
                'status' => 'That decision is not valid for the request’s current status.',
            ]);
        }
    }

    private function ensureDateIsOpen(string $date): void
    {
        if (Carbon::parse($date)->isSaturday()) {
            throw ValidationException::withMessages([
                'meeting_date' => 'NIA is closed on Saturdays.',
            ]);
        }

        $holiday = Holiday::active()->whereDate('holiday_date', $date)->first();
        if ($holiday) {
            throw ValidationException::withMessages([
                'meeting_date' => "NIA is closed on {$holiday->name_en}.",
            ]);
        }
    }

    private function ensureTargetScheduleIsAvailable(
        InternalMeetingRequest $request,
        string $date,
        string $time
    ): void {
        $request->loadMissing('targetDepartment');
        $slot = collect($request->targetDepartment->getAvailableSlots(
            $date,
            null,
            $request->target_user_id,
            $request->id
        ))->firstWhere('time', $time);

        if (! $slot || ! $slot['available']) {
            throw ValidationException::withMessages([
                'meeting_time' => 'Choose one of the generated available meeting slots.',
            ]);
        }
    }

    private function recordActivity(
        InternalMeetingRequest $internalRequest,
        string $action,
        string $title,
        ?string $description,
        ?User $actor,
        array $metadata = []
    ): void {
        $internalRequest->activities()->create([
            'actor_id' => $actor?->id,
            'action' => $action,
            'title' => $title,
            'description' => $description,
            'metadata' => $metadata ?: null,
        ]);
    }
}
