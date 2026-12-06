<?php

namespace App\Admin;

use App\Models\User;

/**
 * Sidebar entries built from `config('admin.modules')` and `config('admin.groups')`.
 *
 * A module with a `group` key is listed inside that group; the group takes the
 * place of its first module. Modules and groups the user cannot open are left out.
 */
final class AdminMenu
{
    /**
     * @return list<array{type: 'link', key: string, module: array<string, mixed>}|array{type: 'group', key: string, label: string, icon: string, modules: array<string, array<string, mixed>>}>
     */
    public static function for(User $user): array
    {
        $groups = config('admin.groups', []);
        $entries = [];
        $groupIndexes = [];

        foreach (config('admin.modules', []) as $key => $module) {
            if (! $user->canAccessModule($key)) {
                continue;
            }

            $groupKey = $module['group'] ?? null;

            if ($groupKey === null || ! isset($groups[$groupKey])) {
                $entries[] = ['type' => 'link', 'key' => $key, 'module' => $module];

                continue;
            }

            if (! isset($groupIndexes[$groupKey])) {
                $groupIndexes[$groupKey] = count($entries);
                $entries[] = [
                    'type' => 'group',
                    'key' => $groupKey,
                    'label' => $groups[$groupKey]['label'],
                    'icon' => $groups[$groupKey]['icon'] ?? 'ph-folder',
                    'modules' => [],
                ];
            }

            $entries[$groupIndexes[$groupKey]]['modules'][$key] = $module;
        }

        return $entries;
    }
}
