<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();
        $photo = $request->file('photo');
        unset($validated['photo']);
        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        if ($photo) {
            $photoPath = 'assets/img/profile/'.Str::uuid().'.jpg';
            $processedPhoto = Image::decode($photo)
                ->cover(512, 512)
                ->encodeUsingFileExtension('jpg', quality: 85);

            File::ensureDirectoryExists(public_path('assets/img/profile'));
            if (File::put(public_path($photoPath), (string) $processedPhoto) === false) {
                return back()->withErrors(['photo' => 'ذخیره عکس انجام نشد؛ دوباره تلاش کنید.'])->withInput();
            }

            if ($user->photo) {
                if (str_starts_with($user->photo, 'assets/img/profile/')) {
                    File::delete(public_path($user->photo));
                } else {
                    Storage::disk('public')->delete($user->photo);
                }
            }
            $user->photo = $photoPath;
        }

        $user->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
