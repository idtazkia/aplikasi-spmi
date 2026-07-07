<?php

namespace App\Livewire\Admin\Master;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;

#[Layout('layouts.app')]
class Index extends Component
{
    #[Url(as: 'tab')]
    public string $tab = 'unit-kerja';

    public function render(): \Illuminate\View\View
    {
        return view('livewire.admin.master.index');
    }
}
