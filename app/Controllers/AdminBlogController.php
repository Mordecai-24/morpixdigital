<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Slug;
use App\Repositories\BlogAdminRepository;
use App\Security\ArticleContent;
use App\Security\Csrf;
use App\Security\ImageUploader;
use App\Security\Session;
use DateTimeImmutable;
use DateTimeZone;
use PDOException;
use Throwable;

/**
 * Admin actions for blog articles. Only reached by signed-in administrators
 * (the Router enforces that). Call these before any HTML is output.
 */
final class AdminBlogController
{
    private const IMAGE_WIDTH       = 1200;
    private const IMAGE_HEIGHT      = 675;
    private const MAX_CONTENT_CHARS = 100000;
    private const TIMEZONE          = 'Africa/Nairobi';

    private const GENERIC_ERROR = 'Sorry, something went wrong and the article was not saved. Please try again.';

    private BlogAdminRepository $blog;

    public function __construct()
    {
        $this->blog = new BlogAdminRepository();
    }

    /**
     * Add or edit form. Returns null when the article to edit does not exist.
     *
     * @return array<string, mixed>|null
     */
    public function form(?int $id): ?array
    {
        Session::start();

        $post = null;

        if ($id !== null) {
            $post = $this->blog->find($id);

            if ($post === null) {
                return null;
            }
        }

        $categories = $this->blog->categoryOptions();

        $state = [
            'isEdit'       => $id !== null,
            'id'           => $id,
            'categories'   => $categories,
            'values'       => [
                'title'              => (string) ($post['title'] ?? ''),
                'slug'               => (string) ($post['slug'] ?? ''),
                'excerpt'            => (string) ($post['excerpt'] ?? ''),
                'content'            => (string) ($post['content'] ?? ''),
                'category_id'        => $post !== null ? (string) $post['category_id'] : (count($categories) === 1 ? (string) $categories[0]['id'] : ''),
                'author_name'        => (string) ($post['author_name'] ?? config('site.name')),
                'status'             => (string) ($post['status'] ?? 'draft'),
                'published_at'       => !empty($post['published_at']) ? date('Y-m-d\TH:i', strtotime((string) $post['published_at'])) : '',
                'featured_image_alt' => (string) ($post['featured_image_alt'] ?? ''),
                'seo_title'          => (string) ($post['seo_title'] ?? ''),
                'meta_description'   => (string) ($post['meta_description'] ?? ''),
                'canonical_url'      => (string) ($post['canonical_url'] ?? ''),
                'remove_image'       => false,
            ],
            'currentImage' => $post['featured_image'] ?? null,
            'wasLive'      => $post !== null && $post['status'] === 'published',
            'errors'       => [],
            'formError'    => null,
        ];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return $state;
        }

