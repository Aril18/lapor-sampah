<?php

namespace App\Http\Controllers;

use App\Models\PickupRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class PickupCompletionPhotoController extends Controller
{
    public function __invoke(PickupRequest $pickup)
    {
        Gate::authorize('viewCompletion', $pickup);
        abort_unless($pickup->status === 'completed' && $pickup->completion_photo_path
            && Storage::disk('local')->exists($pickup->completion_photo_path), 404);
        return Storage::disk('local')->response($pickup->completion_photo_path, null, [
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
