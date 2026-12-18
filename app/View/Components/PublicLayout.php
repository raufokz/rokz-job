<?php

namespace App\View\Components;

use App\Support\Seo;
use Illuminate\View\Component;
use Illuminate\View\View;

class PublicLayout extends Component
{
    public function __construct(public Seo $seo) {}

    public function render(): View
    {
        return view('layouts.public');
    }
}
