<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\UpdateUserData;
use App\DTOs\UserIdData;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class UserService
{
    /** @return LengthAwarePaginator<int, User> */
    public function getAllUsers(): LengthAwarePaginator
    {
        return User::with(['role'])->paginate(15);
    }

    public function updateUser(UpdateUserData $data): void
    {
        $attributes = array_filter([
            'name' => $data->name,
            'surname' => $data->surname,
            'email' => $data->email,
            'password' => $data->password,
        ], fn(?string $value): bool => $value !== null);

        User::query()->findOrFail($data->userId)->update($attributes);
    }

    public function anonymizeUser(UserIdData $data): void
    {
        $user = User::query()->findOrFail($data->userId);

        $user->forceFill([
            'name' => 'Anonymized',
            'surname' => 'User',
            'email' => 'anonymized' . $user->id . '@anonymized.anon',
            'email_verified_at' => null,
            'password' => bcrypt(Str::random(40)),
        ])->save();
    }
}
