<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function setup(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->hasCompleteProfile()) {
            return redirect()->route('dashboard');
        }

        return view('profile.form', [
            'user' => $user,
            'profile' => $user->profile,
            'isSetup' => true,
        ]);
    }

    public function storeSetup(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasCompleteProfile()) {
            return redirect()->route('dashboard');
        }

        $data = $this->validated($request);

        $user->profile()->updateOrCreate(
            ['user_id' => $user->id],
            $data,
        );

        return redirect()
            ->route('dashboard')
            ->with('status', 'Profile saved. You can now submit an EIA application.');
    }

    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('profile.form', [
            'user' => $user,
            'profile' => $user->profile,
            'isSetup' => false,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $this->validated($request);

        $user->profile()->updateOrCreate(
            ['user_id' => $user->id],
            $data,
        );

        return redirect()
            ->route('profile.edit')
            ->with('status', 'Your profile has been updated.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'organisation_name' => ['required', 'string', 'max:255'],
            'designation' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:40'],
            'address' => ['required', 'string', 'max:1000'],
            'applicant_name' => ['required', 'string', 'max:255'],
            'applicant_phone' => ['required', 'string', 'max:40'],
            'applicant_address' => ['required', 'string', 'max:1000'],
        ]);
    }
}