<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SchoolSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SchoolSettingController extends Controller
{
    public function edit(): View
    {
        $this->authorize('manage-academic');

        return view('admin.settings.edit', ['settings' => SchoolSetting::current()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $this->authorize('manage-academic');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'motto' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'principal_name' => ['nullable', 'string', 'max:255'],
        ]);

        if ($request->hasFile('logo')) {
            // Store on the default disk so it works on ephemeral filesystems
            // (e.g. Laravel Cloud), where the default disk is object storage.
            $data['logo_path'] = $request->file('logo')->store('logos');
        }

        SchoolSetting::current()->update($data);

        return redirect()->route('admin.settings.edit')->with('status', 'School settings updated.');
    }
}
