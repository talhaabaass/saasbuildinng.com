<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\Social;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SettingController extends Controller
{
    /** Setting groups the current user may see (each group can require its own permission). */
    private function allowedGroups(Request $request): array
    {
        $out = [];
        foreach (Setting::schema() as $key => $group) {
            if ($request->user()->hasPermission($group['perm'] ?? 'settings.manage')) {
                $out[$key] = $group;
            }
        }

        return $out;
    }

    public function index(Request $request)
    {
        $values = Setting::map();
        $groups = [];
        foreach ($this->allowedGroups($request) as $key => $group) {
            $fields = [];
            foreach ($group['fields'] as $name => $def) {
                $fields[] = ['key' => $name, 'label' => $def[0], 'type' => $def[1], 'hint' => $def[3] ?? null, 'value' => $values[$name] ?? ''];
            }
            $groups[] = ['key' => $key, 'label' => $group['label'], 'fields' => $fields];
        }

        return response()->json(['data' => $groups]);
    }

    public function update(Request $request)
    {
        $request->validate(['values' => ['required', 'array'], 'values.*' => ['nullable', 'string', 'max:5000']]);

        // Only keys from groups this user may edit are saved.
        $allowed = [];
        foreach ($this->allowedGroups($request) as $group) {
            $allowed = array_merge($allowed, array_keys($group['fields']));
        }
        $values = array_intersect_key($request->input('values'), array_flip($allowed));
        $errors = [];

        foreach ($values as $key => $value) {
            $value = trim((string) $value);

            if (in_array($key, Social::urlKeys(), true) && $value !== '') {
                $clean = Social::cleanUrl($value);
                $clean ? $values[$key] = $clean : $errors["values.$key"] = ['Enter a valid profile URL, e.g. https://example.com/yourpage.'];
            } elseif ($key === 'social_whatsapp' && $value !== '' && ! Social::whatsappUrl($value)) {
                $errors["values.$key"] = ['Enter a phone number with country code (e.g. +923001234567) or a wa.me link.'];
            } elseif (in_array($key, ['social_email', 'inquiry_notify_email'], true) && $value !== '' && ! filter_var($value, FILTER_VALIDATE_EMAIL)) {
                $errors["values.$key"] = ['Enter a valid email address.'];
            } elseif ($key === 'ga_measurement_id' && $value !== '' && ! preg_match('/^G-[A-Z0-9]{4,}$/', $value)) {
                $errors["values.$key"] = ['Use the format G-XXXXXXXXXX.'];
            } elseif ($key === 'gtm_id' && $value !== '' && ! preg_match('/^GTM-[A-Z0-9]{4,}$/', $value)) {
                $errors["values.$key"] = ['Use the format GTM-XXXXXXX.'];
            } elseif (in_array($key, ['google_verification', 'bing_verification'], true) && $value !== '' && ! preg_match('/^[A-Za-z0-9_\-]{10,100}$/', $value)) {
                $errors["values.$key"] = ['Paste only the verification code (the content="..." value), not the whole tag.'];
            } elseif ($key === 'robots_extra') {
                // Plain robots.txt lines only; never HTML.
                $values[$key] = trim(preg_replace('/[^\x20-\x7E\n]/', '', strip_tags($value)));
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        Setting::put($values);

        return response()->json(['message' => 'Settings saved.']);
    }
}
