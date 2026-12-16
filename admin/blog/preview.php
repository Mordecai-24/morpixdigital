<?php
/**
 * Admin: JSON endpoint behind the editor's Preview tab. POST only.
 */

use App\Controllers\AdminBlogController;

(new AdminBlogController())->preview();