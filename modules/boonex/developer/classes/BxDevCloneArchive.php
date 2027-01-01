<?php defined('BX_DOL') or die('hack attempt');

final class BxDevCloneException extends RuntimeException
{
}

/** Only a module with a source manifest can opt in. Never scan a site for files to export. */
final class BxDevCloneArchive
{
    private const MANIFEST = 'install/clone-files.txt';
    private const MAX_BYTES = 4194304;
    private const MAX_FILES = 256;

    // A deployment may symlink the release root. Do not follow links inside modules.
    private static function resolve(string $base, string $relative): ?string
    {
        $root = realpath($base);
        if ($root === false) {
            return null;
        }
        $path = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        return realpath($path) === $path && is_file($path) ? $path : null;
    }

    public static function sources(array $modules): array
    {
        $sources = [];
        foreach ($modules as $module) {
            $uri = $module['uri'];
            if (empty($module['enabled']) || !empty($module['preview']) || !empty($module['deprecated']) ||
                !preg_match('/^[a-z][a-z0-9]{1,18}s$/D', $uri) || $module['name'] !== 'bx_' . $uri ||
                $module['path'] !== "boonex/$uri/") {
                continue;
            }
            $manifest = self::resolve(BX_DIRECTORY_PATH_MODULES, $module['path'] . self::MANIFEST);
            if ($manifest !== null && BxDolStudioRolesUtils::getInstance()->isPageAllowed($module['name'])) {
                $sources[$uri] = $module['title'];
            }
        }
        return $sources;
    }

    public static function checkName(string $target, array $modules): void
    {
        if (!preg_match('/^[a-z][a-z0-9]{1,18}s$/D', $target)) {
            throw new DomainException('Invalid target.');
        }

        $names = [];
        foreach ($modules as $module) {
            $names[] = $module['uri'];
            $names[] = preg_replace('/^bx_/', '', rtrim($module['db_prefix'], '_'));
            $names[] = preg_replace('/^Bx/', '', $module['class_prefix']);
        }
        // Include downloaded modules that have not been installed yet.
        foreach (new DirectoryIterator(BX_DIRECTORY_PATH_MODULES . 'boonex') as $dir) {
            if (!$dir->isDot() && $dir->isDir()) {
                $names[] = $dir->getFilename();
            }
        }
        foreach ($names as $name) {
            $name = mb_strtolower($name);
            if ($name !== '' && (str_starts_with($target, $name) || str_starts_with($name, $target))) {
                throw new DomainException('Module names overlap.');
            }
        }
    }

    private static function read(string $root, string $path, int $limit): string
    {
        $file = self::resolve(BX_DIRECTORY_PATH_MODULES, $root . $path);
        if ($limit <= 0 || $file === null || !is_readable($file)) {
            throw new BxDevCloneException('Missing or unsafe module file.');
        }
        $data = file_get_contents($file, false, null, 0, $limit + 1);
        if ($data === false || mb_strlen($data, '8bit') > $limit) {
            throw new BxDevCloneException('Module exceeds the preview limit.');
        }
        return $data;
    }

    public static function build(string $source, string $target, array $modules): string
    {
        if (!isset(self::sources($modules)[$source])) {
            throw new BxDevCloneException('Unsupported source.');
        }
        self::checkName($target, $modules);
        $root = "boonex/$source/";
        $manifest = self::read($root, self::MANIFEST, 32768);
        $paths = preg_split('/\R/', trim($manifest));
        if (count($paths) > self::MAX_FILES || count(array_unique($paths)) !== count($paths)) {
            throw new BxDevCloneException('Invalid manifest.');
        }

        $files = [];
        $limit = self::MAX_BYTES;
        foreach ($paths as $path) {
            BxDevModuleClone::checkPath($path);
            $files[$path] = self::read($root, $path, $limit);
            $limit -= mb_strlen($files[$path], '8bit');
        }
        foreach (['request.php', 'install/config.php', 'install/installer.php', 'install/langs/en.xml',
                  'install/sql/install.sql', 'install/sql/uninstall.sql', 'install/sql/enable.sql', 'install/sql/disable.sql'] as $required) {
            if (empty($files[$required])) {
                throw new BxDevCloneException('Incomplete module manifest.');
            }
        }

        $preview = (new BxDevModuleClone($source, $target))->transform($files);
        return self::package($preview, $target);
    }

    private static function package(array $preview, string $target): string
    {
        if (!extension_loaded('zip')) {
            throw new BxDevCloneException('PHP ZIP is required.');
        }
        $zip = new ZipArchive();
        $temp = tempnam(sys_get_temp_dir(), 'una-clone-');
        if (!$temp) {
            throw new BxDevCloneException('Missing temporary file.');
        }
        try {
            if ($zip->open($temp, ZipArchive::OVERWRITE) !== true) {
                throw new BxDevCloneException('Cannot open archive.');
            }
            foreach ($preview as $path => $data) {
                if (!$zip->addFromString("modules/boonex/$target/$path", $data)) {
                    throw new BxDevCloneException('Cannot write archive.');
                }
            }
            if (!$zip->close() || ($bytes = file_get_contents($temp)) === false) {
                throw new BxDevCloneException('Cannot finish archive.');
            }
            return $bytes;
        } finally {
            unset($zip);
            unlink($temp);
        }
    }
}
