<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.guest')]
class ResetPassword extends Component
{
    public $token;

    public $email = '';

    public $password = '';

    public $password_confirmation = '';

    public $showPassword = false;

    public function mount($token)
    {
        $this->token = $token;
        $this->email = request()->query('email', '');

        if (empty($this->token) || empty($this->email)) {
            session()->flash('reset_error', 'Invalid password reset link.');

            return redirect()->route('login');
        }

        $user = User::where('email', $this->email)->where('is_active', 1)->first();

        // Verifies both token authenticity and the 10-minute expiration window
        if (! $user || ! Password::broker()->tokenExists($user, $this->token)) {
            session()->flash('reset_error', 'This password reset link is invalid, expired, or has already been used.');

            return redirect()->route('login');
        }
    }

    public function togglePassword()
    {
        $this->showPassword = ! $this->showPassword;
    }

    public function resetPassword()
    {
        $this->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|min:8|confirmed',
        ], [
            'password.confirmed' => 'The password confirmation does not match.',
            'password.min' => 'Your new password must be at least 8 characters.',
        ]);

        $user = User::where('email', $this->email)->where('is_active', 1)->first();

        if (! $user) {
            session()->flash('reset_error', 'Unable to reset password for this account.');

            return redirect()->route('login');
        }

        // Validates token & 10-minute expiry, updates password, and deletes token (single-use)
        $status = Password::broker()->reset(
            [
                'email' => $this->email,
                'password' => $this->password,
                'password_confirmation' => $this->password_confirmation,
                'token' => $this->token,
            ],
            function ($user, $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                ])->setRememberToken(Str::random(60));

                $user->save();

                // Log out any active sessions for this user across other browsers/devices
                if (Schema::hasTable('sessions')) {
                    DB::table('sessions')
                        ->where('user_id', $user->userID)
                        ->delete();
                }
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            session()->flash('status', 'Your password has been reset successfully! Please log in with your new password.');

            return redirect()->route('login');
        }

        session()->flash('reset_error', 'This password reset link has expired or has already been used. Please request a new one.');

        return redirect()->route('login');
    }

    public function render()
    {
        return view('livewire.reset-password');
    }
}