<?php

namespace App\Http\Controllers;

use App\Support\Ccns;
use Illuminate\View\View;

/** Page « La convention collective du sport (CCNS) » : comité directeur (dirigeants bénévoles) et coachs (salariés). */
class HrInfoController extends Controller
{
    public function committee(): View
    {
        return view('hr.ccns', ['layout' => 'layouts.committee', 'space' => 'committee']);
    }

    public function coach(): View
    {
        return view('hr.ccns', ['layout' => 'layouts.coach', 'space' => 'coach']);
    }
}
