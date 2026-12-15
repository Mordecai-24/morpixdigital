<?php
/**
 * Admin sign-out. Only a POST with a valid CSRF token signs out; anything else goes back to the dashboard.
 */

use App\Controllers\AdminAuthController;

(new AdminAuthController())->handleLogout();