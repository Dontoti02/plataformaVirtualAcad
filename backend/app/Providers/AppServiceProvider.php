<?php

namespace App\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Composer usa classmap autoritativo en producción; esto permite cargar
        // clases nuevas montadas vía overrides bajo modules/.
        spl_autoload_register(function (string $class): void {
            $prefix = 'Modules\\';
            if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
                return;
            }
            $relative = substr($class, strlen($prefix));
            $file = base_path('modules/' . str_replace('\\', '/', $relative) . '.php');
            if (is_file($file)) {
                require_once $file;
            }
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
      View::addNamespace('treasury', base_path('modules/Tenant/Modules/Treasury/Blade'));


      Blade::directive('money', function ($amount) {
        return "<?php echo 'S/. ' . number_format($amount, 2); ?>";
    });
    }
}
