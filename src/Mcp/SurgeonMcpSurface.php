<?php

namespace Rushing\Surgeon\Mcp;

use Laravel\Mcp\Server\Transport\FakeTransporter;

/**
 * The surgeon MCP server's advertised surface, reduced to what a client binds to: each mounted
 * tool's name, its input schema (the reflected artisan signature), and the ability that gates it.
 * Sorted by name, so the pinned fixture (tests/Fixtures/mcp-surface.json) diffs line by line.
 *
 * This is the MOUNTED set. A caller with no grant sees it minus every gated tool; the pin test
 * states both counts.
 */
final class SurgeonMcpSurface
{
    /**
     * @return array<int, array{name: string, inputSchema: array<string, mixed>, ability: ?string}>
     */
    public static function build(): array
    {
        $surface = [];

        foreach ((new SurgeonMcpServer(new FakeTransporter))->groups()[0]->tools() as $tool) {
            $surface[] = [
                'name' => $tool->name(),
                'inputSchema' => $tool->toArray()['inputSchema'],
                'ability' => $tool->toolAbility(),
            ];
        }

        usort($surface, static fn (array $a, array $b): int => strcmp($a['name'], $b['name']));

        return $surface;
    }

    /**
     * The surface as the pinned fixture's exact bytes.
     */
    public static function json(): string
    {
        return json_encode(self::build(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n";
    }
}
