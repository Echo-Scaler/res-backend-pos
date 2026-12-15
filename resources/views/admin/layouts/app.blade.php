<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Dashboard') - Restaurant POS Management</title>
    
    <!-- Google Font: Mada -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Mada:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <!-- Tabler Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/dist/tabler-icons.min.css">
    
    <!-- ApexCharts -->
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>

    <style>
        :root {
            /* Exact Soft Ambient Light Palette */
            --bg-body: #f8fafc;
            --bg-header: #ffffff;
            --bg-sidebar: #ffffff;
            --bg-card: #ffffff;
            --bg-card-tint: #eef3e8;
            --bg-hover: #f1f5f9;
            --bg-card-hover: #ffffff;
            
            --border-color: #e2e8f0;
            --border-subtle: #edf2f7;
            --border: #e2e8f0;
            
            --text-main: #0e2617;
            --text-muted: #384d3b;
            --text-light: #4d6350;
            --link-color: #245719;
            --link-hover: #14380f;
            
            --primary: #9ec63b;
            --primary-hover: #8bb42c;
            --primary-light: #e4ebd7;
            --primary-rgb: 158, 198, 59;
            
            --dark-forest: #0c2617;
            --olive-green: #5c8623;
            --lime-green: #9ec63b;
            --sage-tint: #e4ebd7;
            
            --secondary: #122a1b;
            --success: #7ea826;
            --success-light: #e4ebd7;
            --warning: #b59325;
            --warning-light: #faf5d8;
            --danger: #d44c45;
            --danger-light: #fdeeed;
            --info: #5c8623;
            --info-light: #e4ebd7;
            --violet: #122a1b;
            --violet-light: #e4ebd7;
            
            --sidebar-width: 260px;
            --sidebar-collapsed-width: 76px;
            --header-height: 68px;
            --radius-sm: 8px;
            --radius-md: 14px;
            --radius-lg: 20px;
            --shadow-sm: 0 1px 3px rgba(14, 38, 23, 0.04);
            --shadow-md: 0 4px 12px -2px rgba(14, 38, 23, 0.06);
            --shadow-lg: 0 12px 24px -4px rgba(14, 38, 23, 0.08);
            --transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }

        [data-theme="dark"] {
            /* Modern Obsidian / Dark Slate Theme Palette */
            --bg-body: #0b0f17;
            --bg-header: #111724;
            --bg-sidebar: #111724;
            --bg-card: #161e2e;
            --bg-card-tint: #1c2638;
            --bg-hover: #1c263a;
            --bg-card-hover: #1a2335;
            
            --border-color: #222d42;
            --border-subtle: #192233;
            --border: #222d42;
            
            --text-main: #f1f5f9;
            --text-muted: #94a3b8;
            --text-light: #64748b;
            --link-color: #9ec63b;
            --link-hover: #bef264;
            
            --primary: #9ec63b;
            --primary-hover: #b2dc47;
            --primary-light: rgba(158, 198, 59, 0.15);
            --primary-rgb: 158, 198, 59;
            
            --dark-forest: #0b0f17;
            --olive-green: #7ea826;
            --lime-green: #9ec63b;
            --sage-tint: rgba(158, 198, 59, 0.15);
            
            --secondary: #161e2e;
            --success: #22c55e;
            --success-light: rgba(34, 197, 94, 0.15);
            --warning: #eab308;
            --warning-light: rgba(234, 179, 8, 0.15);
            --danger: #ef4444;
            --danger-light: rgba(239, 68, 68, 0.15);
            --info: #38bdf8;
            --info-light: rgba(56, 189, 248, 0.15);
            --violet: #a855f7;
            --violet-light: rgba(168, 85, 247, 0.15);
            
            --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.5);
            --shadow-md: 0 4px 12px rgba(0, 0, 0, 0.6);
            --shadow-lg: 0 10px 24px rgba(0, 0, 0, 0.7);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: "Mada", -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        :focus-visible {
            outline: 3px solid var(--primary);
            outline-offset: 2px;
        }

        .tabular-nums {
            font-variant-numeric: tabular-nums;
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                transition-duration: 0.01ms !important;
            }
        }

        body {
            background-color: var(--bg-body);
            color: var(--text-main);
            min-height: 100vh;
            font-size: 15px;
            line-height: 1.5;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
            transition: background-color var(--transition);
        }

        /* Global Modern Buttons */
        .btn-modern-primary {
            background-color: var(--primary, #9ec63b);
            color: #0f172a !important;
            font-family: inherit;
            font-weight: 700;
            font-size: 0.875rem;
            padding: 0.65rem 1.35rem;
            border-radius: 10px;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            box-shadow: 0 4px 14px rgba(158, 198, 59, 0.32);
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none;
            line-height: 1.4;
        }

        .btn-modern-primary:hover {
            background-color: var(--primary-hover, #8bb42c);
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(158, 198, 59, 0.42);
            color: #0f172a !important;
        }

        .btn-modern-primary:active {
            transform: translateY(0);
        }

        .btn-modern-secondary {
            background-color: var(--bg-card);
            color: var(--text-main) !important;
            font-family: inherit;
            font-weight: 600;
            font-size: 0.875rem;
            padding: 0.65rem 1.25rem;
            border-radius: 10px;
            border: 1px solid var(--border-color);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none;
            line-height: 1.4;
        }

        .btn-modern-secondary:hover {
            background-color: var(--bg-hover);
            border-color: var(--primary, #9ec63b);
            color: var(--primary, #9ec63b) !important;
            transform: translateY(-1px);
        }

        .btn-modern-secondary:active {
            transform: translateY(0);
        }

        /* PreAdmin Main Shell */
        .main-wrapper {
            display: flex;
            min-height: 100vh;
            width: 100%;
        }

        /* Top Header */
        .header {
            height: var(--header-height);
            background-color: var(--bg-header);
            border-bottom: 1px solid var(--border-color);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 1.5rem;
            transition: var(--transition);
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 1.25rem;
            width: var(--sidebar-width);
            flex-shrink: 0;
        }

        .logo-box {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            text-decoration: none;
            color: var(--text-main);
            font-weight: 800;
            font-size: 1.15rem;
        }

        .logo-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: linear-gradient(135deg, var(--primary), var(--olive-green));
            color: var(--dark-forest);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            box-shadow: 0 4px 10px rgba(158, 198, 59, 0.25);
        }

        .header-center {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            flex: 1;
            min-width: 0;
            margin-left: 0.5rem;
        }

        .btn-toggle-sidebar {
            width: 40px;
            height: 40px;
            flex-shrink: 0;
            border-radius: var(--radius-sm);
            border: 1px solid var(--border-color);
            background-color: var(--bg-card);
            color: var(--text-muted);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: var(--transition);
            font-size: 1.2rem;
        }

        .btn-toggle-sidebar:hover {
            color: var(--primary);
            border-color: var(--primary);
            background-color: var(--bg-hover);
        }

        .btn-new-order-quick {
            background-color: #0c2617;
            color: #ffffff;
            border: 1px solid #0c2617;
            border-radius: 9999px;
            padding: 0.48rem 1.15rem;
            min-height: 40px;
            font-size: 0.85rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            white-space: nowrap;
            flex-shrink: 0;
            text-decoration: none;
            cursor: pointer;
            box-shadow: 0 3px 8px rgba(12, 38, 23, 0.2);
            transition: var(--transition);
        }

        .btn-new-order-quick:hover {
            background-color: #1a422b;
            color: #ffffff;
            transform: translateY(-1px);
        }

        .header-search-btn {
            display: inline-flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.65rem;
            flex: 1;
            min-width: 140px;
            max-width: 280px;
            height: 40px;
            padding: 0 0.75rem 0 0.9rem;
            background-color: var(--bg-body);
            border: 1px solid var(--border-color);
            border-radius: 9999px;
            color: var(--text-muted);
            font-size: 0.85rem;
            cursor: pointer;
            transition: var(--transition);
        }

        .header-search-btn:hover {
            border-color: var(--primary);
            background-color: var(--bg-card);
            color: var(--text-main);
        }

        .header-search-left {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            min-width: 0;
        }

        .header-search-label {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .header-search-badge {
            flex-shrink: 0;
            background-color: var(--border-color);
            color: var(--text-muted);
            font-size: 0.7rem;
            font-weight: 700;
            padding: 0.15rem 0.45rem;
            border-radius: 6px;
        }

        /* Header Right Controls */
        .header-right {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            margin-left: 1rem;
            flex-shrink: 0;
        }

        .header-btn {
            width: 40px;
            height: 40px;
            flex-shrink: 0;
            border-radius: 50%;
            border: 1px solid var(--border-color);
            background-color: var(--bg-card);
            color: var(--text-muted);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            position: relative;
            text-decoration: none;
            transition: var(--transition);
            font-size: 1.15rem;
        }

        .header-btn:hover {
            color: var(--primary);
            border-color: var(--primary);
            background-color: var(--bg-hover);
        }

        .btn-badge-dot {
            position: absolute;
            top: 7px;
            right: 8px;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background-color: var(--primary);
            border: 2px solid var(--bg-card);
        }

        /* Dropdown Menus */
        .dropdown {
            position: relative;
        }

        .dropdown-menu {
            position: absolute;
            top: calc(100% + 10px);
            right: 0;
            background-color: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-lg);
            min-width: 240px;
            display: none;
            flex-direction: column;
            z-index: 1050;
            padding: 0.5rem 0;
            animation: fadeIn 0.15s ease-out;
        }

        .dropdown.open .dropdown-menu {
            display: flex;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-6px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .dropdown-header {
            padding: 0.75rem 1rem;
            border-bottom: 1px solid var(--border-color);
        }

        .dropdown-item {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            padding: 0.65rem 1rem;
            color: var(--text-main);
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 500;
            transition: var(--transition);
            border: none;
            background: none;
            width: 100%;
            text-align: left;
            cursor: pointer;
        }

        .dropdown-item:hover {
            background-color: var(--bg-hover);
            color: var(--primary);
        }

        .dropdown-divider {
            height: 1px;
            background-color: var(--border-color);
            margin: 0.35rem 0;
        }

        /* User Profile Pill */
        .user-profile-btn {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            background: none;
            border: none;
            cursor: pointer;
            padding: 0.25rem 0.4rem;
            border-radius: 9999px;
            transition: var(--transition);
        }

        .user-profile-btn:hover {
            background-color: var(--bg-hover);
        }

        .user-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--border-color);
        }

        .user-info-text {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            text-align: left;
        }

        .user-name-title {
            font-size: 0.85rem;
            font-weight: 700;
            color: var(--text-main);
            line-height: 1.2;
        }

        .user-role-badge {
            font-size: 0.7rem;
            font-weight: 700;
            color: var(--primary);
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        /* PreAdmin Sidebar */
        .sidebar {
            width: var(--sidebar-width);
            background-color: var(--bg-sidebar);
            border-right: 1px solid var(--border-color);
            position: fixed;
            top: var(--header-height);
            bottom: 0;
            left: 0;
            z-index: 990;
            display: flex;
            flex-direction: column;
            overflow-y: auto;
            overflow-x: hidden;
            padding: 1.25rem 0.85rem;
            transition: var(--transition);
        }

        .sidebar::-webkit-scrollbar {
            width: 5px;
        }
        .sidebar::-webkit-scrollbar-thumb {
            background-color: var(--border-color);
            border-radius: 4px;
        }

        .sidebar-section-title {
            font-size: 0.7rem;
            font-weight: 800;
            color: var(--text-light);
            text-transform: uppercase;
            letter-spacing: 0.08em;
            padding: 0.85rem 0.75rem 0.35rem;
        }

        .sidebar-nav-list {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 0.2rem;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.65rem 0.85rem;
            border-radius: var(--radius-sm);
            color: var(--text-muted);
            text-decoration: none;
            font-size: 0.875rem;
            font-weight: 600;
            transition: var(--transition);
        }

        .sidebar-link-content {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .sidebar-link i {
            font-size: 1.2rem;
            width: 22px;
            text-align: center;
            transition: var(--transition);
        }

        .sidebar-link:hover {
            color: var(--primary);
            background-color: var(--primary-light);
        }

        .sidebar-link.active {
            background-color: #0c2617;
            color: #ffffff !important;
            font-weight: 700;
            box-shadow: 0 4px 10px rgba(12, 38, 23, 0.25);
        }

        .sidebar-link.active i {
            color: #9ec63b !important;
        }

        [data-theme="dark"] .sidebar-link.active {
            background-color: rgba(158, 198, 59, 0.16);
            color: #f1f5f9 !important;
            border: 1px solid rgba(158, 198, 59, 0.35);
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.4);
        }

        [data-theme="dark"] .sidebar-link.active i {
            color: #bef264 !important;
        }

        .sidebar-badge {
            font-size: 0.7rem;
            font-weight: 700;
            padding: 0.15rem 0.5rem;
            border-radius: 9999px;
            background-color: var(--primary-light);
            color: #0e2617;
        }

        [data-theme="dark"] .sidebar-badge {
            background-color: rgba(158, 198, 59, 0.2);
            color: #bef264;
        }

        .sidebar-link.active .sidebar-badge {
            background-color: rgba(255, 255, 255, 0.2);
            color: #ffffff;
        }

        /* Sidebar Mini / Collapsed Mode */
        body.sidebar-collapsed .sidebar {
            width: var(--sidebar-collapsed-width);
            padding: 1.25rem 0.45rem;
        }
        body.sidebar-collapsed .header-left {
            width: var(--sidebar-collapsed-width);
        }
        body.sidebar-collapsed .sidebar-section-title,
        body.sidebar-collapsed .sidebar-link span,
        body.sidebar-collapsed .sidebar-badge,
        body.sidebar-collapsed .logo-title {
            display: none !important;
        }
        body.sidebar-collapsed .sidebar-link {
            justify-content: center;
            padding: 0.75rem 0;
        }
        body.sidebar-collapsed .page-wrapper {
            margin-left: var(--sidebar-collapsed-width);
        }

        .sidebar-group summary {
            list-style: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.55rem 0.75rem;
            margin: 0.75rem 0 0.25rem;
            border-radius: 8px;
            font-size: 0.72rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--text-muted);
            min-height: 36px;
        }
        .sidebar-group summary::-webkit-details-marker { display: none; }
        .sidebar-group summary:hover { background: var(--bg-hover); color: var(--text-main); }
        .sidebar-group[open] summary .chev { transform: rotate(180deg); }
        .sidebar-group summary .chev { transition: transform 180ms ease; font-size: 0.9rem; }

        /* Page Content Wrapper */
        .page-wrapper {
            flex: 1;
            margin-left: var(--sidebar-width);
            margin-top: var(--header-height);
            min-height: calc(100vh - var(--header-height));
            transition: var(--transition);
            display: flex;
            flex-direction: column;
            width: calc(100% - var(--sidebar-width));
            max-width: 100%;
            min-width: 0;
            overflow-x: hidden;
        }

        body.sidebar-collapsed .page-wrapper {
            margin-left: var(--sidebar-collapsed-width);
            width: calc(100% - var(--sidebar-collapsed-width));
        }

        .content {
            flex: 1;
            padding: 1.75rem 2rem 2.5rem;
            max-width: 1440px;
            width: 100%;
            margin: 0 auto;
            min-width: 0;
        }

        /* Backdrop Overlay for Mobile Drawer */
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(2px);
            z-index: 980;
            opacity: 0;
            transition: opacity 0.25s ease;
        }
        .sidebar-overlay.active {
            display: block;
            opacity: 1;
        }

        /* Alerts */
        .alert {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.9rem 1.25rem;
            border-radius: var(--radius-md);
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .alert-success {
            background-color: var(--success-light);
            border: 1px solid rgba(16, 185, 129, 0.3);
            color: #065f46;
        }
        [data-theme="dark"] .alert-success {
            color: #6ee7b7;
        }

        .alert-danger {
            background-color: var(--danger-light);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #991b1b;
        }
        [data-theme="dark"] .alert-danger {
            color: #fca5a5;
        }

        /* Mobile Hamburger */
        .mobile-btn {
            display: none;
            width: 38px;
            height: 38px;
            border-radius: var(--radius-sm);
            border: 1px solid var(--border-color);
            background-color: var(--bg-card);
            color: var(--text-main);
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 1.25rem;
        }

        @media (max-width: 1024px) {
            body.sidebar-collapsed .sidebar,
            .sidebar {
                width: 260px !important;
                transform: translateX(-100%);
                box-shadow: none;
                z-index: 995;
            }
            body.sidebar-collapsed .sidebar.mobile-open,
            .sidebar.mobile-open {
                transform: translateX(0);
                box-shadow: 0 0 25px rgba(0, 0, 0, 0.45);
            }
            body.sidebar-collapsed .sidebar-section-title,
            body.sidebar-collapsed .sidebar-link span,
            body.sidebar-collapsed .sidebar-badge {
                display: inline-block !important;
            }
            body.sidebar-collapsed .sidebar-link {
                justify-content: space-between !important;
                padding: 0.65rem 0.85rem !important;
            }
            body.sidebar-collapsed .page-wrapper,
            .page-wrapper {
                margin-left: 0 !important;
                width: 100% !important;
            }
            .header-left {
                width: auto;
            }
            .mobile-btn {
                display: flex;
            }
            .btn-toggle-sidebar {
                display: none !important;
            }
            .header-search {
                display: none !important;
            }
            .content {
                padding: 1.25rem 1rem 2rem;
            }
        }

        @media (max-width: 768px) {
            .header {
                padding: 0 1rem;
            }
            .header-center {
                margin-left: 0;
                gap: 0.5rem;
            }
            .btn-new-order-quick span {
                display: none;
            }
            .btn-new-order-quick {
                padding: 0;
                width: 36px;
                height: 36px;
                border-radius: 50%;
                justify-content: center;
            }
            .user-info-text {
                display: none !important;
            }
            .content {
                padding: 1rem 0.75rem 2rem;
            }
        }

        @media (max-width: 480px) {
            .header {
                padding: 0 0.65rem;
            }
            .logo-title {
                display: none !important;
            }
            .header-right {
                gap: 0.35rem;
            }
            .header-btn {
                width: 34px;
                height: 34px;
                font-size: 1rem;
            }
            .user-avatar {
                width: 34px;
                height: 34px;
            }
            .content {
                padding: 0.75rem 0.5rem 1.5rem;
            }
        }

        /* Global Modern Pagination Component */
        .modern-pagination-nav {
            display: flex;
            align-items: center;
        }
        .modern-pagination-list {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            list-style: none;
            margin: 0;
            padding: 0;
        }
        .modern-pagination-list .page-item {
            margin: 0;
            padding: 0;
            list-style: none;
        }
        .modern-pagination-list .page-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 34px;
            height: 34px;
            padding: 0 0.5rem;
            border-radius: 8px;
            font-size: 0.8125rem;
            font-weight: 600;
            font-family: "Mada", sans-serif;
            color: var(--text-main);
            background: var(--bg-body);
            border: 1px solid var(--border-color);
            text-decoration: none;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            user-select: none;
        }
        .modern-pagination-list .page-link:hover:not(.dots) {
            background: var(--bg-hover);
            border-color: #8cb829;
            color: #8cb829;
            transform: translateY(-1px);
            box-shadow: 0 3px 8px rgba(0, 0, 0, 0.04);
        }
        .modern-pagination-list .page-item.active .page-link {
            background: linear-gradient(135deg, #8cb829 0%, #6f9520 100%);
            color: #ffffff;
            border-color: #8cb829;
            font-weight: 700;
            box-shadow: 0 3px 10px rgba(140, 184, 41, 0.35);
            cursor: default;
            transform: none;
        }
        .modern-pagination-list .page-item.disabled .page-link {
            opacity: 0.35;
            cursor: not-allowed;
            background: var(--bg-body);
            border-color: var(--border-color);
            color: var(--text-muted);
            transform: none;
            box-shadow: none;
        }
        .modern-pagination-list .page-link.dots {
            border: none;
            background: transparent;
            cursor: default;
            color: var(--text-muted);
            min-width: 22px;
        }
        .modern-pagination-list .page-arrow {
            font-size: 0.95rem;
        }
    </style>
    @stack('styles')
</head>
<body>
    @auth
    @php
        $userRole = Auth::user()->getRoleNames()->first() ?? 'STAFF';
        $roleClass = match($userRole) {
            'OWNER' => 'role-owner',
            'MANAGER' => 'role-manager',
            'CASHIER' => 'role-cashier',
            default => 'role-staff',
        };
        $avatarName = urlencode(Auth::user()->name);
        $userAvatar = 'https://ui-avatars.com/api/?name='.$avatarName.'&background=ea580c&color=fff&bold=true';
    @endphp

    <!-- PreAdmin Shell -->
    <div class="main-wrapper">

        <!-- Top Header Navigation -->
        <header class="header">
            <div class="header-left">
                <button type="button" class="mobile-btn" id="mobile_btn" title="Toggle Mobile Navigation">
                    <i class="ti ti-menu-2"></i>
                </button>
                <a href="{{ route('admin.dashboard') }}" class="logo-box">
                    <div class="logo-icon">
                        <i class="ti ti-flame"></i>
                    </div>
                    <div class="logo-title">
                        <div style="font-size: 1.05rem; font-weight: 800; line-height: 1.1;">{{ $restaurant->name ?? 'POS Master' }}</div>
                        <div style="font-size: 0.68rem; color: var(--primary); font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase;">Restaurant POS</div>
                    </div>
                </a>
            </div>

            <div class="header-center">
                <button type="button" class="btn-toggle-sidebar" id="toggle_btn" title="Collapse / Expand Sidebar">
                    <i class="ti ti-menu-deep"></i>
                </button>

                <a href="{{ route('admin.orders.index') }}" class="btn-new-order-quick">
                    <i class="ti ti-plus"></i>
                    <span>New Order</span>
                </a>

                <button type="button" class="header-search-btn" id="header-search-trigger" onclick="openCommandPalette()" aria-label="Open quick navigation command palette">
                    <span class="header-search-left">
                        <i class="ti ti-search" style="font-size: 1rem; flex-shrink: 0;"></i>
                        <span class="header-search-label">Quick jump...</span>
                    </span>
                    <kbd class="header-search-badge">⌘K</kbd>
                </button>
            </div>

            <div class="header-right">
                <!-- Language Switcher Dropdown (Myanmar & English) -->
                @php
                    $currentLocale = app()->getLocale();
                @endphp
                <div class="dropdown" id="dropdown-language">
                    <button type="button" class="header-btn" title="{{ __('Language') }}" style="gap: 0.35rem; width: auto; padding: 0 0.75rem; font-weight: 700; font-size: 0.8rem;">
                        <i class="ti ti-world" style="font-size: 1rem; color: var(--primary);"></i>
                        <span>{{ $currentLocale === 'my' ? 'မြန်မာ' : 'EN' }}</span>
                        <i class="ti ti-chevron-down" style="font-size: 0.75rem;"></i>
                    </button>
                    <div class="dropdown-menu" style="width: 150px; right: 0;">
                        <a href="{{ route('lang.switch', 'en') }}" class="dropdown-item {{ $currentLocale !== 'my' ? 'active' : '' }}" style="display: flex; align-items: center; justify-content: space-between;">
                            <span>🇬🇧 English</span>
                            @if($currentLocale !== 'my') <i class="ti ti-check" style="color: var(--primary);"></i> @endif
                        </a>
                        <a href="{{ route('lang.switch', 'my') }}" class="dropdown-item {{ $currentLocale === 'my' ? 'active' : '' }}" style="display: flex; align-items: center; justify-content: space-between;">
                            <span>🇲🇲 မြန်မာ</span>
                            @if($currentLocale === 'my') <i class="ti ti-check" style="color: var(--primary);"></i> @endif
                        </a>
                    </div>
                </div>

                <!-- Theme Mode Toggle -->
                <button type="button" class="header-btn" id="theme-toggle" title="Toggle Dark/Light Mode">
                    <i class="ti ti-moon" id="theme-icon"></i>
                </button>

                <!-- Notifications Dropdown -->
                <div class="dropdown" id="dropdown-notifications">
                    <button type="button" class="header-btn" id="notification_popup" title="Notifications" aria-label="Floor Notifications">
                        <i class="ti ti-bell"></i>
                        <span class="btn-badge-dot" id="notif-bell-dot"></span>
                    </button>
                    <div class="dropdown-menu" style="width: 340px; right: 0;" onclick="event.stopPropagation()">
                        <div class="dropdown-header" style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem;">
                            <div style="display: flex; align-items: center; gap: 0.5rem;">
                                <h6 style="font-size: 0.9rem; font-weight: 700;">Floor Notifications</h6>
                                <span id="notif-count-badge" style="font-size: 0.7rem; background: var(--primary-light); color: var(--primary); font-weight: 700; padding: 0.15rem 0.45rem; border-radius: 9999px;">3 New</span>
                            </div>
                            <button type="button" id="notif-mark-all" onclick="markAllNotificationsRead()" style="background: none; border: none; color: var(--primary); font-size: 0.75rem; font-weight: 700; cursor: pointer;">Mark all read</button>
                        </div>
                        <div id="notif-list" style="max-height: 260px; overflow-y: auto;">
                            <div class="notif-item" data-notif-id="notif-kitchen-ready" onclick="dismissNotification('notif-kitchen-ready')" style="padding: 0.75rem 1rem; border-bottom: 1px solid var(--border-color); display: flex; gap: 0.75rem; cursor: pointer; align-items: flex-start;">
                                <div style="width: 32px; height: 32px; border-radius: 50%; background: var(--info-light); color: var(--info); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                    <i class="ti ti-soup"></i>
                                </div>
                                <div style="flex: 1; min-width: 0;">
                                    <p style="font-size: 0.8rem; font-weight: 600; margin-bottom: 0.15rem;">Kitchen Order Ready</p>
                                    <p style="font-size: 0.75rem; color: var(--text-muted);">Table 04 items cooked &amp; plated</p>
                                    <span style="font-size: 0.7rem; color: var(--text-light);"><i class="ti ti-clock me-1"></i>3 min ago</span>
                                </div>
                                <button type="button" aria-label="Mark notification read" onclick="event.stopPropagation(); dismissNotification('notif-kitchen-ready')" style="background: none; border: none; color: var(--text-muted); cursor: pointer; padding: 0.2rem; font-size: 0.95rem;" title="Mark as read"><i class="ti ti-x"></i></button>
                            </div>
                            <div class="notif-item" data-notif-id="notif-low-stock" onclick="dismissNotification('notif-low-stock')" style="padding: 0.75rem 1rem; border-bottom: 1px solid var(--border-color); display: flex; gap: 0.75rem; cursor: pointer; align-items: flex-start;">
                                <div style="width: 32px; height: 32px; border-radius: 50%; background: var(--danger-light); color: var(--danger); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                    <i class="ti ti-alert-triangle"></i>
                                </div>
                                <div style="flex: 1; min-width: 0;">
                                    <p style="font-size: 0.8rem; font-weight: 600; margin-bottom: 0.15rem;">Low-Stock Warning</p>
                                    <p style="font-size: 0.75rem; color: var(--text-muted);">Cooking Oil under 4 Liters safe limit</p>
                                    <span style="font-size: 0.7rem; color: var(--text-light);"><i class="ti ti-clock me-1"></i>15 min ago</span>
                                </div>
                                <button type="button" aria-label="Mark notification read" onclick="event.stopPropagation(); dismissNotification('notif-low-stock')" style="background: none; border: none; color: var(--text-muted); cursor: pointer; padding: 0.2rem; font-size: 0.95rem;" title="Mark as read"><i class="ti ti-x"></i></button>
                            </div>
                            <div class="notif-item" data-notif-id="notif-payment-done" onclick="dismissNotification('notif-payment-done')" style="padding: 0.75rem 1rem; display: flex; gap: 0.75rem; cursor: pointer; align-items: flex-start;">
                                <div style="width: 32px; height: 32px; border-radius: 50%; background: var(--success-light); color: var(--success); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                    <i class="ti ti-cash"></i>
                                </div>
                                <div style="flex: 1; min-width: 0;">
                                    <p style="font-size: 0.8rem; font-weight: 600; margin-bottom: 0.15rem;">Payment Completed</p>
                                    <p style="font-size: 0.75rem; color: var(--text-muted);">Table 12 bill settled with KBZPay QR</p>
                                    <span style="font-size: 0.7rem; color: var(--text-light);"><i class="ti ti-clock me-1"></i>32 min ago</span>
                                </div>
                                <button type="button" aria-label="Mark notification read" onclick="event.stopPropagation(); dismissNotification('notif-payment-done')" style="background: none; border: none; color: var(--text-muted); cursor: pointer; padding: 0.2rem; font-size: 0.95rem;" title="Mark as read"><i class="ti ti-x"></i></button>
                            </div>
                            <div id="notif-empty-state" style="display: none; padding: 1.75rem 1rem; text-align: center; color: var(--text-muted); font-size: 0.82rem;">
                                <i class="ti ti-circle-check" style="font-size: 1.4rem; color: var(--success); display: block; margin-bottom: 0.35rem;"></i>
                                All caught up — no unread notifications.
                            </div>
                        </div>
                        <div style="padding: 0.5rem; text-align: center; border-top: 1px solid var(--border-color);">
                            <a href="{{ route('admin.orders.index') }}" style="font-size: 0.75rem; color: var(--primary); font-weight: 700; text-decoration: none;">View All Notifications →</a>
                        </div>
                    </div>
                </div>

                <!-- Quick POS Shortcuts Grid -->
                <div class="dropdown" id="dropdown-shortcuts">
                    <button type="button" class="header-btn" title="Quick Applications">
                        <i class="ti ti-grid-dots"></i>
                    </button>
                    <div class="dropdown-menu" style="width: 280px; padding: 0.75rem; right: 0;">
                        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.5rem; text-align: center;">
                            <a href="{{ route('admin.orders.index') }}" style="padding: 0.75rem 0.25rem; border-radius: 8px; text-decoration: none; color: var(--text-main); font-size: 0.75rem; font-weight: 600; display: flex; flex-direction: column; align-items: center; gap: 0.35rem;" class="shortcut-item">
                                <span style="width: 36px; height: 36px; border-radius: 8px; background: var(--primary-light); color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: 1.2rem;"><i class="ti ti-receipt"></i></span>
                                Orders
                            </a>
                            <a href="{{ route('admin.tables.index') }}" style="padding: 0.75rem 0.25rem; border-radius: 8px; text-decoration: none; color: var(--text-main); font-size: 0.75rem; font-weight: 600; display: flex; flex-direction: column; align-items: center; gap: 0.35rem;" class="shortcut-item">
                                <span style="width: 36px; height: 36px; border-radius: 8px; background: var(--info-light); color: var(--info); display: flex; align-items: center; justify-content: center; font-size: 1.2rem;"><i class="ti ti-layout-grid"></i></span>
                                Tables
                            </a>
                            <a href="{{ route('admin.menu.index') }}" style="padding: 0.75rem 0.25rem; border-radius: 8px; text-decoration: none; color: var(--text-main); font-size: 0.75rem; font-weight: 600; display: flex; flex-direction: column; align-items: center; gap: 0.35rem;" class="shortcut-item">
                                <span style="width: 36px; height: 36px; border-radius: 8px; background: var(--success-light); color: var(--success); display: flex; align-items: center; justify-content: center; font-size: 1.2rem;"><i class="ti ti-tools-kitchen-2"></i></span>
                                Menu
                            </a>
                            <a href="{{ route('admin.inventory.index') }}" style="padding: 0.75rem 0.25rem; border-radius: 8px; text-decoration: none; color: var(--text-main); font-size: 0.75rem; font-weight: 600; display: flex; flex-direction: column; align-items: center; gap: 0.35rem;" class="shortcut-item">
                                <span style="width: 36px; height: 36px; border-radius: 8px; background: var(--warning-light); color: var(--warning); display: flex; align-items: center; justify-content: center; font-size: 1.2rem;"><i class="ti ti-box"></i></span>
                                Stock
                            </a>
                            <a href="{{ route('admin.payments.index') }}" style="padding: 0.75rem 0.25rem; border-radius: 8px; text-decoration: none; color: var(--text-main); font-size: 0.75rem; font-weight: 600; display: flex; flex-direction: column; align-items: center; gap: 0.35rem;" class="shortcut-item">
                                <span style="width: 36px; height: 36px; border-radius: 8px; background: var(--violet-light); color: var(--violet); display: flex; align-items: center; justify-content: center; font-size: 1.2rem;"><i class="ti ti-credit-card"></i></span>
                                Payments
                            </a>
                            <a href="{{ route('admin.employees.index') }}" style="padding: 0.75rem 0.25rem; border-radius: 8px; text-decoration: none; color: var(--text-main); font-size: 0.75rem; font-weight: 600; display: flex; flex-direction: column; align-items: center; gap: 0.35rem;" class="shortcut-item">
                                <span style="width: 36px; height: 36px; border-radius: 8px; background: #e2e8f0; color: #475569; display: flex; align-items: center; justify-content: center; font-size: 1.2rem;"><i class="ti ti-users"></i></span>
                                Staff
                            </a>
                            <a href="{{ route('kiosk.index') }}" target="_blank" style="padding: 0.75rem 0.25rem; border-radius: 8px; text-decoration: none; color: var(--text-main); font-size: 0.75rem; font-weight: 600; display: flex; flex-direction: column; align-items: center; gap: 0.35rem;" class="shortcut-item">
                                <span style="width: 36px; height: 36px; border-radius: 8px; background: var(--primary-light); color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: 1.2rem;"><i class="ti ti-device-tablet"></i></span>
                                Kiosk
                            </a>
                            <a href="{{ route('kds.index') }}" target="_blank" style="padding: 0.75rem 0.25rem; border-radius: 8px; text-decoration: none; color: var(--text-main); font-size: 0.75rem; font-weight: 600; display: flex; flex-direction: column; align-items: center; gap: 0.35rem;" class="shortcut-item">
                                <span style="width: 36px; height: 36px; border-radius: 8px; background: var(--warning-light); color: var(--warning); display: flex; align-items: center; justify-content: center; font-size: 1.2rem;"><i class="ti ti-chef-hat"></i></span>
                                KDS
                            </a>
                        </div>
                    </div>
                </div>

                <!-- User Profile Dropdown -->
                <div class="dropdown" id="dropdown-user">
                    <button type="button" class="user-profile-btn">
                        <img src="{{ $userAvatar }}" alt="{{ Auth::user()->name }}" class="user-avatar">
                        <div class="user-info-text">
                            <span class="user-name-title">{{ Auth::user()->name }}</span>
                            <span class="user-role-badge">{{ $userRole }}</span>
                        </div>
                        <i class="ti ti-chevron-down" style="font-size: 0.8rem; color: var(--text-muted); margin-left: 0.2rem;"></i>
                    </button>
                    <div class="dropdown-menu">
                        <div class="dropdown-header">
                            <h6 style="font-size: 0.85rem; font-weight: 700;">{{ Auth::user()->name }}</h6>
                            <span style="font-size: 0.75rem; color: var(--text-muted);">{{ Auth::user()->email ?? 'Executive Owner' }}</span>
                        </div>
                        <a href="{{ route('admin.account.security') }}" class="dropdown-item">
                            <i class="ti ti-user-circle"></i>
                            <span>Profile & Security</span>
                        </a>
                        <a href="{{ route('admin.settings.restaurant') }}" class="dropdown-item">
                            <i class="ti ti-settings"></i>
                            <span>Restaurant Settings</span>
                        </a>
                        <a href="{{ route('admin.audit.logs') }}" class="dropdown-item">
                            <i class="ti ti-history"></i>
                            <span>Audit Activity Trail</span>
                        </a>
                        <div class="dropdown-divider"></div>
                        <form action="{{ route('admin.logout') }}" method="POST" style="margin: 0;">
                            @csrf
                            <button type="submit" class="dropdown-item" style="color: var(--danger);">
                                <i class="ti ti-logout"></i>
                                <span>Logout Account</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <!-- Backdrop Overlay for Mobile Navigation -->
        <div class="sidebar-overlay" id="sidebar_overlay"></div>

        <!-- PreAdmin Collapsible Left Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-section-title">{{ __('Daily Operations') }}</div>
            <ul class="sidebar-nav-list">
                <li>
                    <a href="{{ route('admin.dashboard') }}" class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                        <div class="sidebar-link-content">
                            <i class="ti ti-layout-dashboard"></i>
                            <span>{{ __('Dashboard') }}</span>
                        </div>
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.tables.index') }}" class="sidebar-link {{ request()->routeIs('admin.tables.index') ? 'active' : '' }}">
                        <div class="sidebar-link-content">
                            <i class="ti ti-layout-grid"></i>
                            <span>{{ __('Table Floor Plan') }}</span>
                        </div>
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.orders.index') }}" class="sidebar-link {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">
                        <div class="sidebar-link-content">
                            <i class="ti ti-receipt"></i>
                            <span>{{ __('Kitchen Pass & Check') }}</span>
                        </div>
                    </a>
                </li>
                <li>
                    <a href="{{ route('kiosk.index') }}" target="_blank" class="sidebar-link {{ request()->routeIs('kiosk.*') ? 'active' : '' }}">
                        <div class="sidebar-link-content">
                            <i class="ti ti-device-tablet"></i>
                            <span>{{ __('Self-Checkout Kiosk') }}</span>
                        </div>
                    </a>
                </li>
                <li>
                    <a href="{{ route('kds.index') }}" target="_blank" class="sidebar-link {{ request()->routeIs('kds.*') ? 'active' : '' }}">
                        <div class="sidebar-link-content">
                            <i class="ti ti-chef-hat"></i>
                            <span>{{ __('Kitchen Display (KDS)') }}</span>
                        </div>
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.menu.index') }}" class="sidebar-link {{ request()->routeIs('admin.menu.index') ? 'active' : '' }}">
                        <div class="sidebar-link-content">
                            <i class="ti ti-tools-kitchen-2"></i>
                            <span>{{ __('Menu & Products') }}</span>
                        </div>
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.inventory.index') }}" class="sidebar-link {{ request()->routeIs('admin.inventory.index') ? 'active' : '' }}">
                        <div class="sidebar-link-content">
                            <i class="ti ti-packages"></i>
                            <span>{{ __('Inventory Stock') }}</span>
                        </div>
                        <span class="sidebar-badge" style="background: var(--danger-light); color: var(--danger);">4</span>
                    </a>
                </li>
            </ul>

            <details class="sidebar-group" {{ request()->routeIs('admin.payments.*', 'admin.expenses.*', 'admin.reports.*', 'admin.employees.*', 'admin.roles.*', 'admin.customers.*') ? 'open' : '' }}>
                <summary>
                    <span>{{ __('Finance & Team') }}</span>
                    <i class="ti ti-chevron-down chev"></i>
                </summary>
                <ul class="sidebar-nav-list">
                    <li>
                        <a href="{{ route('admin.payments.index') }}" class="sidebar-link {{ request()->routeIs('admin.payments.index') ? 'active' : '' }}">
                            <div class="sidebar-link-content">
                                <i class="ti ti-credit-card"></i>
                                <span>{{ __('Payments & Drawers') }}</span>
                            </div>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('admin.expenses.index') }}" class="sidebar-link {{ request()->routeIs('admin.expenses.*') ? 'active' : '' }}">
                            <div class="sidebar-link-content">
                                <i class="ti ti-cash-register"></i>
                                <span>{{ __('Expense Tracker') }}</span>
                            </div>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('admin.reports.index') }}" class="sidebar-link {{ request()->routeIs('admin.reports.index') ? 'active' : '' }}">
                            <div class="sidebar-link-content">
                                <i class="ti ti-chart-bar"></i>
                                <span>{{ __('Reports & Analytics') }}</span>
                            </div>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('admin.employees.index') }}" class="sidebar-link {{ request()->routeIs('admin.employees.*') ? 'active' : '' }}">
                            <div class="sidebar-link-content">
                                <i class="ti ti-users-group"></i>
                                <span>{{ __('Employee Directory') }}</span>
                            </div>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('admin.roles.permissions') }}" class="sidebar-link {{ request()->routeIs('admin.roles.permissions') ? 'active' : '' }}">
                            <div class="sidebar-link-content">
                                <i class="ti ti-shield-lock"></i>
                                <span>{{ __('Roles & Permissions') }}</span>
                            </div>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('admin.customers.index') }}" class="sidebar-link {{ request()->routeIs('admin.customers.index') ? 'active' : '' }}">
                            <div class="sidebar-link-content">
                                <i class="ti ti-user-heart"></i>
                                <span>{{ __('Customer CRM') }}</span>
                            </div>
                        </a>
                    </li>
                </ul>
            </details>

            <details class="sidebar-group" {{ request()->routeIs('admin.settings.*', 'admin.audit.*', 'admin.account.*') ? 'open' : '' }}>
                <summary>
                    <span>{{ __('System & Settings') }}</span>
                    <i class="ti ti-chevron-down chev"></i>
                </summary>
                <ul class="sidebar-nav-list">
                    <li>
                        <a href="{{ route('admin.settings.restaurant') }}" class="sidebar-link {{ request()->routeIs('admin.settings.restaurant') ? 'active' : '' }}">
                            <div class="sidebar-link-content">
                                <i class="ti ti-building-store"></i>
                                <span>{{ __('Restaurant Profile') }}</span>
                            </div>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('admin.settings.tax') }}" class="sidebar-link {{ request()->routeIs('admin.settings.tax') ? 'active' : '' }}">
                            <div class="sidebar-link-content">
                                <i class="ti ti-receipt-tax"></i>
                                <span>{{ __('Tax & Service Charge') }}</span>
                            </div>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('admin.settings.business') }}" class="sidebar-link {{ request()->routeIs('admin.settings.business') ? 'active' : '' }}">
                            <div class="sidebar-link-content">
                                <i class="ti ti-printer"></i>
                                <span>{{ __('Printers & Business') }}</span>
                            </div>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('admin.audit.logs') }}" class="sidebar-link {{ request()->routeIs('admin.audit.logs') ? 'active' : '' }}">
                            <div class="sidebar-link-content">
                                <i class="ti ti-file-text"></i>
                                <span>{{ __('Audit Trail Logs') }}</span>
                            </div>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('admin.account.security') }}" class="sidebar-link {{ request()->routeIs('admin.account.security') ? 'active' : '' }}">
                            <div class="sidebar-link-content">
                                <i class="ti ti-lock-check"></i>
                                <span>{{ __('Security & Account') }}</span>
                            </div>
                        </a>
                    </li>
                </ul>
            </details>
        </aside>

        <!-- Main Content Area -->
        <div class="page-wrapper">
            <main class="content">
                @if (session('status'))
                    <div class="alert alert-success">
                        <i class="ti ti-circle-check fs-5"></i>
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                @if (session('success'))
                    <div class="alert alert-success">
                        <i class="ti ti-circle-check fs-5"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if (session('error'))
                    <div class="alert alert-danger">
                        <i class="ti ti-alert-circle fs-5"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <i class="ti ti-alert-circle fs-5"></i>
                        <div>
                            @foreach ($errors->all() as $error)
                                <div>{{ $error }}</div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>

    </div>
    @endauth

    @guest
    <div style="min-height: 100vh; display: flex; flex-direction: column; justify-content: center; padding: 2rem 1rem;">
        <main style="max-width: 480px; margin: 0 auto; width: 100%;">
            @if (session('status'))
                <div class="alert alert-success">
                    <i class="ti ti-circle-check fs-5"></i>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @if (session('success'))
                <div class="alert alert-success">
                    <i class="ti ti-circle-check fs-5"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger">
                    <i class="ti ti-alert-circle fs-5"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger">
                    <i class="ti ti-alert-circle fs-5"></i>
                    <div>
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
    @endguest

    <script>
        // Sidebar Toggle Collapse
        const toggleBtn = document.getElementById('toggle_btn');
        if (toggleBtn) {
            toggleBtn.addEventListener('click', () => {
                document.body.classList.toggle('sidebar-collapsed');
                localStorage.setItem('pos_sidebar_collapsed', document.body.classList.contains('sidebar-collapsed'));
            });
            if (localStorage.getItem('pos_sidebar_collapsed') === 'true') {
                document.body.classList.add('sidebar-collapsed');
            }
        }

        // Mobile Sidebar Drawer
        const mobileBtn = document.getElementById('mobile_btn');
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.getElementById('sidebar_overlay');

        function toggleMobileSidebar() {
            if (sidebar) {
                const isOpen = sidebar.classList.toggle('mobile-open');
                if (sidebarOverlay) {
                    sidebarOverlay.classList.toggle('active', isOpen);
                }
            }
        }

        function closeMobileSidebar() {
            if (sidebar) sidebar.classList.remove('mobile-open');
            if (sidebarOverlay) sidebarOverlay.classList.remove('active');
        }

        if (mobileBtn) {
            mobileBtn.addEventListener('click', toggleMobileSidebar);
        }
        if (sidebarOverlay) {
            sidebarOverlay.addEventListener('click', closeMobileSidebar);
        }
        document.querySelectorAll('.sidebar-link').forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth <= 1024) {
                    closeMobileSidebar();
                }
            });
        });

        // Dropdown toggles
        document.querySelectorAll('.dropdown').forEach(drop => {
            const btn = drop.querySelector('button');
            if (btn) {
                btn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const isOpen = drop.classList.contains('open');
                    document.querySelectorAll('.dropdown').forEach(d => d.classList.remove('open'));
                    if (!isOpen) drop.classList.add('open');
                });
            }
        });
        document.addEventListener('click', () => {
            document.querySelectorAll('.dropdown').forEach(d => d.classList.remove('open'));
        });

        // Theme Toggle (Dark / Light)
        const themeToggle = document.getElementById('theme-toggle');
        const themeIcon = document.getElementById('theme-icon');
        const html = document.documentElement;

        function setTheme(theme) {
            html.setAttribute('data-theme', theme);
            localStorage.setItem('pos_theme', theme);
            if (themeIcon) {
                themeIcon.className = theme === 'dark' ? 'ti ti-sun' : 'ti ti-moon';
            }
        }

        let savedTheme = localStorage.getItem('pos_theme');
        if (!savedTheme || savedTheme === 'dark') {
            savedTheme = 'light';
            localStorage.setItem('pos_theme', 'light');
        }
        setTheme(savedTheme);

        if (themeToggle) {
            themeToggle.addEventListener('click', () => {
                const current = html.getAttribute('data-theme');
                setTheme(current === 'dark' ? 'light' : 'dark');
            });
        }
    </script>

    <!-- 2026 Global Command Palette (⌘K / Ctrl+K) -->
    <div id="cmd-palette" role="dialog" aria-modal="true" aria-label="Quick POS Navigation" style="display:none; position:fixed; inset:0; background:rgba(5,8,14,0.72); backdrop-filter:blur(4px); z-index:9999; place-items:start center; padding-top:10vh;">
        <div style="width:100%; max-width:560px; background:var(--bg-card); border:1px solid var(--border-color); border-radius:16px; box-shadow:var(--shadow-lg); overflow:hidden;">
            <div style="padding:0.85rem 1rem; border-bottom:1px solid var(--border-color); display:flex; align-items:center; gap:0.65rem;">
                <i class="ti ti-search" style="color:var(--primary); font-size:1.2rem;"></i>
                <input id="cmd-input" type="text" placeholder="Type a module (e.g. Kiosk, KDS, Tables, Customers, Tax)..." style="flex:1; background:transparent; border:none; outline:none; color:var(--text-main); font-size:0.95rem;">
                <kbd style="font-size:0.7rem; padding:0.15rem 0.45rem; border-radius:6px; border:1px solid var(--border-color); color:var(--text-muted);">ESC</kbd>
            </div>
            <div id="cmd-results" style="max-height:340px; overflow-y:auto; padding:0.5rem;"></div>
        </div>
    </div>

    <script>
        const cmdRoutes = [
            { label: 'Dashboard', hint: 'Executive KPIs & Analytics', url: '{{ route('admin.dashboard') }}', icon: 'ti-layout-dashboard' },
            { label: 'Table Floor Plan', hint: 'Dining tables & QR stands', url: '{{ route('admin.tables.index') }}', icon: 'ti-layout-grid' },
            { label: 'Kitchen Pass & Orders', hint: 'Active orders & slip reprints', url: '{{ route('admin.orders.index') }}', icon: 'ti-receipt' },
            { label: 'Self-Checkout Kiosk', hint: 'Takeaway pre-pay & Dine-In bill scan', url: '{{ route('kiosk.index') }}', icon: 'ti-device-tablet' },
            { label: 'Kitchen Display (KDS)', hint: 'Live station queue & bump ready', url: '{{ route('kds.index') }}', icon: 'ti-chef-hat' },
            { label: 'Cashier Register', hint: 'Shift drawer & cash settlement', url: '{{ route('cashier.dashboard') }}', icon: 'ti-cash-register' },
            { label: 'Waiter Floor POS', hint: 'Tableside ordering', url: '{{ route('staff.dashboard') }}', icon: 'ti-tools-kitchen' },
            { label: 'Customer CRM & Loyalty', hint: 'Members & points ledger', url: '{{ route('admin.customers.index') }}', icon: 'ti-users' },
            { label: 'Menu & Products', hint: 'Categories, pricing & KDS routing', url: '{{ route('admin.menu.index') }}', icon: 'ti-tools-kitchen-2' },
            { label: 'Inventory & Stock', hint: 'Stock levels & restock', url: '{{ route('admin.inventory.index') }}', icon: 'ti-box' },
            { label: 'Restaurant Settings', hint: 'Store profile & 80mm receipt', url: '{{ route('admin.settings.restaurant') }}', icon: 'ti-settings' },
            { label: 'Tax & Service Charge', hint: '5% tax, rounding & simulator', url: '{{ route('admin.settings.tax') }}', icon: 'ti-percentage' },
            { label: 'Account Security', hint: '2FA, Master PIN & backups', url: '{{ route('admin.account.security') }}', icon: 'ti-shield-lock' }
        ];
        const cmdPalette = document.getElementById('cmd-palette');
        const cmdInput = document.getElementById('cmd-input');
        const cmdResults = document.getElementById('cmd-results');

        function openCommandPalette() {
            cmdPalette.style.display = 'grid';
            cmdInput.value = '';
            renderCmdResults('');
            setTimeout(() => cmdInput.focus(), 20);
        }
        function closeCommandPalette() { cmdPalette.style.display = 'none'; }
        function renderCmdResults(q) {
            const term = q.trim().toLowerCase();
            const matches = cmdRoutes.filter(r => !term || r.label.toLowerCase().includes(term) || r.hint.toLowerCase().includes(term));
            cmdResults.innerHTML = matches.length ? matches.map(r => `
                <a href="${r.url}" style="display:flex; align-items:center; justify-content:space-between; padding:0.7rem 0.85rem; border-radius:10px; text-decoration:none; color:var(--text-main);" class="shortcut-item">
                    <span style="display:flex; align-items:center; gap:0.75rem;">
                        <i class="ti ${r.icon}" style="color:var(--primary); font-size:1.15rem;"></i>
                        <span><strong style="display:block; font-size:0.9rem;">${r.label}</strong><small style="color:var(--text-muted);">${r.hint}</small></span>
                    </span>
                    <i class="ti ti-arrow-right" style="color:var(--text-muted);"></i>
                </a>
            `).join('') : '<div style="padding:1.5rem; text-align:center; color:var(--text-muted);">No matching POS module found.</div>';
        }
        cmdInput?.addEventListener('input', (e) => renderCmdResults(e.target.value));
        cmdPalette?.addEventListener('click', (e) => { if (e.target === cmdPalette) closeCommandPalette(); });
        document.addEventListener('keydown', (e) => {
            if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); openCommandPalette(); }
            if (e.key === 'Escape' && cmdPalette.style.display === 'grid') closeCommandPalette();
        });

        // Persistent Floor Notifications (Mark Read / Remove)
        const NOTIF_STORAGE_KEY = 'pos_read_notifications_v1';
        function getReadNotifs() {
            try { return JSON.parse(localStorage.getItem(NOTIF_STORAGE_KEY) || '[]'); } catch { return []; }
        }
        function syncNotificationsUI() {
            const readIds = getReadNotifs();
            let remaining = 0;
            document.querySelectorAll('.notif-item').forEach(el => {
                const id = el.getAttribute('data-notif-id');
                if (readIds.includes(id)) {
                    el.remove();
                } else {
                    remaining++;
                }
            });
            const badge = document.getElementById('notif-count-badge');
            const dot = document.getElementById('notif-bell-dot');
            const empty = document.getElementById('notif-empty-state');
            const markAllBtn = document.getElementById('notif-mark-all');
            if (badge) badge.innerText = `${remaining} New`;
            if (dot) dot.style.display = remaining > 0 ? 'block' : 'none';
            if (empty) empty.style.display = remaining === 0 ? 'block' : 'none';
            if (markAllBtn) markAllBtn.style.display = remaining > 0 ? 'inline-block' : 'none';
        }
        function dismissNotification(id) {
            const readIds = getReadNotifs();
            if (!readIds.includes(id)) {
                readIds.push(id);
                localStorage.setItem(NOTIF_STORAGE_KEY, JSON.stringify(readIds));
            }
            syncNotificationsUI();
        }
        function markAllNotificationsRead() {
            const readIds = getReadNotifs();
            document.querySelectorAll('.notif-item').forEach(el => {
                const id = el.getAttribute('data-notif-id');
                if (id && !readIds.includes(id)) readIds.push(id);
            });
            localStorage.setItem(NOTIF_STORAGE_KEY, JSON.stringify(readIds));
            syncNotificationsUI();
        }
        syncNotificationsUI();
    </script>
    @stack('scripts')
</body>
</html>
