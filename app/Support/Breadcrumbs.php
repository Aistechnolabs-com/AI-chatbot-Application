<?php

namespace App\Support;

use App\Http\Controllers\Crm\Hubspot\DropdownOptionsController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class Breadcrumbs
{
    public static function fromRequest(): array
    {
        $route = request()->route();
        if (!$route) {
            return [];
        }

        $routeName = $route->getName();
        if (!$routeName) {
            return self::fromPathSegments(request()->segments());
        }

        if ($routeName === 'dashboard') {
            // return self::dashboardOnly();
            return [];
        }

        if (str_starts_with($routeName, 'crm.hubspot.settings.options.')) {
            return self::hubspotSettingsOptions($routeName);
        }

        return self::fromRouteName($routeName);
    }

    private static function fromRouteName(string $routeName): array
    {
        $items = [];
        $fullSegments = explode('.', $routeName);
        $labelSegments = $fullSegments;

        if (!empty($labelSegments) && end($labelSegments) === 'index') {
            array_pop($labelSegments);
        }

        $items = array_merge($items, self::rootItems($routeName));

        $count = count($labelSegments);
        for ($i = 0; $i < $count; $i++) {
            $segment = $labelSegments[$i];
            if ($segment === 'crm' || $segment === 'conversations') {
                continue;
            }
            $label = self::humanize($segment);
            $url = null;

            if ($i < $count - 1) {
                $candidate = self::indexRouteName($fullSegments, $i);
                if ($candidate && self::routeHasNoParams($candidate)) {
                    $url = route($candidate);
                }
            }

            $items[] = [
                'label' => $label,
                'url' => $url,
            ];
        }

        return $items;
    }

    private static function fromPathSegments(array $segments): array
    {
        if (empty($segments)) {
            return [];
        }

        $items = self::dashboardOnly();
        $count = count($segments);

        for ($i = 0; $i < $count; $i++) {
            $segment = $segments[$i];
            if (is_numeric($segment)) {
                continue;
            }
            if ($segment === 'crm' || $segment === 'conversations') {
                continue;
            }

            $items[] = [
                'label' => self::humanize($segment),
                'url' => $i < $count - 1 ? url(implode('/', array_slice($segments, 0, $i + 1))) : null,
            ];
        }

        return $items;
    }

    private static function rootItems(string $routeName): array
    {
        if (str_starts_with($routeName, 'super-admin.')) {
            if (Route::has('super-admin.dashboard')) {
                return [['label' => 'Super Admin', 'url' => route('super-admin.dashboard')]];
            }

            return [['label' => 'Super Admin', 'url' => null]];
        }

        return self::dashboardOnly();
    }

    private static function dashboardOnly(): array
    {
        if (!Route::has('dashboard')) {
            return [];
        }

        return [['label' => 'Dashboard', 'url' => route('dashboard')]];
    }

    private static function indexRouteName(array $fullSegments, int $segmentIndex): ?string
    {
        if ($segmentIndex < 0) {
            return null;
        }

        $candidate = array_slice($fullSegments, 0, $segmentIndex + 1);
        if (empty($candidate)) {
            return null;
        }

        return implode('.', $candidate) . '.index';
    }

    private static function routeHasNoParams(string $routeName): bool
    {
        if (!Route::has($routeName)) {
            return false;
        }

        $route = Route::getRoutes()->getByName($routeName);
        if (!$route) {
            return false;
        }

        return count($route->parameterNames()) === 0;
    }

    private static function humanize(string $segment): string
    {
        $segment = str_replace(['-', '_'], ' ', $segment);
        $label = Str::title($segment);

        $replacements = [
            'Ai' => 'AI',
            'Api' => 'API',
            'Hubspot' => 'HubSpot',
            'Whatsapp' => 'WhatsApp',
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $label);
    }

    private static function hubspotSettingsOptions(string $routeName): array
    {
        $items = self::rootItems($routeName);
        $optionType = request()->route('optionType');
        $moduleLabel = self::hubspotOptionLabel($optionType);
        $hubspotIndex = Route::has('crm.hubspot.index') ? route('crm.hubspot.index') : null;
        $crmIndex = Route::has('crm.index') ? route('crm.index') : $hubspotIndex;
        $settingsIndex = Route::has('crm.hubspot.settings.index') ? route('crm.hubspot.settings.index') : null;
        $moduleIndex = $optionType ? route('crm.hubspot.settings.options.index', $optionType) : null;
        $segments = explode('.', $routeName);
        $action = end($segments);

        // $items[] = ['label' => 'CRM', 'url' => $crmIndex];
        $items[] = ['label' => 'HubSpot', 'url' => $hubspotIndex];
        $items[] = ['label' => 'Settings', 'url' => $settingsIndex];
        $items[] = ['label' => $moduleLabel, 'url' => $moduleIndex];

        if (in_array($action, ['create', 'edit'], true)) {
            $items[] = ['label' => self::humanize($action), 'url' => null];
        }

        return $items;
    }

    private static function hubspotOptionLabel(?string $optionType): string
    {
        if (!$optionType) {
            return 'Options';
        }

        foreach (DropdownOptionsController::optionGroups() as $options) {
            if (array_key_exists($optionType, $options)) {
                return $options[$optionType];
            }
        }

        return self::humanize($optionType);
    }
}

