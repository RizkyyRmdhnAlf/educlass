<?php

namespace App\Providers;

use App\Models\Assignment;
use App\Models\Material;
use App\Models\SubmissionVersion;
use App\Support\Settings;
use Carbon\Carbon;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Controller selalu menulis dari data yang sudah divalidasi, bukan dari input mentah.
        Model::unguard();
        Model::preventLazyLoading($this->app->runningUnitTests());

        Relation::enforceMorphMap([
            'material' => Material::class,
            'assignment' => Assignment::class,
            'submission_version' => SubmissionVersion::class,
        ]);

        if ($proxies = config('app.trusted_proxies')) {
            TrustProxies::at($proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }

        Carbon::setLocale('id');
        Paginator::defaultView('components.pagination');
        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        RateLimiter::for('api-ujian', fn (Request $r) => Limit::perMinute(120)->by('ujian:'.$r->user()?->id));
        RateLimiter::for('absen', fn (Request $r) => Limit::perMinute(30)->by('absen:'.$r->user()?->id));
        RateLimiter::for('unggah', fn (Request $r) => Limit::perMinute(20)->by('unggah:'.$r->user()?->id));
        RateLimiter::for('lupa-sandi', fn (Request $r) => [Limit::perMinute(5)->by($r->ip())]);

        ResetPassword::toMailUsing(fn ($user, string $token) => (new MailMessage)
            ->subject('Atur ulang kata sandi EduClass')
            ->view('mail.reset', ['name' => $user->name, 'url' => route('password.reset', ['token' => $token, 'email' => $user->email])]));

        View::composer(['components.layouts.*', 'auth.*', 'errors.*'], fn ($view) => $view->with('schoolName', Settings::get('school_name')));
    }
}
