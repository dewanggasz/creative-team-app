<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\Attributes\Layout;

#[Layout('layouts.admin')]
class AnalyticsBoard extends Component
{
    // Data tiruan untuk grafik pertumbuhan Followers
    public array $chartLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul'];
    public array $instagramData = [1200, 1900, 3000, 5000, 4200, 6000, 8500];
    public array $tiktokData = [500, 1200, 4500, 8000, 12000, 18000, 25000];

    public function render()
    {
        return view('livewire.analytics-board');
    }
}