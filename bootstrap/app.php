<?php

use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // The live site sits behind the host's proxy. Trust its headers, so Laravel
        // makes https links and sees each visitor's own IP address.
        $middleware->trustProxies(at: '*');

        // Set by JavaScript in resources/js/app.js, so Laravel must read it without decrypting it.
        $middleware->encryptCookies(except: ['cookie_notice']);

        $middleware->append(SecurityHeaders::class);

        // Limits signing up and "Forgot password", see FortifyServiceProvider. Other pages aren't limited.
        $middleware->web(append: 'throttle:email-forms');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // An email could not be sent, e.g. because Brevo is down or the daily limit is reached.
        // Say so on the page, instead of showing the "Something went wrong" page. It's still logged.
        $exceptions->render(function (TransportExceptionInterface $e, Request $request): RedirectResponse {
            // The account is saved before its email is sent, so signing up again would not work.
            if ($request->routeIs('register.store')) {
                return redirect()->route('login')
                    ->withInput($request->only('email'))
                    ->with('warning', __('Your account was created, but we could not send the verification email. Log in and click "Resend verification email" to try again.'));
            }

            return back()
                ->withInput($request->only('email'))
                ->with('warning', __('We could not send the email. Please try again in a few minutes.'));
        });
    })->create();
