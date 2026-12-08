<?php

namespace App\Navigation;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class NavigationConfiguration
{
    public static function defaults(): array
    {
        return json_decode(file_get_contents(config_path('navigation-default.json')), true, flags: JSON_THROW_ON_ERROR);
    }

    public static function validate(array $config): array
    {
        $defaults = self::defaults();
        $routes = array_column($defaults['items'], null, 'id');
        $icons = array_unique(array_column($defaults['items'], 'icon'));
        $data = Validator::make($config, [
            'schema' => ['required', 'integer', 'in:1'],
            'active_color' => ['required', 'regex:/\A#[a-f0-9]{6}\z/i'],
            'inactive_color' => ['required', 'regex:/\A#[a-f0-9]{6}\z/i'],
            'badge' => ['required', 'boolean'],
            'animation' => ['required', 'boolean'],
            'sound' => ['required', 'boolean'],
            'haptic' => ['required', 'boolean'],
            'items' => ['required', 'array', 'list', 'max:'.count($routes)],
            'items.*' => ['required', 'array:id,bn,en,icon,placement,access,visible,enabled'],
            'items.*.id' => ['required', 'distinct:strict', Rule::in(array_keys($routes))],
            'items.*.bn' => ['required', 'string', 'max:64'],
            'items.*.en' => ['required', 'string', 'max:64'],
            'items.*.icon' => ['required', Rule::in($icons)],
            'items.*.placement' => ['required', 'in:tab,menu'],
            'items.*.access' => ['required', 'in:public,member,paid'],
            'items.*.visible' => ['required', 'boolean'],
            'items.*.enabled' => ['required', 'boolean'],
        ])->validate();

        $order = ['public' => 0, 'member' => 1, 'paid' => 2];
        $hasHome = false;
        foreach ($data['items'] as &$item) {
            $route = $routes[$item['id']];
            if ($item['placement'] !== $route['placement'] ||
                (! $route['enabled'] && (bool) $item['enabled'] && ! in_array($item['id'], ['group', 'chat'], true)) ||
                $order[$item['access']] < $order[$route['access']]) {
                throw ValidationException::withMessages(['config' => 'Unsupported placement or access level.']);
            }
            foreach (['bn', 'en'] as $locale) {
                $item[$locale] = trim($item[$locale]);
                if ($item[$locale] === '') {
                    throw ValidationException::withMessages(['config' => 'Both menu labels are required.']);
                }
            }
            $item['visible'] = (bool) $item['visible'];
            $item['enabled'] = (bool) $item['enabled'];
            if ($item['id'] === 'home') {
                $hasHome = $item['visible'] && $item['enabled'] && $item['access'] === 'public';
            }
        }
        unset($item);
        if (! $hasHome) {
            throw ValidationException::withMessages(['config' => 'Home must remain visible and available to everyone.']);
        }
        $data['schema'] = 1;
        foreach (['badge', 'animation', 'sound', 'haptic'] as $key) {
            $data[$key] = (bool) $data[$key];
        }

        return $data;
    }
}
