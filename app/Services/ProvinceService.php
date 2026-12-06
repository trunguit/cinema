<?php

namespace App\Services;

use App\Models\Province;

class ProvinceService
{
    /**
     * Choices of a province select: id => name, cities first.
     *
     * @return array<int, string>
     */
    public function options(): array
    {
        return Province::query()->ordered()->pluck('name', 'id')->all();
    }
}
