<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Shared Agent Paths
    |--------------------------------------------------------------------------
    |
    | Claude Code and Codex share AGENTS.md as the single source of guidelines.
    | CLAUDE.md only imports it (@AGENTS.md), so Boost must not write there.
    |
    */

    'agents' => [
        'claude_code' => [
            'guidelines_path' => 'AGENTS.md',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Excluded Guidelines
    |--------------------------------------------------------------------------
    |
    | "deployments" is irrelevant here. "boost" is replaced by the shorter
    | project version in .ai/guidelines/boost.md to save agent context.
    |
    */

    'guidelines' => [
        'exclude' => ['boost', 'deployments'],
    ],

];
