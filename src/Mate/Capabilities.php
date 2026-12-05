<?php

declare(strict_types=1);

namespace Xormania\UXor\Mate;

use Symfony\AI\Mate\Attribute\MateResource;
use Symfony\AI\Mate\Attribute\MateResourceTemplate;
use Symfony\AI\Mate\Attribute\MateTool;
use Symfony\AI\Mate\Encoding\ResponseEncoder;
use Xormania\UXor\Operations;

final class Capabilities
{
    public function __construct(private readonly Operations $operations, private readonly string $projectRoot)
    {
    }

    /** @param string $query Component intent/name filter; empty lists the catalog. */
    #[MateTool('uxor_catalog', description: 'Find a bounded set of UXor components and documentation references.')]
    public function catalog(string $query = '', string $category = '', int $limit = 10, int $offset = 0): array
    {
        return $this->operations->run('catalog', compact('query', 'category', 'limit', 'offset'));
    }

    /** @param string $name Exact component name from uxor_catalog. */
    #[MateTool('uxor_component', description: 'Inspect one UXor reference component, dependencies and documentation URI.')]
    public function component(string $name): array
    {
        return $this->operations->run('component', compact('name'));
    }

    #[MateTool('uxor_project', description: 'Inspect the bound application packages, configuration paths and component-file evidence without booting it.')]
    public function project(): string
    {
        return ResponseEncoder::encodeUntrusted($this->operations->run('inspect', ['project_root' => $this->projectRoot]));
    }

    /**
     * @param string $component Optional exact installed component name from the catalog.
     * @param string $assetProfile auto, assetmapper, or custom (defaults to extra.uxor.asset-profile).
     */
    #[MateTool('uxor_doctor', description: 'Check UXor runtime dependency placement and selected-component static asset/controller wiring, with explicit runtime unknowns.')]
    public function doctor(string $component = '', string $assetProfile = ''): string
    {
        return ResponseEncoder::encodeUntrusted($this->operations->run('doctor', [
            'project_root' => $this->projectRoot,
            'component' => $component,
            'asset_profile' => $assetProfile,
        ]));
    }

    #[MateResource('uxor://catalog', name: 'UXor catalog', mimeType: 'application/json')]
    public function catalogResource(): array
    {
        return $this->catalog();
    }

    /** @param string $path Exact indexed reference path, e.g. INSTALL.md or modal/README.md. */
    #[MateResourceTemplate('uxor://reference/{path}', name: 'UXor reference', mimeType: 'application/json')]
    public function reference(string $path): array
    {
        return $this->operations->run('reference', compact('path'));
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
        return $this->operations->run('reference', compact('path', 'offset', 'limit'));
    }

    /** @param string $name Known workflow name: customer-management. */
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
