<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClanProfileRequest;
use App\Models\Setting;
use App\Support\ActivityLogger;
use App\Support\ClanProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class ClanSettingController extends Controller
{
    public function edit()
    {
        Gate::authorize('settings.manage');

        return view('settings.clan', ['profile' => ClanProfile::current()]);
    }

    public function update(ClanProfileRequest $request): RedirectResponse
    {
        $current = ClanProfile::current();
        $old = $new = [];
        foreach (array_keys(ClanProfile::FIELDS) as $field) {
            $value = trim((string) $request->validated($field));
            if ($value !== $current->get($field)) {
                $old[$field] = $current->get($field);
                $new[$field] = $value;
                Setting::put("clan_{$field}", $value);
            }
        }

        ClanProfile::forget(); // đọc lại sau khi lưu

        if ($new) {
            ActivityLogger::log('settings.clan_updated', null, $old, $new, $request->user()->id);
        }

        return back()->with('status', 'Đã lưu thông tin dòng họ.');
    }
}
