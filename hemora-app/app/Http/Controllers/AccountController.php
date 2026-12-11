<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function loginForm(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'The sign-in details were not recognized.'])->onlyInput('email');
        }

        if (Auth::user()->account_status !== 'active') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors(['email' => 'Your account is awaiting administrator approval.'])->onlyInput('email');
        }

        $request->session()->regenerate();
        AuditEvent::create([
            'actor_id' => Auth::id(),
            'action' => 'account.login',
            'created_at' => now(),
        ]);

        return redirect()->intended(route('dashboard'));
    }

    public function registerForm(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => $this->passwordRules(),
            'requested_role' => ['required', Rule::in(['public', 'coordinator'])],
            'blood_group' => ['nullable', Rule::in(config('hemora.blood_groups'))],
            'city' => ['required', 'string', 'max:100'],
            'donor_opt_in' => ['nullable', 'boolean'],
        ]);

        if ($validated['requested_role'] === 'public' && empty($validated['blood_group'])) {
            return back()->withErrors(['blood_group' => 'Choose a blood group to create a donor profile.'])->withInput();
        }

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'public',
            'requested_role' => $validated['requested_role'],
            'account_status' => 'pending',
            'blood_group' => $validated['blood_group'] ?? null,
            'city' => $validated['city'],
            'donor_opt_in' => $request->boolean('donor_opt_in'),
        ]);

        return redirect()->route('login')->with('status', 'Application received. An administrator must approve your account before access is enabled.');
    }

    public function logout(Request $request): RedirectResponse
    {
        AuditEvent::create([
            'actor_id' => Auth::id(),
            'action' => 'account.logout',
            'created_at' => now(),
        ]);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function setupForm(): View|RedirectResponse
    {
        if (User::where('role', 'admin')->exists() || ! config('hemora.setup_key')) {
            return redirect()->route('home');
        }

        return view('auth.setup');
    }

    public function setupAdmin(Request $request): RedirectResponse
    {
        abort_if(User::where('role', 'admin')->exists() || ! config('hemora.setup_key'), 404);

        $validated = $request->validate([
            'setup_key' => ['required', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => $this->passwordRules(),
        ]);

        abort_unless(hash_equals((string) config('hemora.setup_key'), $validated['setup_key']), 403);

        $admin = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'admin',
            'requested_role' => 'admin',
            'account_status' => 'active',
        ]);

        AuditEvent::create([
            'actor_id' => $admin->id,
            'action' => 'admin.initialized',
            'subject_type' => User::class,
            'subject_id' => $admin->id,
            'created_at' => now(),
        ]);

        Auth::login($admin);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('status', 'Administrator account created. Remove INSTALL_KEY from the server environment now.');
    }

    private function passwordRules(): array
    {
        return [
            'required',
            'string',
            'min:15',
            'max:72',
            'confirmed',
            static function (string $attribute, mixed $value, \Closure $fail): void {
                if (is_string($value) && strlen($value) > 72) {
                    $fail('Passwords must be no more than 72 bytes for the configured password hasher.');
                }
            },
        ];
    }
}
