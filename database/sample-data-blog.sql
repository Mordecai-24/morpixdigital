-- SAMPLE DATA FOR LOCAL TESTING ONLY. Do not import on the live website.

INSERT INTO blog_categories (name, slug) VALUES
('Sample Category A', 'sample-category-a'),
('Sample Category B', 'sample-category-b');

INSERT INTO blog_posts (category_id, title, slug, excerpt, content, featured_image, featured_image_alt, status, published_at) VALUES
(
    (SELECT id FROM blog_categories WHERE slug = 'sample-category-a'),
    'Sample Article One', 'sample-article-one',
    'A sample excerpt for testing the blog card layout. This is not a real article.',
    '<p>This is sample content for testing the article layout. It is not a real article.</p><h2>A sample heading</h2><p>A paragraph with a <a href="https://example.com">sample link</a> and some <strong>bold text</strong>.</p><ul><li>First sample point</li><li>Second sample point</li></ul><blockquote>A sample quotation.</blockquote><h3>A smaller heading</h3><p>More sample text to check spacing and line length across the article body.</p>',
    NULL, NULL, 'published', '2026-12-01 09:00:00'
),
(
    (SELECT id FROM blog_categories WHERE slug = 'sample-category-a'),
    'Sample Article Two', 'sample-article-two',
    'Another sample excerpt for testing the blog card layout.',
    '<p>Sample content for the second test article.</p><h2>Another sample heading</h2><p>Sample paragraph text.</p>',
    NULL, NULL, 'published', '2026-11-20 09:00:00'
),
(
    (SELECT id FROM blog_categories WHERE slug = 'sample-category-b'),
    'Sample Article Three', 'sample-article-three',
    'A third sample excerpt for testing categories and related articles.',
    '<p>Sample content for the third test article.</p><h2>Sample heading</h2><p>Sample paragraph text.</p>',
    NULL, NULL, 'published', '2026-11-10 09:00:00'
),
(
    (SELECT id FROM blog_categories WHERE slug = 'sample-category-b'),
    'Sample Article Four', 'sample-article-four',
    'A fourth sample excerpt for testing the grid layout.',
    '<p>Sample content for the fourth test article.</p>',
    NULL, NULL, 'published', '2026-10-30 09:00:00'
),
(
    (SELECT id FROM blog_categories WHERE slug = 'sample-category-b'),
    'Sample Article With Unsafe Markup', 'sample-article-unsafe-markup',
    'This sample contains dangerous HTML that must be removed before display.',
    '<p>Safe paragraph before.</p><script>alert(1)</script><img src="x" onerror="alert(1)"><p onclick="alert(1)">The click handler on this paragraph must be removed.</p><a href="javascript:alert(1)">Unsafe link text</a><iframe src="https://example.com"></iframe><p>Safe paragraph after.</p>',
    NULL, NULL, 'published', '2026-10-15 09:00:00'
),
(
    (SELECT id FROM blog_categories WHERE slug = 'sample-category-a'),
    'Sample Draft Article', 'sample-draft-article',
    'A draft, so it must never appear on the public website.',
    '<p>Draft content.</p>',
    NULL, NULL, 'draft', NULL
),
(
    (SELECT id FROM blog_categories WHERE slug = 'sample-category-a'),
    'Sample Scheduled Article', 'sample-scheduled-article',
    'Published, but dated in the future, so it must stay hidden for now.',
    '<p>Scheduled content.</p>',
    NULL, NULL, 'published', '2030-01-01 09:00:00'
);