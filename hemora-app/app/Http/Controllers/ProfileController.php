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
        abort_unless(auth()->user()->role === 'public', 403);

        return view('profile.edit');
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role === 'public', 403);

        $validated = $request->validate([
            'blood_group' => ['required', Rule::in(config('hemora.blood_groups'))],
            'city' => ['required', 'string', 'max:100'],
            'donor_opt_in' => ['nullable', 'boolean'],
            'unavailable_until' => ['nullable', 'date', 'after_or_equal:today', 'before_or_equal:'.today()->addYear()->toDateString()],
        ]);

        $request->user()->update([
            'blood_group' => $validated['blood_group'],
            'city' => $validated['city'],
            'donor_opt_in' => $request->boolean('donor_opt_in'),
            'unavailable_until' => $validated['unavailable_until'] ?? null,
        ]);

        AuditEvent::create([
            'actor_id' => $request->user()->id,
            'action' => 'profile.preferences_updated',
            'created_at' => now(),
        ]);

        return back()->with('status', 'Your donor preferences were updated.');
    }
}
