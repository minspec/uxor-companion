<?php

declare(strict_types=1);

namespace Minspec\UXor\Mate;

use Symfony\AI\Mate\Attribute\MateResource;
use Symfony\AI\Mate\Attribute\MateResourceTemplate;
use Symfony\AI\Mate\Attribute\MateTool;
use Symfony\AI\Mate\Encoding\ResponseEncoder;
use Minspec\UXor\Operations;

final class Capabilities
{
    public function __construct(private readonly Operations $operations, private readonly string $projectRoot)
    {
    }

    /**
     * @param string    $query       Component/block name, Twig tag, or intent filter; empty lists the catalog.
     * @param string    $category    Exact category filter (e.g. Blocks, Basic components, Forms).
     * @param int       $limit       Page size (1-50).
     * @param int       $offset      Pagination offset.
     * @param string    $type        Optional recipe type filter: component or block.
     * @param bool|null $interactive Optional filter for Stimulus-interactive recipes (direct or delegating to interactive dependencies).
     * @param string    $capability  Optional capability filter (interactive, form, live, turbo, icons, php-classes, stylesheets).
     */
    #[MateTool('uxor_catalog', description: 'Find a bounded set of UXor components and page blocks with type, interactivity, and capability filters.')]
    public function catalog(
        string $query = '',
        string $category = '',
        int $limit = 10,
        int $offset = 0,
        string $type = '',
        ?bool $interactive = null,
        string $capability = '',
    ): array {
        return $this->operations->run('catalog', ['project_root' => $this->projectRoot] + compact('query', 'category', 'limit', 'offset', 'type', 'interactive', 'capability'));
    }

    /** @param string $name Exact component or block name from uxor_catalog. */
    #[MateTool('uxor_component', description: 'Inspect one UXor component or block: parsed Twig props/blocks, controllers, transitive dependencies, and documentation URI.')]
    public function component(string $name): array
    {
        return $this->operations->run('component', ['project_root' => $this->projectRoot] + compact('name'));
    }

    #[MateTool('uxor_project', description: 'Inspect the bound application packages, configuration paths and component-file evidence without booting it.')]
    public function project(): string
    {
        return ResponseEncoder::encodeUntrusted($this->operations->run('inspect', ['project_root' => $this->projectRoot]));
    }

    /**
     * @param string $recipes      Comma- or space-separated UXor recipe/block names to plan (e.g. "resource-index,form-page,danger-zone").
     * @param string $assetProfile auto, assetmapper, or custom (defaults to extra.uxor.asset-profile).
     */
    #[MateTool('uxor_plan', description: 'Resolve transitive dependencies and compute exact read-only ux:install, Composer, importmap, CSS, and icon commands for requested UXor recipes/blocks.')]
    public function plan(string $recipes, string $assetProfile = ''): string
    {
        return ResponseEncoder::encodeUntrusted($this->operations->run('plan', [
            'project_root' => $this->projectRoot,
            'recipes' => $recipes,
            'asset_profile' => $assetProfile,
        ]));
    }

    /**
     * @param string $component    Optional exact installed component name from the catalog.
     * @param string $assetProfile auto, assetmapper, or custom (defaults to extra.uxor.asset-profile).
     * @param bool   $allInstalled When true, heuristically detect all installed UXor recipes and check wiring for each.
     */
    #[MateTool('uxor_doctor', description: 'Check UXor runtime dependency placement and static asset/controller/PHP wiring for one component or all installed recipes.')]
    public function doctor(string $component = '', string $assetProfile = '', bool $allInstalled = false): string
    {
        return ResponseEncoder::encodeUntrusted($this->operations->run('doctor', [
            'project_root' => $this->projectRoot,
            'component' => $component,
            'asset_profile' => $assetProfile,
            'all_installed' => $allInstalled,
        ]));
    }

    #[MateResource('uxor://catalog', name: 'UXor catalog', mimeType: 'application/json')]
    public function catalogResource(): array
    {
        return $this->catalog();
    }

    #[MateResource('uxor://workflows', name: 'UXor workflows', mimeType: 'application/json')]
    public function workflowsResource(): array
    {
        return $this->operations->run('workflows');
    }

    /** @param string $path Exact indexed reference path, e.g. INSTALL.md or modal/README.md. */
    #[MateResourceTemplate('uxor://reference/{path}', name: 'UXor reference', mimeType: 'application/json')]
    public function reference(string $path): array
    {
        return $this->operations->run('reference', ['project_root' => $this->projectRoot] + compact('path'));
    }

    #[MateResourceTemplate('uxor://reference/{directory}/{file}', name: 'UXor component or guide reference', mimeType: 'application/json')]
    public function nestedReference(string $directory, string $file): array
    {
        return $this->reference($directory.'/'.$file);
    }

    #[MateResourceTemplate('uxor://reference/{directory}/{subdirectory}/{file}', name: 'UXor nested guide reference', mimeType: 'application/json')]
    public function deeplyNestedReference(string $directory, string $subdirectory, string $file): array
    {
        return $this->reference($directory.'/'.$subdirectory.'/'.$file);
    }

    /** @param string $path Exact reference key; use next_offset to continue a truncated document. */
    #[MateTool('uxor_reference', description: 'Read a bounded page of a bundled UXor reference with continuation offsets.')]
    public function readReference(string $path, int $offset = 0, int $limit = 12000): array
    {
        return $this->operations->run('reference', ['project_root' => $this->projectRoot] + compact('path', 'offset', 'limit'));
    }

    /** @param string $name Workflow name (see uxor://workflows; e.g. crud-resource-screens, app-shell-dashboard, customer-management). */
    #[MateTool('uxor_workflow', description: 'Read a practical UXor-authored application workflow with bounded pages and continuation offsets.')]
    public function workflow(string $name, int $offset = 0, int $limit = 12000): array
    {
        return $this->operations->run('workflow', compact('name', 'offset', 'limit'));
    }

    #[MateResourceTemplate('uxor://workflow/{name}', name: 'UXor application workflow', mimeType: 'application/json')]
    public function workflowResource(string $name): array
    {
        return $this->workflow($name);
    }
}
