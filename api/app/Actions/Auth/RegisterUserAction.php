<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class RegisterUserAction
{
    /**
     * @param  array{name: string, email: string, password: string}  $data
     */
    public function execute(array $data): User
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'status_slug' => $this->generateSlug($data['name']),
            'status_title' => "{$data['name']}'s services",
        ]);

        Auth::guard('web')->login($user);

        return $user;
    }

    private function generateSlug(string $name): string
    {
        do {
            $slug = Str::slug($name).'-'.Str::lower(Str::random(6));
        } while (User::where('status_slug', $slug)->exists());

        return $slug;
    }
}
