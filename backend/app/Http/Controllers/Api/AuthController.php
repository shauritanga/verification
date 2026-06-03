<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CompanyUser;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function register(Request $request, AuditLogger $audit)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'role' => ['required', 'in:employee,recruiter'],
            'accepted_terms' => ['accepted'],
            'accepted_privacy' => ['accepted'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
            'accepted_terms_at' => now(),
            'accepted_privacy_at' => now(),
        ]);

        if ($data['role'] === 'employee') {
            Employee::create([
                'user_id' => $user->id,
                'full_name' => $user->name,
                'primary_email' => $user->email,
                'primary_phone' => $user->phone ? encrypt($user->phone) : null,
            ]);
        }

        $platformCompany = Company::firstOrCreate(
            ['registration_number' => 'PLATFORM'],
            [
                'legal_name' => 'Verification Platform',
                'contact_name' => 'Platform Operations',
                'contact_email' => 'admin@example.com',
                'status' => 'approved',
                'approved_at' => now(),
            ]
        );

        CompanyUser::create([
            'user_id' => $user->id,
            'role' => $data['role'],
            'status' => 'active',
            'company_id' => $platformCompany->id,
        ]);

        Auth::login($user);
        $audit->log('user_registered', $user);

        return response()->json(['user' => $this->userPayload($user)], 201);
    }

    public function login(Request $request, AuditLogger $audit)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password) || $user->status !== 'active') {
            $audit->log('failed_login', User::class, null, ['email' => $credentials['email']]);
            return response()->json(['message' => 'Invalid credentials.'], 422);
        }

        Auth::login($user);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        $audit->log('login', $user);

        return response()->json(['user' => $this->userPayload($user)]);
    }

    public function logout(Request $request, AuditLogger $audit)
    {
        $audit->log('logout', $request->user());
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Logged out.']);
    }

    public function me(Request $request)
    {
        return response()->json(['user' => $this->userPayload($request->user())]);
    }

    private function userPayload(User $user): array
    {
        $companyUsers = $user->companyUsers()->with('company')->get();

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'roles' => $companyUsers->pluck('role')->unique()->values(),
            'companies' => $companyUsers->map(fn ($membership) => [
                'id' => $membership->company_id,
                'role' => $membership->role,
                'status' => $membership->status,
            ])->values(),
            'employee_id' => $user->employee?->id,
        ];
    }
}
