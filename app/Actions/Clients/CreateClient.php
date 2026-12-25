<?php

namespace App\Actions\Clients;

use App\Models\Client;
use Illuminate\Validation\ValidationException;

class CreateClient
{
    public function __construct(
        private readonly Client $model = new Client,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function handle(array $data): Client
    {
        $validated = $this->validate($data);

        return Client::create($validated);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function validate(array $data): array
    {
        $validator = validator($data, $this->model->rules());

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return $validator->validated();
    }
}
