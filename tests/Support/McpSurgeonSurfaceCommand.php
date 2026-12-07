<?php

namespace Rushing\Surgeon\Tests\Support;

use Illuminate\Console\Command;
use Rushing\Surgeon\Mcp\SurgeonMcpSurface;

/**
 * Testbench-only: re-pin the surgeon MCP surface fixture.
 *
 *   vendor/bin/testbench mcp:surgeon-surface          # prints the diff; non-zero when it drifted
 *   vendor/bin/testbench mcp:surgeon-surface --write  # rewrites tests/Fixtures/mcp-surface.json
 *
 * Deliberately NOT a `surgeon:*` command: those are reflected into MCP tools, and this one
 * must never become part of the surface it pins.
 */
class McpSurgeonSurfaceCommand extends Command
{
    protected $signature = 'mcp:surgeon-surface {--write : Rewrite the pinned fixture}';

    protected $description = 'Compare (or --write) the pinned surgeon MCP surface fixture';

    public static function fixturePath(): string
    {
        return dirname(__DIR__).'/Fixtures/mcp-surface.json';
    }

    public function handle(): int
    {
        $path = self::fixturePath();
        $live = SurgeonMcpSurface::json();
        $pinned = is_file($path) ? (string) file_get_contents($path) : '';

        if ($this->option('write')) {
            file_put_contents($path, $live);
            $this->info('wrote '.$path.' ('.count(SurgeonMcpSurface::build()).' tools)');

            return self::SUCCESS;
        }

        if ($live === $pinned) {
            $this->info('surface matches '.$path);

            return self::SUCCESS;
        }

        $this->error('surface drifted from '.$path.' (re-run with --write to re-pin):');
        $this->line($this->diff($pinned, $live));

        return self::FAILURE;
    }

    private function diff(string $pinned, string $live): string
    {
        $old = explode("\n", $pinned);
        $new = explode("\n", $live);
        $out = [];

        foreach (array_diff($old, $new) as $line) {
            $out[] = '- '.$line;
        }
        foreach (array_diff($new, $old) as $line) {
            $out[] = '+ '.$line;
        }

        return implode("\n", $out);
    }
}
