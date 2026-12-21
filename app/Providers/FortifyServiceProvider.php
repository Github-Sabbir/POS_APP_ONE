<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Models\User;
use App\Models\Employee;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Fortify::authenticateUsing(function (Request $request) {

            $login = trim($request->input(Fortify::username()));

            // First, find account using email.
            $user = User::where('email', $login)->first();

            // If email is not found, search by Employee ID.
            if (!$user) {
                $employeeUserId = Employee::withTrashed()
                    ->where('employee_id', $login)
                    ->value('user_id');

                if ($employeeUserId) {
                    $user = User::find($employeeUserId);
                }
            }

            // Verify user and password.
            if (
                !$user ||
                !Hash::check($request->input('password'), $user->password)
            ) {
                return null;
            }

            // Check employee account status.
            $employee = Employee::withTrashed()
                ->where('user_id', $user->id)
                ->first();

            // Block inactive or deleted employees.
            if (
                $employee &&
                ($employee->trashed() || $employee->status !== 'active')
            ) {
                return null;
            }

            return $user;
        });

        Fortify::createUsersUsing(CreateNewUser::class);

        Fortify::updateUserProfileInformationUsing(
            UpdateUserProfileInformation::class
        );

        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);

        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        Fortify::redirectUserForTwoFactorAuthenticationUsing(
            RedirectIfTwoFactorAuthenticatable::class
        );

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by(
                app(LoginRateLimiter::class)->throttleKeyFor($request)
            );
        });

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by(
                $request->session()->get('login.id')
            );
        });

        RateLimiter::for('passkeys', function (Request $request) {
            $credentialId = $request->input('credential.id');

            return Limit::perMinute(10)->by(
                ($credentialId ?: $request->session()->getId()) .
                '|' . $request->ip()
            );
        });
    }
}
