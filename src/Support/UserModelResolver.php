<?php

declare(strict_types=1);

namespace Deyvo\Auth\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

final class UserModelResolver
{
    /**
     * @return class-string<Model>
     */
    public function modelClass(): string
    {
        $model = (string) config('deyvo-auth.user_model', \App\Models\User::class);

        if (! is_subclass_of($model, Model::class)) {
            throw new \RuntimeException("Configured Deyvo auth user model [{$model}] must be an Eloquent model.");
        }

        return $model;
    }

    public function findById(int|string $id): ?Model
    {
        $model = $this->modelClass();

        return $model::query()->find($id);
    }

    public function findByIdentifier(string $identifier): ?Model
    {
        $model = $this->modelClass();
        $column = $this->identifierColumn();

        return $model::query()->where($column, $identifier)->first();
    }

    public function identifierColumn(): string
    {
        return (string) config('deyvo-auth.login_identifier', 'email');
    }

    public function identifierValue(Model|Authenticatable $user): ?string
    {
        if ($user instanceof Model) {
            $value = $user->getAttribute($this->identifierColumn()) ?? $user->getAttribute('email');

            return is_scalar($value) ? (string) $value : null;
        }

        return null;
    }

    public function label(Model|Authenticatable $user): string
    {
        if (! $user instanceof Model) {
            return (string) $user->getAuthIdentifier();
        }

        $value = $user->getAttribute('name')
            ?? $user->getAttribute('email')
            ?? $user->getAuthIdentifier();

        return is_scalar($value) ? (string) $value : (string) $user->getAuthIdentifier();
    }

    public function userType(Model|Authenticatable $user): string
    {
        if ($user instanceof Model) {
            return $user->getMorphClass();
        }

        return $user::class;
    }

    public function userId(Model|Authenticatable $user): string
    {
        return (string) $user->getAuthIdentifier();
    }
}
