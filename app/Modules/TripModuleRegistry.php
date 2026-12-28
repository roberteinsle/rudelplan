<?php

namespace App\Modules;

use App\Models\Member;

/**
 * The areas of a trip in the order of the navigation. Other code reaches modules only through this registry.
 */
class TripModuleRegistry
{
    /** @var list<TripModule> */
    private array $modules = [];

    public function register(TripModule $module): void
    {
        $this->modules[] = $module;
    }

    /**
     * @return list<TripModule>
     */
    public function all(): array
    {
        return $this->modules;
    }

    public function keepsMember(Member $member): bool
    {
        return array_any($this->modules, fn (TripModule $module) => $module->keepsMember($member));
    }

    public function memberRemoved(Member $member): void
    {
        foreach ($this->modules as $module) {
            $module->memberRemoved($member);
        }
    }
}
