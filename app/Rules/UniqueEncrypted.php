<?php

namespace App\Rules;

use App\Support\BlindIndex;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

class UniqueEncrypted implements ValidationRule
{
    private ?int $ignoreId = null;

    public function __construct(
        private readonly string $table,
        private readonly string $hashColumn,
    ) {}

    public function ignore(int $id): static
    {
        $this->ignoreId = $id;
        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $query = DB::table($this->table)->where($this->hashColumn, BlindIndex::make((string) $value));

        if ($this->ignoreId !== null) {
            $query->where('id', '!=', $this->ignoreId);
        }

        if ($query->exists()) {
            $fail("The {$attribute} has already been taken.");
        }
    }
}
