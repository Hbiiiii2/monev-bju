<?php

declare(strict_types=1);

namespace App\Support;

use App\Http\Controllers\ResourceController;
use Illuminate\Support\Facades\Route;

use function array_values;
use function in_array;

/**
 * Registers the route set that `ResourceIndex.vue` expects from a {@see ResourceController},
 * with optional separate read and write middleware for granular RBAC.
 */
final class ResourceRoutes {
    /**
     * @param  class-string<ResourceController<*>>  $controller
     * @param  list<string>  $actions
     * @param  list<string>  $readMiddleware
     * @param  list<string>  $writeMiddleware
     */
    public static function register(
        string $uri,
        string $controller,
        bool $softDeletes = false,
        bool $sortable = false,
        array $actions = ['index', 'store', 'update', 'destroy'],
        array $readMiddleware = [],
        array $writeMiddleware = [],
    ): void {
        $readActions = array_values(\array_filter(
            $actions,
            static fn (string $action): bool => in_array($action, ['index', 'show'], true),
        ));
        $writeActions = array_values(\array_filter(
            $actions,
            static fn (string $action): bool => !in_array($action, ['index', 'show'], true),
        ));

        if ($readActions !== []) {
            Route::middleware($readMiddleware)->group(static function () use ($uri, $controller, $readActions): void {
                Route::resource($uri, $controller)->only($readActions);
            });
        }

        if ($writeActions !== []) {
            Route::middleware($writeMiddleware)->group(static function () use ($uri, $controller, $softDeletes, $sortable, $writeActions): void {
                Route::post("$uri/bulk-destroy", [$controller, 'bulkDestroy'])->name("$uri.bulk-destroy");

                if ($softDeletes) {
                    Route::post("$uri/bulk-restore", [$controller, 'bulkRestore'])->name("$uri.bulk-restore");
                    Route::post("$uri/bulk-force-destroy", [$controller, 'bulkForceDestroy'])->name("$uri.bulk-force-destroy");
                    Route::post("$uri/{id}/restore", [$controller, 'restore'])->name("$uri.restore");
                    Route::delete("$uri/{id}/force", [$controller, 'forceDestroy'])->name("$uri.force-destroy");
                }

                if ($sortable) {
                    Route::post("$uri/reorder", [$controller, 'reorder'])->name("$uri.reorder");
                }

                Route::resource($uri, $controller)->only($writeActions);
            });
        }
    }
}
