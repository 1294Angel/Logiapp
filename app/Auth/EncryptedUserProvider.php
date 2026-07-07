<?php

namespace App\Auth;

use App\Support\BlindIndex;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;

class EncryptedUserProvider extends EloquentUserProvider
{
    private const HASHABLE = ['email', 'username'];

    /**
     * Translate plaintext email/username credentials to their hash-column
     * equivalents before running the DB lookup, so that encrypted columns
     * remain searchable.
     */
    public function retrieveByCredentials(array $credentials): ?Authenticatable
    {
        $transformed = [];

        foreach ($credentials as $key => $value) {
            if (in_array($key, self::HASHABLE, true) && (is_string($value) || $value instanceof \Stringable)) {
                $transformed[$key . '_hash'] = BlindIndex::make((string) $value);
            } else {
                $transformed[$key] = $value;
            }
        }

        return parent::retrieveByCredentials($transformed);
    }
}
