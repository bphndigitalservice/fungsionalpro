<?php

namespace App\Providers;

use App\Dashboard\DashboardWorkQueue;
use App\Models\Client;
use App\Observers\ClientObserver;
use App\Subscribers\ClientEventSubscriber;
use App\Subscribers\PointEventSubscriber;
use App\Support\BannerDatabaseStorage;
use App\Support\OpenApi\MasterJfOpenApiDocumentTransformer;
use BezhanSalleh\FilamentShield\FilamentShield;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Filament\Facades\Filament;
use Filament\Http\Responses\Auth\RegistrationResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Kenepa\Banner\Contracts\BannerStorage;
use Kenepa\Banner\Services\DatabaseStorageService;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(DashboardWorkQueue::class);

        $this->app->extend(BannerStorage::class, function (BannerStorage $storage): BannerStorage {
            return $storage::class === DatabaseStorageService::class
                ? new BannerDatabaseStorage
                : $storage;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {

        if (app()->environment('production', 'staging')) {
            URL::forceScheme('https');
        }

        $this->app->bind(RegistrationResponse::class, \App\Filament\Pages\Authx\RegistrationResponse::class);

        Authenticate::redirectUsing(fn (): string => Filament::getLoginUrl());
        AuthenticateSession::redirectUsing(
            fn (): string => Filament::getLoginUrl()
        );
        AuthenticationException::redirectUsing(
            fn (): string => Filament::getLoginUrl()
        );

        // Never throw in production (would 500 Filament pages), but always log so
        // N+1s that make every page slow are visible in prod logs.
        Model::preventLazyLoading(true);
        Model::handleLazyLoadingViolationUsing(function (Model $model, string $relation): void {
            logger()->warning(sprintf(
                'Lazy loading [%s] on [%s:%s]',
                $relation,
                $model::class,
                $model->getKey(),
            ));
        });

        Event::subscribe(ClientEventSubscriber::class);
        Event::subscribe(PointEventSubscriber::class);

        Client::observe(ClientObserver::class);

        FilamentShield::prohibitDestructiveCommands($this->app->isProduction());

        VerifyEmail::createUrlUsing(function ($notifiable) {
            return Filament::getVerifyEmailUrl($notifiable);
        });

        Scramble::afterOpenApiGenerated(function (OpenApi $openApi): void {
            MasterJfOpenApiDocumentTransformer::transform($openApi);
        });
    }
}
