<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$errors = [];

/**
 * @return non-empty-string
 */
function readProjectFile(string $root, string $relativePath, array &$errors): string
{
    $path = $root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
    $contents = @file_get_contents($path);

    if ($contents === false || $contents === '') {
        $errors[] = sprintf('%s is missing or empty.', $relativePath);

        return "\n";
    }

    return $contents;
}

function markdownSection(string $contents, string $heading): string
{
    $quoted = preg_quote($heading, '/');

    if (preg_match('/^## '.$quoted.'\R(?<body>.*?)(?=^## |\z)/ms', $contents, $match) !== 1) {
        return '';
    }

    return trim($match['body']);
}

function verifyIndexLinks(string $root, string $indexPath, string $contents, array &$errors): void
{
    if (preg_match_all('/\[[^\]]+\]\((?<target>[^)]+)\)/', $contents, $matches) === false) {
        $errors[] = sprintf('Could not parse Markdown links in %s.', $indexPath);

        return;
    }

    $baseDirectory = dirname($root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $indexPath));

    foreach ($matches['target'] as $target) {
        $target = trim($target, " <>\t\n\r\0\x0B");

        if ($target === '' || str_starts_with($target, '#') || preg_match('/^[a-z][a-z0-9+.-]*:/i', $target) === 1) {
            continue;
        }

        $pathOnly = rawurldecode(explode('#', $target, 2)[0]);
        $candidate = $baseDirectory.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $pathOnly);

        if (! file_exists($candidate)) {
            $errors[] = sprintf('%s links to missing local target %s.', $indexPath, $target);
        }
    }
}

$readme = readProjectFile($root, 'README.md', $errors);
$docsIndex = readProjectFile($root, 'docs/README.md', $errors);
$status = readProjectFile($root, 'STATUS.md', $errors);
$roadmap = readProjectFile($root, 'docs/ROADMAP.md', $errors);
$context = readProjectFile($root, 'docs/PROJECT_CONTEXT.md', $errors);
$securityWorkflow = readProjectFile($root, '.github/workflows/security-audit.yml', $errors);

verifyIndexLinks($root, 'README.md', $readme, $errors);
verifyIndexLinks($root, 'docs/README.md', $docsIndex, $errors);

foreach (['STATUS.md' => $status, 'docs/ROADMAP.md' => $roadmap] as $path => $contents) {
    if (preg_match('/^Updated: \d{4}-\d{2}-\d{2}$/m', $contents) !== 1) {
        $errors[] = sprintf('%s must declare an ISO Updated date.', $path);
    }
}

$nextPilotSlice = markdownSection($status, 'Next Recommended Pilot Slice');
$currentPriorities = markdownSection($roadmap, 'Current Near-Term Priorities');

if ($nextPilotSlice === '') {
    $errors[] = 'STATUS.md must define the Next Recommended Pilot Slice section.';
}

if (str_contains($nextPilotSlice, 'Confirm the KingHost contract gate')) {
    $errors[] = 'STATUS.md still treats the historical KingHost contract as the active pilot target.';
}

if (! str_contains($nextPilotSlice, 'Hostinger') || ! str_contains($nextPilotSlice, 'offline PDV')) {
    $errors[] = 'STATUS.md must keep the active Hostinger and implemented offline-PDV pilot work visible.';
}

if ($currentPriorities === '') {
    $errors[] = 'docs/ROADMAP.md must define the Current Near-Term Priorities section.';
}

if (str_contains($currentPriorities, 'Design and pilot an offline-first PDV contingency')) {
    $errors[] = 'docs/ROADMAP.md still describes the delivered offline PDV as unimplemented design work.';
}

if (! str_contains($currentPriorities, 'Hostinger') || ! str_contains($currentPriorities, 'implemented prepared-device offline PDV')) {
    $errors[] = 'docs/ROADMAP.md must reflect the active production provider and implemented offline scope.';
}

if (! str_contains($context, 'Production runs on Hostinger shared Linux hosting')) {
    $errors[] = 'docs/PROJECT_CONTEXT.md must identify Hostinger as the production provider.';
}

if (! str_contains($readme, '(docs/deployment/hostinger-production.md)')) {
    $errors[] = 'README.md must link to the active Hostinger production runbook.';
}

$securityWorkflowRequirements = [
    'schedule:' => 'a scheduled trigger',
    'workflow_dispatch:' => 'a manual trigger',
    'permissions:' => 'an explicit permissions boundary',
    'contents: read' => 'read-only repository access',
    'composer audit --locked --no-interaction' => 'a locked Composer audit',
    'npm audit --package-lock-only --omit=dev --audit-level=high' => 'a production npm lock audit',
];

foreach ($securityWorkflowRequirements as $requirement => $description) {
    if (! str_contains($securityWorkflow, $requirement)) {
        $errors[] = sprintf(
            '.github/workflows/security-audit.yml must keep %s.',
            $description,
        );
    }
}

if ($errors !== []) {
    fwrite(STDERR, "Project-state verification failed:\n");

    foreach (array_values(array_unique($errors)) as $error) {
        fwrite(STDERR, sprintf(" - %s\n", $error));
    }

    exit(1);
}

fwrite(STDOUT, "Project documentation state is consistent.\n");
