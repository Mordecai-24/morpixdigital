<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Slug;
use App\Repositories\BlogAdminRepository;
use App\Security\Csrf;
use App\Security\Session;
use PDOException;
use Throwable;

/**
 * Admin: blog categories (add, rename, delete). Call handle() before any HTML is output.
 */
final class AdminBlogCategoryController
{
    private BlogAdminRepository $blog;

    public function __construct()
    {
        $this->blog = new BlogAdminRepository();
    }

    /**
     * Handles a submitted form (then redirects), or returns the categories to display.
     *
     * @return array<int, array<string, mixed>>
     */
    public function handle(): array
    {
        Session::start();

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->process();
        }

        return $this->blog->categories();
    }

    private function process(): never
    {
        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            $this->flash('error', 'Your session has expired. Please try again.');
            $this->redirect();
        }

        try {
            switch ($this->text('action')) {
                case 'create':
                    $this->create();
                    break;

                case 'rename':
                    $this->rename();
                    break;

                case 'delete':
                    $this->delete();
                    break;

                default:
                    $this->flash('error', 'Unknown action.');
            }
        } catch (PDOException $exception) {
            // A duplicate name or address saved at the same moment, or a category that still has articles.
            error_log('Admin category error: ' . $exception->getMessage());
            $this->flash('error', 'That change could not be saved. The category may already exist or still have articles.');
        } catch (Throwable $exception) {
            error_log('Admin category error: ' . $exception->getMessage());
            $this->flash('error', 'Something went wrong. Please try again.');
        }

        $this->redirect();
    }

    private function create(): void
    {
        $name  = $this->text('name');
        $error = $this->nameError($name);

        if ($error !== null) {
            $this->flash('error', $error);

            return;
        }

        $slug = Slug::make($name, 100);

        if ($slug === '') {
            $this->flash('error', 'Please use letters or numbers in the category name.');

            return;
        }

        if ($this->blog->categoryNameExists($name) || $this->blog->categorySlugExists($slug)) {
            $this->flash('error', 'A category with this name already exists.');

            return;
        }

        $this->blog->createCategory($name, $slug);
        $this->flash('success', 'Category "' . $name . '" added.');
    }

    private function rename(): void
    {
        $category = $this->blog->findCategory($this->id());

        if ($category === null) {
            $this->flash('error', 'That category no longer exists.');

            return;
        }

        $name  = $this->text('name');
        $error = $this->nameError($name);

        if ($error !== null) {
            $this->flash('error', $error);

            return;
        }

        if ($this->blog->categoryNameExists($name, (int) $category['id'])) {
            $this->flash('error', 'A category with this name already exists.');

            return;
        }

        $this->blog->renameCategory((int) $category['id'], $name);
        $this->flash('success', 'Category renamed to "' . $name . '".');
    }

    private function delete(): void
    {
        $category = $this->blog->findCategory($this->id());

        if ($category === null) {
            $this->flash('error', 'That category no longer exists.');

            return;
        }

        if ((int) $category['post_count'] > 0) {
            $this->flash('error', '"' . $category['name'] . '" still has articles. Move or delete them first.');

            return;
        }

        $this->blog->deleteCategory((int) $category['id']);
        $this->flash('success', 'Category "' . $category['name'] . '" was deleted.');
    }

    private function nameError(string $name): ?string
    {
        $length = mb_strlen($name);

        if ($length < 2 || $length > 80) {
            return 'Please enter a category name between 2 and 80 characters.';
        }

        if (preg_match('/[<>\x00-\x1F\x7F]/', $name) === 1) {
            return 'The category name contains characters we cannot accept.';
        }

        return null;
    }

    private function id(): int
    {
        $value = $this->text('category_id');

        return ctype_digit($value) ? (int) $value : 0;
    }

    private function text(string $key): string
    {
        $value = $_POST[$key] ?? '';

        return is_string($value) ? trim(str_replace("\0", '', $value)) : '';
    }

    private function flash(string $type, string $text): void
    {
        Session::set('admin_flash', ['type' => $type, 'text' => $text]);
    }

    private function redirect(): never
    {
        header('Location: ' . url('/admin/blog/categories'), true, 303);
        exit;
    }
}