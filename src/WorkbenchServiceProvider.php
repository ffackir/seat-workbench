<?php
namespace EveWorkbench\Seat;

use Seat\Services\AbstractSeatPlugin;

final class WorkbenchServiceProvider extends AbstractSeatPlugin
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/workbench.php', 'workbench');
        $this->mergeConfigFrom(__DIR__.'/../config/sidebar.php', 'package.sidebar');
    }
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'workbench');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
    }
    public function getName(): string { return 'EVE Workbench'; }
    public function getDescription(): ?string { return 'Private account synchronization for desktop clients.'; }
    public function getPackageRepositoryUrl(): string { return 'https://github.com/ffackir/seat-workbench'; }
    public function getPackagistPackageName(): string { return 'seat-workbench'; }
    public function getPackagistVendorName(): string { return 'ffackir'; }
}
