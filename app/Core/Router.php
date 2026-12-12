<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Matches the requested URL to a page file and loads it.
 */
final class Router
{
    /**
     * @param array<string, string> $routes URL pattern => page file inside the pages folder
     */
    public function __construct(
        private array $routes,
        private string $pagesPath
    ) {
    }

    public function dispatch(): void
    {
        $rawPath = request_path();
        $path = current_path();

        // One canonical URL per page: "/about/" redirects to "/about"
        if ($rawPath !== $path) {
            $query = (string) ($_SERVER['QUERY_STRING'] ?? '');
            header('Location: ' . url($path) . ($query !== '' ? '?' . $query : ''), true, 301);
            exit;
        }

        foreach ($this->routes as $pattern => $file) {
            $params = $this->match($pattern, $path);

            if ($params !== null) {
                $this->render($file, $params);
                return;
            }
        }

        $this->notFound();
    }

    /**
     * @return array<string, string>|null Captured values, or null when the pattern does not match.
     */
    private function match(string $pattern, string $path): ?array
    {
        if (!str_contains($pattern, '{')) {
            return $pattern === $path ? [] : null;
        }

        $regex = preg_replace('#\{([a-z_]+)\}#', '(?P<$1>[a-z0-9-]+)', $pattern);

        if (preg_match('#^' . $regex . '$#', $path, $matches) !== 1) {
            return null;
        }

        return array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
    }

    /**
     * @param array<string, string> $params
     */
    private function render(string $file, array $params): void
    {
        $fullPath = $this->pagesPath . '/' . $file;

        if (!is_file($fullPath)) {
            $this->notFound();
            return;
        }

        // The closure keeps the page's variables separate from the router's.
        $load = static function (string $pageFile, array $params): void {
            require $pageFile;
        };

        $load($fullPath, $params);
    }

    private function notFound(): void
    {
        http_response_code(404);

        $load = static function (string $pageFile): void {
            require $pageFile;
        };

        $load($this->pagesPath . '/404.php');
    }
}