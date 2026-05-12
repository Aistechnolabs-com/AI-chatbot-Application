<?php

namespace App\Http\Controllers\Crm\Hubspot\Concerns;

use Illuminate\Support\Collection;

trait BuildsCreateData
{
    protected function callDirections(): array
    {
        return ['inbound', 'outbound'];
    }

    protected function callOutcomes(): array
    {
        return ['connected', 'no_answer', 'voicemail', 'busy', 'failed'];
    }

    protected function meetingTypes(): array
    {
        return ['call', 'video_call', 'in_person', 'demo', 'presentation', 'calendly', 'calendly_alliance', 'calendly_ais'];
    }

    protected function meetingStatuses(): array
    {
        return ['scheduled', 'in_progress', 'completed', 'cancelled', 'rescheduled'];
    }

    protected function taskStatusOptions(): Collection
    {
        $statuses = $this->activeDropdownOptions('task_status');
        if ($statuses->isEmpty()) {
            $statuses = collect(['not_started', 'in_progress', 'completed', 'deferred'])
                ->map(fn ($value) => (object) ['internal_name' => $value, 'label' => ucfirst(str_replace('_', ' ', $value))]);
        }

        return $statuses;
    }

    protected function taskPriorityOptions(): Collection
    {
        $priorities = $this->activeDropdownOptions('task_priority');
        if ($priorities->isEmpty()) {
            $priorities = collect(['low', 'medium', 'high'])
                ->map(fn ($value) => (object) ['internal_name' => $value, 'label' => ucfirst($value)]);
        }

        return $priorities;
    }

    protected function dealTypeOptions(): Collection
    {
        return $this->activeDropdownOptions('deal_type');
    }

    protected function dealPriorityOptions(): Collection
    {
        return $this->activeDropdownOptions('deal_priority');
    }

    protected function ticketStatusOptions(): Collection
    {
        return $this->activeDropdownOptions('ticket_status');
    }

    protected function ticketSourceOptions(): Collection
    {
        return $this->activeDropdownOptions('ticket_source');
    }

    protected function ticketPriorityOptions(): Collection
    {
        return $this->activeDropdownOptions('ticket_priority');
    }
}

