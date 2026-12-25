<?php

namespace App\Actions\Clients;

use App\Models\Client;
use Illuminate\Validation\ValidationException;

class UpdateClient
{
    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function handle(Client $client, array $data): Client
    {
        $validated = $this->validate($data, $client->id);

        $client->update($validated);

        return $client->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function validate(array $data, int $ignoreId): array
    {
        $client = new Client;
        $validator = validator($data, $client->rules($ignoreId));

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return $validator->validated();
    }
}
