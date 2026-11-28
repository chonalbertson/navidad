<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Render the public Christmas landing page of FAMILY VALENTIN SULCA.
     */
    public function welcome(): View
    {
        $upcomingEvent = Event::query()
            ->whereIn('status', ['open', 'ready', 'drawn', 'celebrating'])
            ->orderBy('celebration_date')
            ->first()
            ?? Event::query()->latest('celebration_date')->first();

        $stats = [
            'families' => Family::count(),
            'members' => FamilyMember::count(),
            'events' => Event::count(),
        ];

        return view('welcome', [
            'upcomingEvent' => $upcomingEvent,
            'stats' => $stats,
        ]);
    }

    /**
     * Show administrator login form.
     */
    public function showLogin(): View
    {
        return view('auth.login');
    }

    /**
     * Handle administrator login attempt.
     */
    public function login(Request $request, AuditService $auditService): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $remember = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            throw ValidationException::withMessages([
                'email' => 'Las credenciales ingresadas no coinciden con nuestros registros.',
            ]);
        }

        $request->session()->regenerate();

        /** @var User $user */
        $user = Auth::user();

        if ($user->current_family_id === null) {
            $firstFamily = $user->families()->first() ?? ($user->is_super_admin ? Family::query()->first() : null);
            if ($firstFamily !== null) {
                $user->update(['current_family_id' => $firstFamily->id]);
            }
        }

        $auditService->log(
            action: 'auth.login',
            auditable: $user,
            newValues: ['email' => $user->email],
            familyId: $user->current_family_id,
            userId: $user->id,
        );

        return redirect()->intended(route('admin.dashboard'));
    }

    /**
     * Show administrator registration form.
     */
    public function showRegister(): View
    {
        return view('auth.register');
    }

    /**
     * Register a new family administrator and initialize their family workspace.
     */
    public function register(Request $request, AuditService $auditService): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'family_name' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = DB::transaction(function () use ($validated, $auditService): User {
            $familyName = trim((string) ($validated['family_name'] ?? ''));
            if ($familyName === '') {
                $familyName = 'Familia Valentín Sulca';
            }

            $baseSlug = Str::slug($familyName) ?: 'familia-valentin-sulca';
            $slug = $baseSlug;
            $counter = 1;
            while (Family::withTrashed()->where('slug', $slug)->exists()) {
                $counter++;
                $slug = "{$baseSlug}-{$counter}";
            }

            $family = Family::create([
                'name' => $familyName,
                'slug' => $slug,
                'description' => "Espacio oficial de {$familyName} para sorteos navideños y celebraciones familiares.",
                'timezone' => 'America/Lima',
                'currency' => 'PEN',
                'status' => 'active',
            ]);

            $createdUser = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'password' => Hash::make($validated['password']),
                'current_family_id' => $family->id,
            ]);

            $createdUser->families()->attach($family->id, [
                'role' => 'owner',
            ]);

            $auditService->log(
                action: 'auth.registered',
                auditable: $createdUser,
                newValues: [
                    'name' => $createdUser->name,
                    'email' => $createdUser->email,
                    'family_id' => $family->id,
                ],
                familyId: $family->id,
                userId: $createdUser->id,
            );

            return $createdUser;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('admin.dashboard')
            ->with('status', '¡Bienvenido a FAMILY VALENTIN SULCA! Su grupo familiar ha sido creado.');
    }

    /**
     * Log out the authenticated administrator.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    /**
     * Show password recovery request form for administrators.
     */
    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Generate a password recovery token and notify the administrator.
     */
    public function sendResetLink(Request $request, AuditService $auditService): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = User::query()->where('email', $validated['email'])->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'email' => 'No encontramos ningún administrador registrado con ese correo electrónico.',
            ]);
        }

        $token = Password::broker()->createToken($user);
        $resetUrl = route('password.reset', ['token' => $token, 'email' => $user->email]);

        $auditService->log(
            action: 'auth.password_reset_requested',
            auditable: $user,
            newValues: ['email' => $user->email],
            familyId: $user->current_family_id,
            userId: $user->id,
        );

        return redirect()->route('password.request')
            ->with('status', 'Enlace de recuperación generado correctamente. Revisa tu bandeja o utiliza el enlace seguro.')
            ->with('reset_link_preview', $resetUrl);
    }

    /**
     * Show password reset form for a valid token.
     */
    public function showResetPassword(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    /**
     * Reset the administrator's password using a valid token.
     */
    public function resetPassword(Request $request, AuditService $auditService): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::broker()->reset(
            $validated,
            function (User $user, string $password) use ($auditService): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                $auditService->log(
                    action: 'auth.password_reset_completed',
                    auditable: $user,
                    newValues: ['email' => $user->email],
                    familyId: $user->current_family_id,
                    userId: $user->id,
                );
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => 'El token de recuperación es inválido o ha expirado.',
            ]);
        }

        return redirect()->route('login')
            ->with('status', 'Tu contraseña ha sido restablecida exitosamente. Ahora puedes iniciar sesión.');
    }
}
