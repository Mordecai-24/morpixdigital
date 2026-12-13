-- SAMPLE DATA FOR LOCAL TESTING ONLY. Do not import on the live website.

INSERT INTO portfolio_projects (title, description, image_path, website_url, is_featured, is_published, sort_order) VALUES
('Sample Project A', 'Sample description for testing the portfolio layout. Replace with a real project.', NULL, 'https://example.com', 1, 1, 1),
('Sample Project B', 'Sample description for testing the portfolio layout. Replace with a real project.', NULL, 'https://example.com', 1, 1, 2),
('Sample Project C', 'Sample description for testing the portfolio layout. Replace with a real project.', NULL, 'https://example.com', 1, 1, 3),
('Sample Project D', 'A published project that is not featured, so it appears on the portfolio page but not on the homepage.', NULL, 'https://example.com', 0, 1, 4),
('Sample Project E (unpublished)', 'This project is unpublished, so it should never appear on the public website.', NULL, 'https://example.com', 1, 0, 5);