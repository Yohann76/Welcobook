<?php

namespace App\Http\Controllers;

use App\Models\GuideImage;
use App\Models\Property;
use App\Models\WelcomeGuide;
use App\Support\GuideImageNormalizer;
use App\Support\GuideLayout;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class GuideImageController extends Controller
{
    /** Bound the stored media for each guide. Images can be reused across its blocks. */
    private const MAX_IMAGES = 20;

    public function store(Request $request, Property $property): JsonResponse
    {
        $request->validate([
            'image' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png,webp',
                'max:'.GuideImageNormalizer::MAX_UPLOAD_KB,
                Rule::dimensions()->maxWidth(GuideImageNormalizer::MAX_SOURCE_SIDE)->maxHeight(GuideImageNormalizer::MAX_SOURCE_SIDE),
            ],
        ], [
            'image.uploaded' => 'Le fichier est trop volumineux.',
            'image.mimes' => 'Choisissez une image JPG, PNG ou WebP.',
            'image.max' => 'L’image doit peser au maximum 5 Mo.',
            'image.dimensions' => 'L’image doit faire au maximum 4 096 pixels de côté.',
        ]);

        /** @var UploadedFile $file */
        $file = $request->file('image');
        $encoded = GuideImageNormalizer::encode($file);

        $image = DB::transaction(function () use ($property, $encoded): GuideImage {
            $guide = WelcomeGuide::lockedDraft($property);

            if ($guide->exists && $guide->images()->count() >= self::MAX_IMAGES) {
                throw ValidationException::withMessages(['image' => 'Ce livret a atteint sa limite de 20 images. Vous pouvez réutiliser une image déjà importée.']);
            }

            if (! $guide->exists) {
                $guide->save();
            }

            $image = new GuideImage;
            $image->encoded_image = $encoded;
            $guide->images()->save($image);

            return $image;
        });

        return response()->json(['id' => $image->id], Response::HTTP_CREATED);
    }

    public function show(Property $property, GuideImage $image): Response
    {
        abort_unless($property->welcomeGuide?->getKey() === $image->welcome_guide_id, 404);

        return $this->imageResponse($image);
    }

    public function forVisitor(string $token, string $image): Response
    {
        $guide = WelcomeGuide::findPublishedByToken($token);
        $blocks = $guide->published_layout['blocks'] ?? [];
        $id = (int) $image;
        abort_unless((string) $id === $image && in_array($id, GuideLayout::imageIds($blocks), true), 404);

        return $this->imageResponse($guide->images()->whereKey($id)->firstOrFail());
    }

    private function imageResponse(GuideImage $image): Response
    {
        $bytes = base64_decode($image->encoded_image, true);
        abort_if($bytes === false, 404);

        return response($bytes, Response::HTTP_OK, [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
