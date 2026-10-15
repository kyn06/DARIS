<?php

namespace App\Providers;

use App\Database\EncryptingMariaDbConnection;
use App\Database\EncryptingMySqlConnection;
use App\View\Composers\LayoutComposer;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Keep application helpers available when Composer's generated file list is stale.
        require_once app_path('Support/helpers.php');

        // Field encryption: decrypt every SELECT and encrypt builder writes (App\Support\FieldEncryption).
        Connection::resolverFor('mysql', fn ($pdo, $database, $prefix, $config) => new EncryptingMySqlConnection($pdo, $database, $prefix, $config));
        Connection::resolverFor('mariadb', fn ($pdo, $database, $prefix, $config) => new EncryptingMariaDbConnection($pdo, $database, $prefix, $config));
    }

    public function boot(): void
    {
        // Hidden CSRF field under the name the DARIS forms and scripts read.
        Blade::directive('darisCsrf', fn () => '<?php echo \App\Helpers\Security::csrfField(); ?>');

        View::composer(['layouts.sidebar', 'layouts.topbar'], LayoutComposer::class);
    }
}
