<?php

namespace App\Actions\Clients;

use App\Models\ClientPhoto;
use Illuminate\Support\Facades\Storage;

class DeleteClientPhoto
{
    public function handle(ClientPhoto $photo): void
    {
        Storage::disk('local')->delete($photo->path);
        $photo->delete();
    }
}
