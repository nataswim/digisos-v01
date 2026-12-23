<?php

namespace App\Http\Controllers;

use App\Support\AppGuides;
use Illuminate\View\View;

/** « Comment utiliser l'application » dans chaque espace (adhérent, visiteur, coach). Le comité a sa propre page. */
class AppGuideController extends Controller
{
    public function member(): View
    {
        return view('guides.app', ['guide' => AppGuides::member(), 'layout' => 'layouts.member']);
    }

    public function visitor(): View
    {
        return view('guides.app', ['guide' => AppGuides::visitor(), 'layout' => 'layouts.member']);
    }

    public function coach(): View
    {
        return view('guides.app', ['guide' => AppGuides::coach(), 'layout' => 'layouts.coach']);
    }
}
