<?php

declare(strict_types=1);

namespace Xormania\UXor;

/** Static checks for the documented (or configured) installation layout, never a runtime health verdict. */
final class ComponentWiring
{
    private const CONTROLLERS = [
        'modal' => 'flowbite_modal_controller.js',
        'data-table' => 'data_table_controller.js',
        'editor' => 'editor_controller.js',
        'dropzone' => 'dropzone_assist_controller.js',
    ];

    public function findings(array $project, array $component, string $profile): array
    {
        if (!in_array($profile, ['auto', 'assetmapper', 'custom'], true)) {
            throw new \InvalidArgumentException('Asset profile must be auto, assetmapper, or custom.');
        }

        $paths = $project['config']['paths'] ?? [
            'importmap' => 'importmap.php',
            'controllers_dir' => 'assets/controllers',
            'controllers_json' => 'assets/controllers.json',
            'styles_dir' => 'assets/styles',
            'app_stylesheet' => 'assets/styles/app.css',
        ];
        $name = $component['name'];
        $reference = 'uxor://reference/'.$component['documentation'];
        $mapper = $project['packages']['symfony/asset-mapper'];
        $conventional = 'assetmapper' === $profile || ('auto' === $profile
            && (null !== $mapper['declared_in'] || null !== $mapper['installed_version'])
            && is_file($project['root'].'/'.$paths['importmap']));

        $result = [];
        $add = static function (string $check, string $subject, ?bool $passes, array $evidence, string $action) use (&$result, $reference): void {
            $result[] = [
                'check' => $check,
                'subject' => $subject,
                'status' => null === $passes ? 'unknown' : ($passes ? 'pass' : 'fail'),
                'evidence' => $evidence + ['reference' => $reference, 'scope' => 'static documented installation layout'],
                'suggested_action' => true === $passes ? null : $action,
            ];
        };

        $root = $project['root'];
        $importmap = $conventional ? $this->read($root, $paths['importmap']) : null;
        foreach ($component['manifest']['dependencies']['importmap'] ?? [] as $dependency) {
            $add(
                'component_importmap',
                $dependency,
                null === $importmap ? null : $this->hasLiteralKey($importmap, $dependency),
                ['file' => $paths['importmap'], 'profile' => $profile],
                'Complete the component manifest importmap requirements, or verify the equivalent custom asset pipeline.',
            );
        }

        if (isset(self::CONTROLLERS[$name])) {
            $path = $paths['controllers_dir'].'/'.self::CONTROLLERS[$name];
            $add(
                'component_controller_file',
                $path,
                $conventional ? null !== $this->read($root, $path) : null,
                ['file' => $path, 'profile' => $profile],
                'Check the copied local Stimulus controller and its discovery path; configure extra.uxor.paths or use the custom profile for relocated behavior.',
            );
        }

        if (in_array($name, ['editor', 'dropzone'], true)) {
            $filename = 'uxor-'.$name.'.css';
            $path = $paths['styles_dir'].'/'.$filename;
            $css = $conventional ? $this->read($root, $paths['app_stylesheet']) : null;
            $add(
                'component_stylesheet_file',
                $path,
                $conventional ? null !== $this->read($root, $path) : null,
                ['file' => $path, 'profile' => $profile],
                'Check the stylesheet copied by Toolkit or its customized application equivalent.',
            );
            $css = null === $css ? null : preg_replace('~/\*.*?\*/~s', '', $css);
            $imported = null === $css ? null : 1 === preg_match('~@import\s+(?:url\(\s*)?[\'"](?:\./)?'.preg_quote($filename, '~').'[\'"]~', $css);
            $add(
                'component_stylesheet_import',
                $filename,
                $imported,
                ['file' => $paths['app_stylesheet'], 'profile' => $profile],
                'Import the component stylesheet after the kit stylesheet as its README describes, or verify its custom build entry point.',
            );
        }

        if ('dropzone' === $name) {
            $controllers = $conventional ? $this->read($root, $paths['controllers_json']) : null;
            $config = null;
            if (null !== $controllers) {
                try {
                    $decoded = json_decode($controllers, true, 512, JSON_THROW_ON_ERROR);
                    $candidate = is_array($decoded) ? ($decoded['controllers']['@symfony/ux-dropzone']['dropzone'] ?? []) : [];
                    $config = is_array($candidate) ? $candidate : [];
                } catch (\JsonException) {
                    $config = [];
                }
            }
            $add(
                'component_controller_enabled',
                '@symfony/ux-dropzone/dropzone',
                null === $config ? null : true === ($config['enabled'] ?? null),
                ['file' => $paths['controllers_json'], 'profile' => $profile],
                'Enable the native UX Dropzone controller in controllers.json as the README describes.',
            );
            $autoimport = is_array($config['autoimport'] ?? null) ? $config['autoimport'] : [];
            $add(
                'component_default_stylesheet_disabled',
                '@symfony/ux-dropzone/dist/style.min.css',
                null === $config ? null : array_key_exists('@symfony/ux-dropzone/dist/style.min.css', $autoimport)
                    && false === $autoimport['@symfony/ux-dropzone/dist/style.min.css'],
                ['file' => $paths['controllers_json'], 'profile' => $profile],
                'Disable the upstream Dropzone stylesheet autoimport so the UXor replacement is used.',
            );
            $add(
                'component_importmap',
                '@symfony/ux-dropzone',
                null === $importmap ? null : $this->hasLiteralKey($importmap, '@symfony/ux-dropzone'),
                ['file' => $paths['importmap'], 'profile' => $profile],
                'Complete native UX Dropzone package/Flex setup and its importmap entry, or verify the custom pipeline.',
            );
        }

        $add(
            'component_runtime_verification',
            $name,
            null,
            ['application_executed' => false, 'profile' => $profile],
            'Verify actual controller connection, computed CSS and the requested Turbo/Live/browser journey. Static checks do not prove source provenance or runtime behavior.',
        );

        return $result;
    }

    private function read(string $root, string $path): ?string
    {
        $file = realpath($root.'/'.$path);
        if (false === $file || !str_starts_with($file, $root.DIRECTORY_SEPARATOR) || !is_file($file)
            || !is_readable($file) || filesize($file) > 256 * 1024) {
            return null;
        }
        $value = file_get_contents($file);

        return false === $value ? null : $value;
    }

    private function hasLiteralKey(string $php, string $key): bool
    {
        $tokens = array_values(array_filter(token_get_all($php), static fn ($token): bool => !is_array($token)
            || !in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)));
        foreach ($tokens as $position => $token) {
            if (is_array($token) && T_CONSTANT_ENCAPSED_STRING === $token[0]
                && trim($token[1], "\"'") === $key && is_array($tokens[$position + 1] ?? null)
                && T_DOUBLE_ARROW === $tokens[$position + 1][0]) {
                return true;
            }
        }

        return false;
    }
}
