<?php

use Illuminate\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Transport\FakeTransporter;
use Rushing\McpRegistry\Bridge\ArtisanCommandTool;
use Rushing\Surgeon\Mcp\SurgeonMcpServer;

/**
 * The surgeon MCP server (promoted into the package from the app) reflects every `surgeon:*`
 * command into a tool with ZERO per-command code, and carries the surgeon read/write policy:
 * reads are ungated + read-only, `surgeon:move` is destructive + gated behind `surgeon.write`.
 * These assertions read the reflected {@see ArtisanCommandTool} instances the server mounts —
 * no MCP transport needed.
 *
 * @return array<string, ArtisanCommandTool> tool-name => tool
 */
function surgeon_mcp_tools(): array
{
    $group = (new SurgeonMcpServer(new FakeTransporter))->groups()[0];

    $byName = [];
    foreach ($group->tools() as $tool) {
        $byName[$tool->name()] = $tool;
    }

    return $byName;
}

it('reflects every surgeon:* command into a tool with no per-command class', function () {
    $tools = surgeon_mcp_tools();

    // One reflected tool per registered surgeon command — trace/audit/move/replay/overlay/
    // canonicalize/lint/ping. Every value is the SAME generic bridge class, configured per command.
    expect($tools)->toHaveKeys(['surgeon_trace', 'surgeon_audit', 'surgeon_move', 'surgeon_lint'])
        ->and($tools['surgeon_trace'])->toBeInstanceOf(ArtisanCommandTool::class)
        ->and($tools['surgeon_move'])->toBeInstanceOf(ArtisanCommandTool::class);
});

it('picks up a newly added read command with no MCP-side edit', function () {
    // surgeon:env was added to the provider and to nothing else — it reaches the tool surface
    // through the default policy branch, which is the whole claim the reflection bridge makes.
    $env = surgeon_mcp_tools()['surgeon_env'];

    expect($env)->toBeInstanceOf(ArtisanCommandTool::class)
        ->and($env->toolAbility())->toBeNull()
        ->and($env->annotations())->toMatchArray(['readOnlyHint' => true])
        // The artisan signature IS the advertised schema — no Data class, no hand-authored tool.
        // --json is absent because the bridge forces it and returns structured content.
        ->and(JsonSchema::object($env->schema(...))->toArray()['properties'] ?? [])
        ->toHaveKeys(['path', 'example', 'strict'])
        ->and(JsonSchema::object($env->schema(...))->toArray()['properties'] ?? [])
        ->not->toHaveKey('json');
});

it('exposes read tools ungated and read-only', function () {
    $trace = surgeon_mcp_tools()['surgeon_trace'];

    expect($trace->toolAbility())->toBeNull()
        ->and($trace->annotations())->toMatchArray(['readOnlyHint' => true]);
});

it('gates surgeon:move as destructive behind the surgeon.write ability', function () {
    $move = surgeon_mcp_tools()['surgeon_move'];

    expect($move->toolAbility())->toBe(SurgeonMcpServer::WRITE_ABILITY)
        ->and($move->annotations())->toMatchArray(['destructiveHint' => true]);
});

it('suppresses the write flags off the read-defaulting write-capable commands', function () {
    $tools = surgeon_mcp_tools();

    // surgeon:lint is exposed read-only with --fix hidden, so MCP can never fire the writer.
    $lintSchema = JsonSchema::object($tools['surgeon_lint']->schema(...))->toArray();

    expect($lintSchema['properties'] ?? [])->not->toHaveKey('fix')
        ->and($tools['surgeon_lint']->annotations())->toMatchArray(['readOnlyHint' => true]);
});

it('pins the advertised MCP surface: names, input schemas and abilities', function () {
    $fixture = Rushing\Surgeon\Tests\Support\McpSurgeonSurfaceCommand::fixturePath();

    // Byte-equal to the pinned fixture. A drift is a deliberate re-pin:
    // `vendor/bin/testbench mcp:surgeon-surface --write`, reviewed as a diff.
    expect(Rushing\Surgeon\Mcp\SurgeonMcpSurface::json())->toBe(file_get_contents($fixture));

    // Mounted N; a caller with no grant sees N-1 (surgeon_move is the one gated writer).
    $server = new SurgeonMcpServer(new FakeTransporter);
    $mounted = $server->groups()[0]->tools();
    $visible = (fn (): array => $this->authorizedToolClasses($mounted))->call($server);
    $pinned = json_decode((string) file_get_contents($fixture), true);

    expect($mounted)->toHaveCount(count($pinned))
        ->and($visible)->toHaveCount(count($pinned) - 1)
        ->and(array_map(fn ($tool) => $tool->name(), $visible))->not->toContain('surgeon_move');
});
