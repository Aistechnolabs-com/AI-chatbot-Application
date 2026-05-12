<div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
    <h3 class="text-lg font-semibold text-gray-900 mb-4">Related Information</h3>

    {{-- Questions and Answers --}}
    @if($meeting->questions_and_answers && count($meeting->questions_and_answers) > 0)
        <div class="mb-6">
            <h4 class="text-sm font-medium text-gray-700 mb-3 flex items-center">
                <svg class="w-5 h-5 mr-2 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                Invitee Responses
            </h4>
            <div class="space-y-3">
                @foreach($meeting->questions_and_answers as $qa)
                    <div class="bg-gray-50 rounded-md p-4 border-l-4 border-blue-400">
                        <p class="text-sm font-medium text-gray-600 mb-1">
                            {{ $qa['question'] ?? 'Question' }}
                        </p>
                        <p class="text-sm text-gray-900">
                            {{ $qa['answer'] ?? 'No answer provided' }}
                        </p>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Calendly Events History --}}
    @if($meeting->calendlyEvents && $meeting->calendlyEvents->count() > 0)
        <div class="mb-6">
            <h4 class="text-sm font-medium text-gray-700 mb-3 flex items-center">
                <svg class="w-5 h-5 mr-2 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                Event History
            </h4>
            <div class="space-y-3">
                @foreach($meeting->calendlyEvents->sortByDesc('created_at') as $event)
                    <div class="bg-gray-50 rounded-md p-4 border-l-4 {{ $event->event_type === 'invitee.created' ? 'border-green-400' : 'border-red-400' }}">
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <div class="flex items-center mb-2">
                                    @if($event->event_type === 'invitee.created')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                            <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                            </svg>
                                            Created
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                            <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                                            </svg>
                                            Cancelled
                                        </span>
                                    @endif
                                    <span class="ml-2 text-xs text-gray-500">
                                        {{ $event->created_at->format('M d, Y h:i A') }}
                                    </span>
                                </div>

                                @if($event->is_rescheduled)
                                    <p class="text-xs text-orange-600 font-medium mb-1">
                                        🔄 This meeting was rescheduled
                                    </p>
                                @endif

                                @if($event->canceled_by)
                                    <p class="text-sm text-gray-700 mb-1">
                                        <span class="font-medium">Cancelled by:</span> {{ $event->canceled_by }} ({{ $event->canceler_type }})
                                    </p>
                                @endif

                                @if($event->cancellation_reason)
                                    <p class="text-sm text-gray-700">
                                        <span class="font-medium">Reason:</span> <em>"{{ $event->cancellation_reason }}"</em>
                                    </p>
                                @endif

                                @if($event->invitee_email)
                                    <p class="text-xs text-gray-600 mt-2">
                                        <span class="font-medium">Invitee:</span> {{ $event->invitee_name }} ({{ $event->invitee_email }})
                                    </p>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Meeting Link --}}
    @if($meeting->location)
        <div class="mb-6">
            <h4 class="text-sm font-medium text-gray-700 mb-2 flex items-center">
                <svg class="w-5 h-5 mr-2 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                </svg>
                Meeting Link
            </h4>
            <a href="{{ $meeting->location }}" target="_blank" class="inline-flex items-center text-sm text-blue-600 hover:text-blue-800 hover:underline">
                {{ Str::limit($meeting->location, 50) }}
                <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                </svg>
            </a>
        </div>
    @endif

    {{-- Calendly Event URI (for debugging) --}}
    @if($meeting->calendly_event_uri && config('app.debug'))
        <div class="pt-4 border-t border-gray-200">
            <p class="text-xs text-gray-500">
                <span class="font-medium">Calendly Event URI:</span>
                <code class="text-xs bg-gray-100 px-2 py-1 rounded">{{ $meeting->calendly_event_uri }}</code>
            </p>
        </div>
    @endif
</div>

