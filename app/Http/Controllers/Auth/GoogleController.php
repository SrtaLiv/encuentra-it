<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as GoogleUser;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;

class GoogleController extends Controller
{
    public function redirect(): SymfonyRedirect
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        // google sends no code when the person cancels
        if (! $request->filled('code')) {
            return $this->fail('No se completó el ingreso con Google.');
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (InvalidStateException) {
            return $this->fail('El ingreso con Google venció. Probá de nuevo.');
        } catch (GuzzleException $e) {
            report($e);

            return $this->fail('No pudimos conectar con Google. Probá de nuevo en unos minutos.');
        }

        $user = User::firstWhere('google_id', $googleUser->getId()) ?? $this->linkOrCreate($googleUser);

        if (! $user) {
            return $this->fail('No pudimos ingresar con esa cuenta de Google. Usá otra cuenta o tu email y contraseña.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    private function linkOrCreate(GoogleUser $googleUser): ?User
    {
        // only a verified email proves the person owns the matching account
        if (! $googleUser->getEmail() || ! ($googleUser->getRaw()['email_verified'] ?? false)) {
            return null;
        }

        $email = Str::lower($googleUser->getEmail());
        $user = User::firstWhere('email', $email);

        if ($user?->google_id) {
            return null;
        }

        if ($user) {
            return $this->link($user, $googleUser->getId());
        }

        $user = new User([
            'name' => $googleUser->getName() ?: Str::before($email, '@'),
            'email' => $email,
        ]);
        $user->forceFill(['google_id' => $googleUser->getId(), 'email_verified_at' => now()])->save();

        event(new Registered($user));

        return $user;
    }

    private function link(User $user, string $googleId): User
    {
        $user->google_id = $googleId;

        // whoever set this password never proved they own the email, so revoke their access
        if (! $user->email_verified_at) {
            $user->forceFill([
                'password' => null,
                'remember_token' => Str::random(60),
                'email_verified_at' => now(),
            ]);

            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        $user->save();

        return $user;
    }

    private function fail(string $message): RedirectResponse
    {
        return to_route('login')->withErrors(['google' => $message]);
    }
}
