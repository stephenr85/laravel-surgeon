<?php

namespace Rushing\Surgeon\Tests\Support;

use Illuminate\Support\ServiceProvider;

/**
 * Testbench-only provider: registers the `mcp:surgeon-surface` pin command. Loaded by
 * testbench.yaml (for `vendor/bin/testbench`) and by the test case; never by a host app.
 */
class SurfaceServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([McpSurgeonSurfaceCommand::class]);
        }
    }
}
