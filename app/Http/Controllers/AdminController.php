<?php

namespace App\Http\Controllers;

use App\Support\AdminStats;
use App\Support\FeatureStatus;
use Inertia\Inertia;
use Inertia\Response;

class AdminController extends Controller
{
    public function stats(): Response
    {
        return Inertia::render('admin/stats', ['cards' => AdminStats::cards()]);
    }

    public function features(): Response
    {
        return Inertia::render('admin/features', ['featureGroups' => FeatureStatus::groups()]);
    }
}
