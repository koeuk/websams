<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;

/**
 * Self-service account changes shared by the teacher and student portals.
 * Identity fields (name, email, ID number, status) stay admin-managed.
 */
class AccountController extends Controller
{
    public function updateProfile(Request $request)
    {
        $data = $request->validate([
            'phone'         => 'nullable|string|max:20',
            'address'       => 'nullable|string|max:255',
            'locale'        => ['nullable', \Illuminate\Validation\Rule::in(\App\Models\User::LOCALES)],
            'emergency_contact_name'  => 'nullable|string|max:255',
            'emergency_contact_phone' => 'nullable|string|max:20',
            'profile_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $user = $request->user();

        if ($request->hasFile('profile_photo')) {
            if ($user->profile_photo) {
                Storage::disk('public')->delete($user->profile_photo);
            }
            $data['profile_photo'] = $request->file('profile_photo')->store('profile-photos', 'public');
        } else {
            unset($data['profile_photo']);
        }

        $user->update($data);

        return response()->json(['message' => 'Profile updated.', 'user' => $user->fresh()]);
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|current_password:sanctum',
            'password'         => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = $request->user();
        $user->update(['password' => Hash::make($request->password)]);

        // Sign out every other device; keep the session that made the change.
        $user->tokens()->where('id', '!=', $user->currentAccessToken()->id)->delete();

        return response()->json(['message' => 'Password changed.']);
    }
}
