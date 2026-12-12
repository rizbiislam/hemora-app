<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(): View
    {
        return view('profile.edit');
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:120'],
            'father_name' => ['nullable', 'string', 'max:120'],
            'date_of_birth' => ['nullable', 'date', 'before:today', 'after:1920-01-01'],
            'blood_group' => [$user->role === 'public' ? 'required' : 'nullable', Rule::in(config('roktodesk.blood_groups'))],
            'height_cm' => ['nullable', 'numeric', 'between:80,250'],
            'weight_kg' => ['nullable', 'numeric', 'between:25,250'],
            'city' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'emergency_contact' => ['nullable', 'string', 'max:120'],
            'occupation' => ['nullable', 'string', 'max:100'],
            'donor_opt_in' => ['nullable', 'boolean'],
            'unavailable_until' => ['nullable', 'date', 'after_or_equal:today', 'before_or_equal:'.today()->addYear()->toDateString()],
        ]);

        $user->update([
            'name' => $validated['name'] ?? $user->name,
            'father_name' => array_key_exists('father_name', $validated) ? $validated['father_name'] : $user->father_name,
            'date_of_birth' => array_key_exists('date_of_birth', $validated) ? $validated['date_of_birth'] : $user->date_of_birth,
            'blood_group' => $validated['blood_group'] ?? $user->blood_group,
            'height_cm' => array_key_exists('height_cm', $validated) ? $validated['height_cm'] : $user->height_cm,
            'weight_kg' => array_key_exists('weight_kg', $validated) ? $validated['weight_kg'] : $user->weight_kg,
            'city' => $validated['city'],
            'phone' => $validated['phone'] ?? $user->phone,
            'emergency_contact' => $validated['emergency_contact'] ?? $user->emergency_contact,
            'occupation' => $validated['occupation'] ?? $user->occupation,
            'donor_opt_in' => $user->role === 'public' ? $request->boolean('donor_opt_in') : $user->donor_opt_in,
            'unavailable_until' => $validated['unavailable_until'] ?? null,
        ]);

        AuditEvent::create([
            'actor_id' => $user->id,
            'action' => 'profile.preferences_updated',
            'created_at' => now(),
        ]);

        return back()->with('status', 'Your profile and preferences were updated.');
    }
}
