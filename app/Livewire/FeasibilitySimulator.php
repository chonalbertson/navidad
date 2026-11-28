<?php

namespace App\Livewire;

use App\Models\Event;
use App\Services\GiftDrawFeasibilityService;
use Livewire\Component;

class FeasibilitySimulator extends Component
{
    public int $eventId;

    /**
     * @var array<string, mixed>
     */
    public array $report = [];

    public function mount(Event $event, GiftDrawFeasibilityService $feasibilityService): void
    {
        $this->eventId = $event->id;
        $this->report = $feasibilityService->analyzeFeasibility($event);
    }

    public function refreshSimulation(GiftDrawFeasibilityService $feasibilityService): void
    {
        $event = Event::findOrFail($this->eventId);
        $this->report = $feasibilityService->analyzeFeasibility($event);
    }

    public function render()
    {
        return view('livewire.feasibility-simulator');
    }
}
