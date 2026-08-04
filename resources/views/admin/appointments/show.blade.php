<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800">
                    Appointment {{ $appointment->appointment_code }}
                </h2>
                <p class="text-sm text-gray-500">Detailed appointment record</p>
            </div>
            <a href="{{ route('admin.appointments.index') }}"
               class="inline-flex items-center justify-center px-4 py-2 rounded-lg border border-gray-200 text-sm text-gray-700 hover:bg-gray-50">
                Back to Appointments
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if(session('success'))
                <div class="bg-green-50 border border-green-200 text-green-700 rounded-lg p-4">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-4">
                    {{ session('error') }}
                </div>
            @endif

            @if(session('warning'))
                <div class="bg-yellow-50 border border-yellow-200 text-yellow-800 rounded-lg p-4">
                    {{ session('warning') }}
                </div>
            @endif

            <section class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="font-semibold text-gray-900">Appointment Information</h3>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium {{ $appointment->getStatusBadgeClass() }}">
                        {{ ucfirst(str_replace('_', ' ', $appointment->status)) }}
                    </span>
                </div>

                <div class="p-6 grid md:grid-cols-2 gap-5 text-sm">
                    <div>
                        <p class="text-gray-500">Visitor</p>
                        <p class="font-medium text-gray-900">{{ $appointment->visitor->full_name }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500">Phone</p>
                        <p class="font-medium text-gray-900">{{ $appointment->visitor->phone }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500">Email</p>
                        <p class="font-medium text-gray-900">{{ $appointment->visitor->email ?? 'N/A' }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500">Citizenship No.</p>
                        <p class="font-medium text-gray-900">{{ $appointment->visitor->citizenship_no ?? 'N/A' }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500">Company / Organization</p>
                        <p class="font-medium text-gray-900">{{ $appointment->visitor->company_name ?? 'N/A' }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500">Address</p>
                        <p class="font-medium text-gray-900">{{ $appointment->visitor->address ?? 'N/A' }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500">Department</p>
                        <p class="font-medium text-gray-900">{{ $appointment->department->name }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500">Meeting Host / Officer</p>
                        <p class="font-medium text-gray-900">{{ $appointment->staff?->name ?? 'Not assigned' }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500">Assigned Secretary</p>
                        <p class="font-medium text-gray-900">
                            {{ $appointment->staff?->officerSecretaries?->filter(fn ($secretary) => $secretary->pivot->is_active)->pluck('name')->join(', ') ?: 'No secretary assigned' }}
                        </p>
                    </div>
                    <div>
                        <p class="text-gray-500">Booking Source</p>
                        <p class="font-medium text-gray-900">{{ $appointment->getSourceLabel() }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500">Created By</p>
                        <p class="font-medium text-gray-900">{{ $appointment->creator?->name ?? 'Public visitor' }}</p>
                    </div>
                    @if($appointment->authorized_by)
                        <div class="md:col-span-2 rounded-lg border border-blue-100 bg-blue-50 p-3">
                            <p class="text-blue-700">Authorized / Invited By</p>
                            <p class="font-medium text-blue-950">{{ $appointment->authorized_by }}</p>
                        </div>
                    @endif
                    <div>
                        <p class="text-gray-500">Date</p>
                        <p class="font-medium text-gray-900">{{ $appointment->appointment_date->format('d M Y') }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500">Time</p>
                        <p class="font-medium text-gray-900">{{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }}</p>
                    </div>
                    <div class="md:col-span-2">
                        <p class="text-gray-500">Purpose</p>
                        <p class="font-medium text-gray-900">{{ $appointment->purpose }}</p>
                    </div>
                    <div class="md:col-span-2">
                        <p class="text-gray-500">Agenda</p>
                        <p class="font-medium text-gray-900">{{ $appointment->agenda ?? 'N/A' }}</p>
                    </div>
                    @unless(auth()->user()->isReceptionist())
                        <div class="md:col-span-2">
                            <p class="text-gray-500">Internal Notes</p>
                            <p class="font-medium text-gray-900 whitespace-pre-line">{{ $appointment->notes ?? 'N/A' }}</p>
                        </div>
                    @endunless
                    @if($appointment->visitor_instructions)
                        <div class="md:col-span-2 rounded-lg border border-emerald-100 bg-emerald-50 p-3">
                            <p class="text-emerald-700">Visitor Instructions</p>
                            <p class="font-medium text-emerald-950 whitespace-pre-line">{{ $appointment->visitor_instructions }}</p>
                        </div>
                    @endif
                </div>
            </section>

            @php
                $staffOwnsAppointment = auth()->user()->isStaff()
                    && (int) $appointment->user_id === (int) auth()->id()
                    && (int) $appointment->department_id === (int) auth()->user()->department_id;
                $canWorkOnAppointment = auth()->user()->can('edit appointments') || $staffOwnsAppointment;
                $canDecideAppointment = auth()->user()->can('confirm appointments') || $staffOwnsAppointment;
                $canCancelAppointment = auth()->user()->can('cancel appointments') || $staffOwnsAppointment;
            @endphp

            @if($canDecideAppointment && in_array($appointment->status, ['pending', 'rescheduled']))
                <section class="bg-white rounded-xl border border-gray-100 shadow-sm p-6">
                    <h3 class="font-semibold text-gray-900">Employee Decision</h3>
                    <p class="mt-1 text-sm text-gray-500">Add remarks so admin, department head, and the timeline can understand your decision.</p>

                    <div class="mt-5 grid gap-4 lg:grid-cols-2">
                        <form method="POST" action="{{ route('admin.appointments.confirm', $appointment) }}" class="rounded-xl border border-green-100 bg-green-50 p-4">
                            @csrf
                            <label for="confirm_remarks" class="block text-sm font-medium text-green-900">Approval remarks</label>
                            <textarea id="confirm_remarks" name="remarks" rows="3"
                                      class="mt-2 w-full rounded-lg border-green-200 text-sm focus:border-green-500 focus:ring-green-500"
                                      placeholder="Example: Visitor can be received at the scheduled time.">{{ old('remarks') }}</textarea>
                            <button class="mt-3 px-4 py-2 rounded-lg bg-green-600 text-white text-sm font-medium hover:bg-green-700">
                                OK / Confirm Appointment
                            </button>
                        </form>

                        @if($canCancelAppointment)
                            <form method="POST" action="{{ route('admin.appointments.cancel', $appointment) }}" class="rounded-xl border border-red-100 bg-red-50 p-4" onsubmit="return confirm('Cancel this appointment?')">
                                @csrf
                                <label for="cancel_reason" class="block text-sm font-medium text-red-900">Cancel / reject remarks <span class="text-red-600">*</span></label>
                                <textarea id="cancel_reason" name="reason" rows="3" required
                                          class="mt-2 w-full rounded-lg border-red-200 text-sm focus:border-red-500 focus:ring-red-500"
                                          placeholder="Reason, unavailable time, or instruction for the visitor/admin.">{{ old('reason') }}</textarea>
                                <button class="mt-3 px-4 py-2 rounded-lg bg-red-600 text-white text-sm font-medium hover:bg-red-700">
                                    Reject / Cancel Appointment
                                </button>
                            </form>
                        @endif
                    </div>
                </section>
            @endif

            <section class="bg-white rounded-xl border border-gray-100 shadow-sm p-6">
                <h3 class="font-semibold text-gray-900 mb-4">Actions</h3>
                <div class="flex flex-wrap gap-3">
                    @if(in_array($appointment->status, ['pending', 'confirmed', 'rescheduled']) && $appointment->user_id && ! auth()->user()->isSecretary())
                        @if($canWorkOnAppointment)
                            <a href="{{ route('admin.appointments.forward', $appointment) }}"
                               class="px-4 py-2 rounded-lg bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700">
                                Forward
                            </a>
                        @endif
                    @endif

                    @if(in_array($appointment->status, ['pending', 'confirmed', 'rescheduled']))
                        @if($canWorkOnAppointment)
                            <a href="{{ route('admin.appointments.reschedule', $appointment) }}"
                               class="px-4 py-2 rounded-lg bg-amber-600 text-white text-sm font-medium hover:bg-amber-700">
                                Reschedule
                            </a>
                        @endif
                    @endif

                    @if(in_array($appointment->status, ['pending', 'rescheduled']))
                        @can('edit appointments')
                            <a href="{{ route('admin.appointments.assign', $appointment) }}"
                               class="px-4 py-2 rounded-lg bg-purple-600 text-white text-sm font-medium hover:bg-purple-700">
                                Assign Employee
                            </a>
                        @endcan

                        @can('confirm appointments')
                            <form method="POST" action="{{ route('admin.appointments.confirm', $appointment) }}">
                                @csrf
                                <input type="hidden" name="remarks" value="Confirmed from appointment action panel.">
                                <button class="px-4 py-2 rounded-lg bg-green-600 text-white text-sm font-medium hover:bg-green-700">
                                    Confirm
                                </button>
                            </form>
                        @endcan
                    @endif

                    @if(in_array($appointment->status, ['pending', 'confirmed', 'rescheduled']))
                        @can('cancel appointments')
                            <form method="POST" action="{{ route('admin.appointments.cancel', $appointment) }}" class="flex gap-2">
                                @csrf
                                <input type="text" name="reason" placeholder="Cancellation reason" required
                                       class="rounded-lg border-gray-300 text-sm">
                                <button class="px-4 py-2 rounded-lg bg-red-600 text-white text-sm font-medium hover:bg-red-700">
                                    Cancel
                                </button>
                            </form>
                        @endcan
                    @endif

                    @if($appointment->status === 'confirmed')
                        @can('mark complete appointments')
                            <form method="POST" action="{{ route('admin.appointments.complete', $appointment) }}">
                                @csrf
                                <button class="px-4 py-2 rounded-lg bg-blue-600 text-white text-sm font-medium hover:bg-blue-700">
                                    Mark Completed
                                </button>
                            </form>
                        @endcan

                        @can('mark no-show appointments')
                            <form method="POST" action="{{ route('admin.appointments.no-show', $appointment) }}">
                                @csrf
                                <button class="px-4 py-2 rounded-lg bg-gray-700 text-white text-sm font-medium hover:bg-gray-800">
                                    Mark No-show
                                </button>
                            </form>
                        @endcan
                    @endif
                </div>
            </section>

            @if($canWorkOnAppointment)
                <section class="bg-white rounded-xl border border-gray-100 shadow-sm p-6">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <h3 class="font-semibold text-gray-900">Meeting Preparation & Notes</h3>
                            <p class="mt-1 text-sm text-gray-500">Notes have role-based visibility and do not transfer appointment ownership.</p>
                        </div>
                        <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-medium text-blue-700">{{ $visibleMeetingNotes->count() }} visible note{{ $visibleMeetingNotes->count() === 1 ? '' : 's' }}</span>
                    </div>

                    <div class="mt-5 space-y-3">
                        @forelse($visibleMeetingNotes as $note)
                            <article @class([
                                'rounded-xl border p-4',
                                'border-violet-200 bg-violet-50' => $note->type === 'officer_private',
                                'border-emerald-200 bg-emerald-50' => $note->type === 'visitor_instruction',
                                'border-amber-200 bg-amber-50' => $note->type === 'follow_up',
                                'border-blue-100 bg-blue-50' => ! in_array($note->type, ['officer_private', 'visitor_instruction', 'follow_up']),
                            ])>
                                <div class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="text-sm font-semibold text-gray-900">{{ $note->getTypeLabel() }}</p>
                                            @if($note->type === 'officer_private')
                                                <span class="rounded-full bg-violet-200 px-2 py-0.5 text-[11px] font-medium text-violet-800">Officer only</span>
                                            @elseif($note->type === 'follow_up' && $note->completed_at)
                                                <span class="rounded-full bg-green-200 px-2 py-0.5 text-[11px] font-medium text-green-800">Completed</span>
                                            @endif
                                        </div>
                                        <p class="mt-2 whitespace-pre-line text-sm text-gray-700">{{ $note->body }}</p>
                                        @if($note->type === 'follow_up')
                                            <p class="mt-2 text-xs font-medium text-amber-900">
                                                Owner: {{ $note->recipient?->name ?? 'Unassigned' }}
                                                @if($note->due_date) · Due {{ $note->due_date->format('d M Y') }} @endif
                                            </p>
                                        @endif
                                    </div>
                                    <p class="text-xs text-gray-500">{{ $note->author?->name }} · {{ $note->created_at->format('d M Y, h:i A') }}</p>
                                </div>
                            </article>
                        @empty
                            <div class="rounded-xl border border-dashed border-gray-200 p-5 text-sm text-gray-500">No structured meeting notes yet.</div>
                        @endforelse
                    </div>

                    @php
                        $defaultNoteType = auth()->user()->isSecretary()
                            ? 'briefing'
                            : (auth()->user()->isStaff()
                                ? 'officer_private'
                                : (auth()->user()->isReceptionist() ? 'visitor_instruction' : 'coordination'));
                        $allowedNoteTypes = ['coordination', 'briefing', 'officer_private', 'visitor_instruction', 'meeting_outcome', 'follow_up'];
                        $requestedNoteType = old('remark_type', $defaultNoteType);
                        $selectedNoteType = in_array($requestedNoteType, $allowedNoteTypes, true)
                            ? $requestedNoteType
                            : $defaultNoteType;
                    @endphp
                    <form method="POST" action="{{ route('admin.appointments.remarks.store', $appointment) }}"
                          x-data="{ noteType: '{{ $selectedNoteType }}' }"
                          class="mt-5 grid gap-4 rounded-xl border border-gray-200 bg-gray-50 p-4 md:grid-cols-2">
                        @csrf
                        <div>
                            <label for="remark_type" class="block text-sm font-medium text-gray-700 mb-1">Remark Type</label>
                            <select id="remark_type" name="remark_type" x-model="noteType" required class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                                @unless(auth()->user()->isReceptionist())
                                    <option value="coordination">Coordination note</option>
                                @endunless
                                @if(auth()->user()->isSecretary() || auth()->user()->isDepartmentAdmin() || auth()->user()->isAdmin())
                                    <option value="briefing">Secretary briefing (secretary + officer)</option>
                                @endif
                                @if($staffOwnsAppointment)
                                    <option value="officer_private">Private preparation (officer only)</option>
                                @endif
                                @if(! auth()->user()->isStaff() || $staffOwnsAppointment)
                                    <option value="visitor_instruction">Visitor instruction</option>
                                @endif
                                @if($staffOwnsAppointment || auth()->user()->isDepartmentAdmin() || auth()->user()->isAdmin())
                                    <option value="meeting_outcome">Meeting outcome</option>
                                @endif
                                <option value="follow_up">Follow-up action</option>
                            </select>
                        </div>
                        <div x-show="noteType === 'follow_up'" x-cloak>
                            <label for="recipient_id" class="block text-sm font-medium text-gray-700 mb-1">Follow-up Owner</label>
                            <select id="recipient_id" name="recipient_id" :required="noteType === 'follow_up'" class="w-full rounded-lg border-gray-300 text-sm">
                                <option value="">Select employee…</option>
                                @foreach($followUpRecipients as $recipient)
                                    <option value="{{ $recipient->id }}" @selected(old('recipient_id') == $recipient->id)>{{ $recipient->name }} — {{ $recipient->designation ?: 'Employee' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div x-show="noteType === 'follow_up'" x-cloak>
                            <label for="due_date" class="block text-sm font-medium text-gray-700 mb-1">Due Date</label>
                            <input id="due_date" type="date" name="due_date" value="{{ old('due_date') }}" min="{{ today()->toDateString() }}" :required="noteType === 'follow_up'" class="w-full rounded-lg border-gray-300 text-sm">
                        </div>
                        <div>
                            <label for="remark" class="block text-sm font-medium text-gray-700 mb-1">Remark</label>
                            <textarea id="remark" name="remark" rows="3" required maxlength="2000"
                                      placeholder="Write a clear factual note…"
                                      class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">{{ old('remark') }}</textarea>
                            @error('remark') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <button class="self-end rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-700">
                            Save Remark
                        </button>
                    </form>

                    <p class="mt-3 text-xs text-gray-500">
                        Private preparation is visible only to the meeting host. Visitor instructions appear in tracking and are emailed when an address is available. Follow-up actions appear on the recipient’s dashboard.
                    </p>
                </section>
            @endif

            <section class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100">
                    <h3 class="font-semibold text-gray-900">Activity Timeline</h3>
                    <p class="text-sm text-gray-500">Official record of actions taken on this appointment.</p>
                </div>

                <div class="divide-y divide-gray-100">
                    @forelse($visibleActivities as $activity)
                        <div class="px-6 py-4">
                            <div class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between">
                                <div>
                                    <p class="font-medium text-gray-900">{{ $activity->title }}</p>
                                    @if($activity->description)
                                        <p class="text-sm text-gray-600">{{ $activity->description }}</p>
                                    @endif
                                    <p class="mt-1 text-xs text-gray-500">
                                        By {{ $activity->actor?->name ?? 'System / Officer link' }}
                                    </p>
                                </div>
                                <p class="text-xs text-gray-500">
                                    {{ $activity->created_at->format('d M Y, h:i A') }}
                                </p>
                            </div>
                        </div>
                    @empty
                        <div class="px-6 py-8 text-sm text-gray-500">
                            No activity recorded yet.
                        </div>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
