-- SAMPLE DATA FOR LOCAL TESTING ONLY. Do not import on the live website.

INSERT INTO inquiries (full_name, email, phone, service, message, status, is_read, created_at) VALUES
('Sample Person One', 'sample1@example.com', '+254700000001', 'Website Design',
 'Hello, we are a small business and would like a new website. Could you tell us what you need from us to get started?',
 'new', 0, '2026-12-17 09:15:00'),

('Sample Person Two', 'sample2@example.com', '0712000002', 'Website Redesign',
 'Our current site is old and slow. See www.example.com for what we have now.',
 'new', 0, '2026-12-16 14:40:00'),

('Sample Person Three', 'sample3@example.com', NULL, 'Website Maintenance',
 'We need someone to look after our website every month.',
 'in_progress', 1, '2026-12-15 11:05:00'),

('Sample Person Four', 'sample4@example.com', '+254700000004', 'Not sure yet',
 'I am not sure which service I need. Can we talk?',
 'closed', 1, '2026-12-12 16:30:00'),

('<b>Sample</b> Markup Test', 'markup@example.com', '254700000005', 'Website Design',
 'Escaping test: <script>alert("not run")</script> <img src=x onerror=alert(1)> and a link https://example.com/should-not-be-clickable',
 'new', 0, '2026-12-11 08:00:00'),

('Sample Long Message', 'long@example.com', '+254700000006', 'Website Design',
 'This is a long message to test the layout. It goes on and on so that we can check that the preview in the list is shortened and the full text on the detail page wraps neatly without breaking the page. This is a long message to test the layout. It goes on and on so that we can check that the preview in the list is shortened and the full text on the detail page wraps neatly without breaking the page.\n\nA second paragraph, after a blank line, to check line breaks are kept. Average_percent_100%_test_of_special_characters.',
 'in_progress', 0, '2026-12-10 10:20:00'),

('Sample Person Seven', 'sample7@example.com', '+254700000007', 'Website Redesign',
 'One more sample inquiry so that there are enough rows to test searching and paging.',
 'closed', 1, '2026-12-01 13:00:00');