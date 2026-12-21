<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Symfony\Component\Mailer\Bridge\Brevo\Transport\BrevoTransportFactory;
use Symfony\Component\Mailer\Transport\Dsn;
use Symfony\Component\Mailer\Transport\TransportInterface;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureUrls();
        $this->addBrevoMailer();
    }

    /**
     * Build links from APP_URL when it's an https address, as the live site's is, rather than from the
     * address each request came to. The live site is reached through a proxy with an address of its own,
     * and the host passes each request on to the app as if it came to the host's own address.
     */
    protected function configureUrls(): void
    {
        $url = config('app.url');

        if (is_string($url) && str_starts_with($url, 'https://')) {
            URL::forceRootUrl($url);
        }
    }

    /**
     * Add Brevo as a mailer. Laravel doesn't include it, but Symfony has a package for it.
     * It sends emails through Brevo's web API, because the live site's host blocks SMTP.
     */
    protected function addBrevoMailer(): void
    {
        Mail::extend('brevo', fn (): TransportInterface => (new BrevoTransportFactory)->create(
            new Dsn('brevo+api', 'default', config('services.brevo.key')),
        ));
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
