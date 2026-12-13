<?php

namespace MyTraceLight\Laravel\Features\Storage;

use Illuminate\Contracts\Filesystem\Cloud as CloudFilesystem;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Filesystem\AwsS3V3Adapter;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Filesystem\FilesystemManager;
use RuntimeException;
use MyTraceLight\Laravel\Features\Feature;

class Integration extends Feature
{
    private const FEATURE_KEY = 'storage';

    private const STORAGE_DRIVER_NAME = 'mytracelight';

    public function isApplicable(): bool
    {
        // Since we only register the driver this feature is always applicable
        return true;
    }

    public function register(): void
    {
        $this->container()->afterResolving(FilesystemManager::class, function (FilesystemManager $filesystemManager): void {
            // Store constants and default feature flags in local variables because `FilesystemManager::extend()`
            // re-binds the closure scope to `FilesystemManager` which causes `self::` and `$this` to resolve
            // on `FilesystemManager` instead of the `Integration` class.
            $driverName = self::STORAGE_DRIVER_NAME;
            $defaultRecordSpans = $this->isTracingFeatureEnabled(self::FEATURE_KEY);
            $defaultRecordBreadcrumbs = $this->isBreadcrumbFeatureEnabled(self::FEATURE_KEY);

            $filesystemManager->extend(
                $driverName,
                function (Application $application, array $config) use ($filesystemManager, $driverName, $defaultRecordSpans, $defaultRecordBreadcrumbs): Filesystem {
                    if (empty($config['mytracelight_disk_name'])) {
                        throw new RuntimeException(sprintf('Missing `mytracelight_disk_name` config key for `%s` filesystem driver.', $driverName));
                    }

                    if (empty($config['mytracelight_original_driver'])) {
                        throw new RuntimeException(sprintf('Missing `mytracelight_original_driver` config key for `%s` filesystem driver.', $driverName));
                    }

                    if ($config['mytracelight_original_driver'] === $driverName) {
                        throw new RuntimeException(sprintf('`mytracelight_original_driver` for MyTraceLight storage integration cannot be the `%s` driver.', $driverName));
                    }

                    $disk = $config['mytracelight_disk_name'];

                    $config['driver'] = $config['mytracelight_original_driver'];
                    unset($config['mytracelight_original_driver']);

                    $diskResolver = (function (string $disk, array $config) {
                        // This is a "hack" to make sure that the original driver is resolved by the FilesystemManager
                        $oldConfig = config("filesystems.disks.{$disk}");

                        config(["filesystems.disks.{$disk}" => $config]);

                        /** @var FilesystemManager $this */
                        $resolved = $this->resolve($disk);

                        config(["filesystems.disks.{$disk}" => $oldConfig]);

                        return $resolved;
                    })->bindTo($filesystemManager, FilesystemManager::class);

                    /** @var Filesystem $originalFilesystem */
                    $originalFilesystem = $diskResolver($disk, $config);

                    $defaultData = ['disk' => $disk, 'driver' => $config['driver']];

                    $recordSpans = $config['mytracelight_enable_spans'] ?? $defaultRecordSpans;
                    $recordBreadcrumbs = $config['mytracelight_enable_breadcrumbs'] ?? $defaultRecordBreadcrumbs;

                    if ($originalFilesystem instanceof AwsS3V3Adapter) {
                        return new MyTraceLightS3V3Adapter($originalFilesystem, $defaultData, $recordSpans, $recordBreadcrumbs);
                    }

                    if ($originalFilesystem instanceof FilesystemAdapter) {
                        return new MyTraceLightFilesystemAdapter($originalFilesystem, $defaultData, $recordSpans, $recordBreadcrumbs);
                    }

                    if ($originalFilesystem instanceof CloudFilesystem) {
                        return new MyTraceLightCloudFilesystem($originalFilesystem, $defaultData, $recordSpans, $recordBreadcrumbs);
                    }

                    return new MyTraceLightFilesystem($originalFilesystem, $defaultData, $recordSpans, $recordBreadcrumbs);
                }
            );
        });
    }

    /**
     * Decorates the configuration for a single disk with MyTraceLight driver configuration.

     * This replaces the driver with a custom driver that will capture performance traces and breadcrumbs.
     *
     * The custom driver will be an instance of @see \MyTraceLight\Laravel\Features\Storage\MyTraceLightS3V3Adapter
     * if the original driver is an @see \Illuminate\Filesystem\AwsS3V3Adapter,
     * and an instance of @see \MyTraceLight\Laravel\Features\Storage\MyTraceLightFilesystemAdapter
     * if the original driver is an @see \Illuminate\Filesystem\FilesystemAdapter.
     * If the original driver is neither of those, it will be @see \MyTraceLight\Laravel\Features\Storage\MyTraceLightFilesystem
     * or @see \MyTraceLight\Laravel\Features\Storage\MyTraceLightCloudFilesystem based on the contract of the original driver.
     *
     * You might run into problems if you expect another specific driver class.
     *
     * @param array<string, mixed> $diskConfig
     *
     * @return array<string, mixed>
     */
    public static function configureDisk(string $diskName, array $diskConfig, bool $enableSpans = true, bool $enableBreadcrumbs = true): array
    {
        $currentDriver = $diskConfig['driver'];

        if ($currentDriver !== self::STORAGE_DRIVER_NAME) {
            $diskConfig['driver'] = self::STORAGE_DRIVER_NAME;
            $diskConfig['mytracelight_disk_name'] = $diskName;
            $diskConfig['mytracelight_original_driver'] = $currentDriver;
            $diskConfig['mytracelight_enable_spans'] = $enableSpans;
            $diskConfig['mytracelight_enable_breadcrumbs'] = $enableBreadcrumbs;
        }

        return $diskConfig;
    }

    /**
     * Decorates the configuration for all disks with MyTraceLight driver configuration.
     *
     * @see self::configureDisk()
     *
     * @param array<string, array<string, mixed>> $diskConfigs
     *
     * @return array<string, array<string, mixed>>
     */
    public static function configureDisks(array $diskConfigs, bool $enableSpans = true, bool $enableBreadcrumbs = true): array
    {
        $diskConfigsWithMyTraceLightDriver = [];
        foreach ($diskConfigs as $diskName => $diskConfig) {
            $diskConfigsWithMyTraceLightDriver[$diskName] = static::configureDisk($diskName, $diskConfig, $enableSpans, $enableBreadcrumbs);
        }

        return $diskConfigsWithMyTraceLightDriver;
    }
}
