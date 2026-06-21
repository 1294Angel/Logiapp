<?php

namespace App\Services;

use App\Models\Group;

class GroupSortResult
{
    public function __construct(
        public Group $group,
        public int $assignedCount = 0,
        public int $unassignedCount = 0,
        public array $unassignedSignups = [],
        public bool $success = true,
        public ?string $errorMessage = null,
    ) {}
}
