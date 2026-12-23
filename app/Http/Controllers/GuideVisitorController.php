<?php

namespace App\Http\Controllers;

use App\Models\WelcomeGuide;
use App\Support\GuideLayout;
use App\Support\GuideQuestionnaire;
use Illuminate\Http\Response;

class GuideVisitorController extends Controller
{
    public function show(string $token): Response
    {
        $guide = WelcomeGuide::findPublishedByToken($token);
        $layout = $guide->published_layout;
        abort_if($layout === null, 404);

        $images = [];

        foreach (GuideLayout::imageIds($layout['blocks']) as $id) {
            $images[$id] = route('visit.image', ['token' => $token, 'image' => $id], absolute: false);
        }

        return response()->view('guide-visitor', [
            'guide' => [
                'property' => $guide->property->only(['name', 'city']),
                'layout' => $layout,
                'sections' => GuideQuestionnaire::forVisitor($guide, $layout['blocks']),
                'images' => $images,
            ],
        ]);
    }
}
