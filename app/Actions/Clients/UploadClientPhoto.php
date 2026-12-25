<?php

namespace App\Actions\Clients;

use App\Models\Client;
use App\Models\ClientPhoto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UploadClientPhoto
{
    public function handle(Client $client, UploadedFile $photo, string $label, ?string $takenOn = null): ClientPhoto
    {
        $this->validate($photo, $label, $takenOn);

        $extension = $photo->extension();
        $path = $photo->storeAs(
            'client-photos/'.$client->id,
            Str::uuid()->toString().'.'.$extension,
            'local',
        );

        try {
            return ClientPhoto::create([
                'client_id' => $client->id,
                'appointment_id' => null,
                'path' => $path,
                'original_name' => $photo->getClientOriginalName(),
                'mime' => $photo->getMimeType() ?: 'application/octet-stream',
                'size' => $photo->getSize() ?: 0,
                'label' => $label,
                'taken_on' => $takenOn ?: null,
            ]);
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }
    }

    private function validate(UploadedFile $photo, string $label, ?string $takenOn): void
    {
        $validator = validator([
            'photo' => $photo,
            'label' => $label,
            'taken_on' => $takenOn,
        ], [
            'photo' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'label' => ['required', 'in:before,after,other'],
            'taken_on' => ['nullable', 'date'],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }
    }
}
