<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\ClientPhoto;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClientPhotoController extends Controller
{
    public function show(Client $client, ClientPhoto $photo): StreamedResponse
    {
        abort_unless($photo->client_id === $client->id, 404);

        if (! Storage::disk('local')->exists($photo->path)) {
            abort(404);
        }

        return Storage::disk('local')->response(
            $photo->path,
            $photo->original_name,
            ['Content-Type' => $photo->mime],
        );
    }
}
