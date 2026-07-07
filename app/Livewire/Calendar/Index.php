<?php

namespace App\Livewire\Calendar;

use App\Services\CalendarService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Index extends Component
{
    public array $activeSources = [];

    public function mount(): void
    {
        $this->activeSources = array_keys(CalendarService::SOURCES);
    }

    public function toggleSource(string $key): void
    {
        if (in_array($key, $this->activeSources)) {
            $this->activeSources = array_values(array_filter($this->activeSources, fn($s) => $s !== $key));
        } else {
            $this->activeSources[] = $key;
        }
        $this->dispatch('calendar-sources-changed', sources: $this->activeSources);
    }

    public function toggleAll(): void
    {
        $all = array_keys(CalendarService::SOURCES);
        $this->activeSources = count($this->activeSources) === count($all) ? [] : $all;
        $this->dispatch('calendar-sources-changed', sources: $this->activeSources);
    }

    public function render(): \Illuminate\View\View
    {
        $upcoming = app(CalendarService::class)
            ->events(now()->startOfDay(), now()->addDays(30), $this->activeSources);

        usort($upcoming, fn($a, $b) => strcmp($a['start'], $b['start']));

        return view('livewire.calendar.index', [
            'sources'  => CalendarService::SOURCES,
            'upcoming' => array_slice($upcoming, 0, 10),
            'totalUpcoming' => count($upcoming),
        ]);
    }
}
