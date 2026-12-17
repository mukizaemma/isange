<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Support\SpamProtection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Laravel\Jetstream\Jetstream;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        // Same bot check as the site's other public forms (hidden field + minimum fill time).
        SpamProtection::validateRequest(request());

        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => $this->passwordRules(),
            'marketing_opt_in' => ['nullable', 'boolean'],
            'terms' => Jetstream::hasTermsAndPrivacyPolicyFeature() ? ['accepted', 'required'] : '',
        ])->validate();

        return User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => Hash::make($input['password']),
            'role' => User::ROLE_GUEST,
            'signup_source' => User::SIGNUP_WEBSITE,
            'marketing_opt_in' => ! empty($input['marketing_opt_in']),
            'marketing_consented_at' => ! empty($input['marketing_opt_in']) ? now() : null,
            'marketing_unsubscribe_token' => Str::random(64),
        ]);
    }
}