        try {
            return $this->save($state, $post);
        } catch (Throwable $exception) {
            error_log('Admin blog save error: ' . $exception->getMessage());
            $state['formError'] = self::GENERIC_ERROR;

            return $state;
        }
    }

    /** Publish, move back to draft, or delete one article (POST from the list page), then return to the list. */
    public function action(int $id): never
    {
        Session::start();

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect('/admin/blog');
        }

        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            $this->flash('error', 'Your session has expired. Please try again.');
            $this->redirect('/admin/blog');
        }

        try {
            $post = $this->blog->find($id);

            if ($post === null) {
                $this->flash('error', 'That article no longer exists.');
                $this->redirect('/admin/blog');
            }

            $title = (string) $post['title'];

            switch ($this->text('action')) {
                case 'publish':
                    $this->blog->setStatus($id, 'published');
                    $updated = $this->blog->find($id);
                    $future  = $updated !== null && !empty($updated['published_at']) && strtotime((string) $updated['published_at']) > time();

                    $this->flash('success', $future
                        ? '"' . $title . '" is scheduled for ' . date('j M Y, H:i', strtotime((string) $updated['published_at'])) . '.'
                        : '"' . $title . '" is now published.');
                    break;

                case 'unpublish':
                    $this->blog->setStatus($id, 'draft');
                    $this->flash('success', '"' . $title . '" was moved back to drafts and is hidden from the website.');
                    break;

                case 'delete':
                    $this->blog->delete($id);
                    ImageUploader::delete($post['featured_image'] ?? null);
                    $this->flash('success', '"' . $title . '" was deleted.');
                    break;

                default:
                    $this->flash('error', 'Unknown action.');
            }
        } catch (Throwable $exception) {
            error_log('Admin blog action error: ' . $exception->getMessage());
            $this->flash('error', 'Something went wrong. Please try again.');
        }

        $this->redirect('/admin/blog');
    }

    /** JSON endpoint for the editor's Preview tab: returns the article exactly as it would be published. */
    public function preview(): never
    {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');

        Session::start();

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->json(405, false, 'Method not allowed.');
        }

        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            $this->json(403, false, 'Your session has expired. Please reload the page.');
        }

        $content = $this->rawText('content');

        if (mb_strlen($content) > self::MAX_CONTENT_CHARS) {
            $this->json(413, false, 'The article is too long to preview.');
        }

        echo json_encode(
            ['ok' => true, 'html' => ArticleContent::prepare($content)],
            JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP
        );
        exit;
    }

    /**
     * @param array<string, mixed> $state
     * @param array<string, mixed>|null $post
     * @return array<string, mixed>
     */
    private function save(array $state, ?array $post): array
    {
        // A request bigger than PHP's post_max_size arrives with an empty $_POST.
        if ($_POST === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            $state['formError'] = 'The upload is too large. Please choose an image under 2 MB.';

            return $state;
        }

        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            $state['formError'] = 'Your session has expired. Please try again.';

            return $state;
        }

        $values = [
            'title'              => $this->text('title'),
            'slug'               => strtolower($this->text('slug')),
            'excerpt'            => (string) preg_replace('/\s+/', ' ', $this->text('excerpt')),
            'content'            => $this->rawText('content'),
            'category_id'        => $this->text('category_id'),
            'author_name'        => $this->text('author_name'),
            'status'             => $this->text('status'),
            'published_at'       => $this->text('published_at'),
            'featured_image_alt' => $this->text('featured_image_alt'),
            'seo_title'          => $this->text('seo_title'),
            'meta_description'   => (string) preg_replace('/\s+/', ' ', $this->text('meta_description')),
            'canonical_url'      => $this->normalizeUrl($this->text('canonical_url')),
            'remove_image'       => ($_POST['remove_image'] ?? null) === '1',
        ];

        // No web address typed: build one from the title.
        if ($values['slug'] === '') {
            $values['slug'] = Slug::make($values['title'], 150);
        }

        $state['values'] = $values;

        $errors       = $this->validate($values, $state['categories'], $state['isEdit'] ? (int) $state['id'] : null);
        $cleanContent = ArticleContent::prepare($values['content']);

        if (!isset($errors['content'])) {
            $text = trim(html_entity_decode(strip_tags($cleanContent), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

            if (mb_strlen($text) < 50) {
                $errors['content'] = 'Please write at least 50 characters of article text.';
            }
        }

        // Only process the image once everything else is valid.
        $upload    = $_FILES['image'] ?? null;
        $hasUpload = is_array($upload) && (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        $newImage  = null;

        if ($errors === [] && $hasUpload) {
            $result = ImageUploader::store($upload, 'blog', self::IMAGE_WIDTH, self::IMAGE_HEIGHT);

            if ($result['ok']) {
                $newImage = $result['path'];
            } else {
                $errors['image'] = (string) $result['error'];
            }
        }

        if ($errors !== []) {
            $state['errors'] = $errors;

            return $state;
        }

        $oldImage  = $post['featured_image'] ?? null;
        $imagePath = $oldImage;

        if ($newImage !== null) {
            $imagePath = $newImage;
        } elseif ($values['remove_image']) {
            $imagePath = null;
        }

        // Date: the one typed, else the one already stored, else now (when publishing).
        $provided    = $values['published_at'] !== '' ? $this->parseDateTime($values['published_at']) : null;
        $existing    = $post['published_at'] ?? null;
        $publishedAt = $provided ?? $existing ?? ($values['status'] === 'published' ? date('Y-m-d H:i:s') : null);

        $data = [
            'category_id'        => (int) $values['category_id'],
            'title'              => $values['title'],
            'slug'               => $values['slug'],
            'excerpt'            => $values['excerpt'],
            'content'            => $cleanContent,
            'featured_image'     => $imagePath,
            'featured_image_alt' => $imagePath !== null ? $values['featured_image_alt'] : null,
            'author_name'        => $values['author_name'],
            'status'             => $values['status'],
            'published_at'       => $publishedAt,
            'seo_title'          => $values['seo_title'],
            'meta_description'   => $values['meta_description'],
            'canonical_url'      => $values['canonical_url'],
        ];

        try {
            if ($state['isEdit']) {
                $this->blog->update((int) $state['id'], $data);
            } else {
                $this->blog->create($data);
            }
        } catch (PDOException $exception) {
            ImageUploader::delete($newImage); // do not leave an orphan file behind

            // Two people saving the same address at the same moment.
            if ((string) $exception->getCode() === '23000') {
                $state['errors']['slug'] = 'That web address is already used by another article.';

                return $state;
            }

            throw $exception;
        }

        if ($oldImage !== null && $oldImage !== $imagePath) {
            ImageUploader::delete($oldImage);
        }

        $isFuture = $values['status'] === 'published' && $publishedAt !== null && strtotime($publishedAt) > time();

        if ($isFuture) {
            $this->flash('success', 'Article saved and scheduled for ' . date('j M Y, H:i', strtotime($publishedAt)) . '.');
        } elseif ($values['status'] === 'published') {
            $this->flash('success', 'Article saved and published.');
        } else {
            $this->flash('success', 'Draft saved.');
        }

        $this->redirect('/admin/blog');
    }

    /**
     * @param array<string, mixed> $values
     * @param array<int, array<string, mixed>> $categories
     * @return array<string, string>
     */
    private function validate(array $values, array $categories, ?int $exceptId): array
    {
        $errors = [];
        $control = '/[\x00-\x1F\x7F]/';

        $titleLength = mb_strlen($values['title']);

        if ($titleLength < 3 || $titleLength > 200) {
            $errors['title'] = 'Please enter a title between 3 and 200 characters.';
        } elseif (preg_match($control, $values['title']) === 1) {
            $errors['title'] = 'The title contains characters we cannot accept.';
        }

        if ($values['slug'] === '' || strlen($values['slug']) > 200
            || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $values['slug']) !== 1) {
            $errors['slug'] = 'Use only lowercase letters, numbers and single hyphens, for example my-first-article.';
        } elseif ($this->blog->slugExists($values['slug'], $exceptId)) {
            $errors['slug'] = 'That web address is already used by another article.';
        }

        $excerptLength = mb_strlen($values['excerpt']);

        if ($excerptLength < 20 || $excerptLength > 300) {
            $errors['excerpt'] = 'Please write a summary between 20 and 300 characters.';
        } elseif (preg_match($control, $values['excerpt']) === 1) {
            $errors['excerpt'] = 'The summary contains characters we cannot accept.';
        }

        $categoryIds = array_map(static fn (array $category): string => (string) $category['id'], $categories);

        if (!in_array($values['category_id'], $categoryIds, true)) {
            $errors['category_id'] = 'Please choose a category.';
        }

        $authorLength = mb_strlen($values['author_name']);

        if ($authorLength < 2 || $authorLength > 100 || preg_match($control, $values['author_name']) === 1) {
            $errors['author_name'] = 'Please enter an author name between 2 and 100 characters.';
        }

        if (!in_array($values['status'], ['draft', 'published'], true)) {
            $errors['status'] = 'Please choose a status.';
        }

        if ($values['published_at'] !== '' && $this->parseDateTime($values['published_at']) === null) {
            $errors['published_at'] = 'Please enter a valid date and time.';
        }

        if (mb_strlen($values['featured_image_alt']) > 200 || preg_match($control, $values['featured_image_alt']) === 1) {
            $errors['featured_image_alt'] = 'The image description can be up to 200 characters.';
        }

        if (mb_strlen($values['seo_title']) > 70 || preg_match($control, $values['seo_title']) === 1) {
            $errors['seo_title'] = 'The search title can be up to 70 characters.';
        }

        if (mb_strlen($values['meta_description']) > 170 || preg_match($control, $values['meta_description']) === 1) {
            $errors['meta_description'] = 'The search description can be up to 170 characters.';
        }

        if ($values['canonical_url'] !== '' && !$this->isValidWebUrl($values['canonical_url'])) {
            $errors['canonical_url'] = 'Please enter a full web address starting with https://, or leave this empty.';
        }

        if (mb_strlen($values['content']) > self::MAX_CONTENT_CHARS) {
            $errors['content'] = 'The article is too long. The limit is 100,000 characters.';
        } elseif ($values['content'] === '') {
            $errors['content'] = 'Please write the article.';
        }

        return $errors;
    }

    /** "2026-12-20T09:30" in Nairobi time becomes "2026-12-20 09:30:00", or null when invalid. */
    private function parseDateTime(string $value): ?string
    {
        $date   = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value, new DateTimeZone(self::TIMEZONE));
        $errors = DateTimeImmutable::getLastErrors();

        if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            return null;
        }

        $year = (int) $date->format('Y');

        return ($year >= 2000 && $year <= 2100) ? $date->format('Y-m-d H:i:00') : null;
    }

    private function normalizeUrl(string $url): string
    {
        if ($url === '') {
            return '';
        }

        return preg_match('~^[a-z][a-z0-9+.\-]*://~i', $url) === 1 ? $url : 'https://' . $url;
    }

    private function isValidWebUrl(string $url): bool
    {
        if (strlen($url) > 500 || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $parts = parse_url($url);

        return is_array($parts)
            && in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            && str_contains((string) ($parts['host'] ?? ''), '.')
            && !isset($parts['user'])
            && !isset($parts['pass']);
    }

    private function text(string $key): string
    {
        return trim($this->rawText($key));
    }

    /** Text with line breaks normalized but otherwise as typed. */
    private function rawText(string $key): string
    {
        $value = $_POST[$key] ?? '';

        return is_string($value) ? str_replace(["\0", "\r\n", "\r"], ['', "\n", "\n"], $value) : '';
    }

    private function json(int $status, bool $ok, string $message): never
    {
        http_response_code($status);
        echo json_encode(['ok' => $ok, 'message' => $message]);
        exit;
    }

    private function flash(string $type, string $text): void
    {
        Session::set('admin_flash', ['type' => $type, 'text' => $text]);
    }

    private function redirect(string $path): never
    {
        header('Location: ' . url($path), true, 303);
        exit;
    }
}