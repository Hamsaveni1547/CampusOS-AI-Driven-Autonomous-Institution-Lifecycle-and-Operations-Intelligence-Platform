<?php

namespace App\Support;

use App\Auth\CurrentUser;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Builds the sidebar and command palette from config/navigation.php for the current user.
 * Items need a defined route and must pass the role/permission/platform checks. A screen listed in two
 * groups (for different audiences) is shown once, in the first group that applies.
 */
class Navigation
{
    /**
     * @param  array<string, int>  $badges  attention key => count (see App\Support\Attention)
     * @return array<int, array{key: string, label: string, collapsible: bool, open: bool, items: array<int, array{label: string, url: string, icon: string, active: bool, keywords: string, badge: int|null}>}>
     */
    public function sections(?CurrentUser $user, array $badges = []): array
    {
        if ($user === null) {
            return [];
        }

        $sections = [];
        $seen = [];

        foreach ((array) config('navigation') as $section) {
            if (($section['platform'] ?? false) && ! $user->isPlatformAdmin()) {
                continue;
            }

            $items = [];

            foreach ($section['items'] as $item) {
                if (isset($seen[$item['route']]) || ! Route::has($item['route']) || ! $this->visible($item, $user)) {
                    continue;
                }

                $seen[$item['route']] = true;

                $items[] = [
                    'label' => __($item['label']),
                    'url' => route($item['route']),
                    'icon' => $item['icon'],
                    'active' => $this->isActive($item['route']),
                    'keywords' => (string) ($item['keywords'] ?? ''),
                    'badge' => isset($item['badge']) ? ($badges[$item['badge']] ?? null) : null,
                ];
            }

            if ($items !== []) {
                $active = in_array(true, array_column($items, 'active'), true);
                // Only groups with several items fold; setup groups start closed unless the current page is inside.
                $collapsible = count($items) > 1;

                $sections[] = [
                    'key' => Str::slug($section['label']),
                    'label' => __($section['label']),
                    'collapsible' => $collapsible,
                    'open' => ! $collapsible || $active || ! ($section['collapsed'] ?? false),
                    'items' => $items,
                ];
            }
        }

        return $sections;
    }

    /**
     * Menu items for the given routes that this person may open, in the given order (for quick actions).
     *
     * @param  list<string>  $routes
     * @return list<array{label: string, url: string, icon: string}>
     */
    public function itemsFor(?CurrentUser $user, array $routes): array
    {
        if ($user === null) {
            return [];
        }

        $all = collect((array) config('navigation'))->flatMap(fn (array $section) => $section['items']);
        $found = [];

        foreach (array_unique($routes) as $route) {
            $item = $all->first(fn (array $i) => $i['route'] === $route && Route::has($route) && $this->visible($i, $user));

            if ($item !== null) {
                $found[] = ['label' => __($item['label']), 'url' => route($route), 'icon' => $item['icon']];
            }
        }

        return $found;
    }

    /**
     * Flat list for the command palette.
     *
     * @return array<int, array{label: string, section: string, url: string, keywords: string}>
     */
    public function paletteItems(?CurrentUser $user): array
    {
        $items = [];

        foreach ($this->sections($user) as $section) {
            foreach ($section['items'] as $item) {
                $items[] = ['label' => $item['label'], 'section' => $section['label'], 'url' => $item['url'], 'keywords' => $item['keywords']];
            }
        }

        return $items;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function visible(array $item, CurrentUser $user): bool
    {
        if ($item['platform'] ?? false) {
            return $user->isPlatformAdmin();
        }

        if (($item['hidden_for'] ?? []) !== [] && $user->hasAnyRole((array) $item['hidden_for'])) {
            return false;
        }

        $roles = (array) ($item['roles'] ?? []);
        $permissions = (array) ($item['permissions'] ?? []);

        if ($roles === [] && $permissions === []) {
            return true;
        }

        return ($roles !== [] && $user->hasAnyRole($roles)) || ($permissions !== [] && $user->canAny($permissions));
    }

    private function isActive(string $routeName): bool
    {
        $prefix = str_contains($routeName, '.') ? substr($routeName, 0, (int) strrpos($routeName, '.')) : $routeName;

        return request()->routeIs($routeName) || ($prefix !== $routeName && request()->routeIs($prefix.'.*'));
    }
}
