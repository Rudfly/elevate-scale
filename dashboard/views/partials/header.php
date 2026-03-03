<?php
/**
 * Dashboard Header Partial
 *
 * @var object $client
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$current_page = get_query_var( 'es_route' );
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Elevate Scale</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo esc_url( ES_PLUGIN_URL . 'dashboard/css/dashboard.css' ); ?>?v=<?php echo esc_attr( ES_VERSION ); ?>">
</head>
<body>
    <!-- Mobile Menu Toggle -->
    <button class="es-mobile-toggle" id="es-mobile-toggle" aria-label="Menü öffnen" onclick="toggleMobileMenu()">
        <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2">
            <line x1="3" y1="6" x2="21" y2="6"></line>
            <line x1="3" y1="12" x2="21" y2="12"></line>
            <line x1="3" y1="18" x2="21" y2="18"></line>
        </svg>
    </button>

    <!-- Sidebar Overlay -->
    <div class="es-sidebar-overlay" id="es-sidebar-overlay" onclick="closeMobileMenu()"></div>

    <script>
    function toggleMobileMenu() {
        var sidebar = document.getElementById('es-sidebar');
        var overlay = document.getElementById('es-sidebar-overlay');
        if (sidebar) {
            sidebar.classList.toggle('open');
        }
        if (overlay) {
            overlay.classList.toggle('active');
        }
    }
    function closeMobileMenu() {
        var sidebar = document.getElementById('es-sidebar');
        var overlay = document.getElementById('es-sidebar-overlay');
        if (sidebar) {
            sidebar.classList.remove('open');
        }
        if (overlay) {
            overlay.classList.remove('active');
        }
    }
    </script>

    <div class="es-layout">
        <!-- Sidebar -->
        <aside class="es-sidebar" id="es-sidebar">
            <div class="es-sidebar-header">
                <h1 class="es-sidebar-logo">Elevate Scale</h1>
            </div>

            <nav class="es-sidebar-nav">
                <a href="<?php echo esc_url( home_url( '/elevate/dashboard' ) ); ?>"
                   class="es-nav-item <?php echo $current_page === 'dashboard' ? 'active' : ''; ?>">
                    <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="3" width="7" height="9"></rect>
                        <rect x="14" y="3" width="7" height="5"></rect>
                        <rect x="14" y="12" width="7" height="9"></rect>
                        <rect x="3" y="16" width="7" height="5"></rect>
                    </svg>
                    Dashboard
                </a>

                <a href="<?php echo esc_url( home_url( '/elevate/leads' ) ); ?>"
                   class="es-nav-item <?php echo in_array( $current_page, array( 'dashboard_leads', 'dashboard_lead_detail' ), true ) ? 'active' : ''; ?>">
                    <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                        <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                    </svg>
                    Leads
                </a>

                <a href="<?php echo esc_url( home_url( '/elevate/funnels' ) ); ?>"
                   class="es-nav-item <?php echo in_array( $current_page, array( 'dashboard_funnels', 'dashboard_funnel_new', 'dashboard_funnel_edit' ), true ) ? 'active' : ''; ?>">
                    <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2">
                        <polygon points="12 2 2 7 12 12 22 7 12 2"></polygon>
                        <polyline points="2 17 12 22 22 17"></polyline>
                        <polyline points="2 12 12 17 22 12"></polyline>
                    </svg>
                    Funnels
                </a>

                <a href="<?php echo esc_url( home_url( '/elevate/analytics' ) ); ?>"
                   class="es-nav-item <?php echo $current_page === 'dashboard_analytics' ? 'active' : ''; ?>">
                    <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="18" y1="20" x2="18" y2="10"></line>
                        <line x1="12" y1="20" x2="12" y2="4"></line>
                        <line x1="6" y1="20" x2="6" y2="14"></line>
                    </svg>
                    Analytics
                </a>

                <a href="<?php echo esc_url( home_url( '/elevate/settings' ) ); ?>"
                   class="es-nav-item <?php echo $current_page === 'dashboard_settings' ? 'active' : ''; ?>">
                    <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="3"></circle>
                        <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                    </svg>
                    Einstellungen
                </a>
            </nav>

            <div class="es-sidebar-footer">
                <div class="es-user-info">
                    <div class="es-user-avatar">
                        <?php echo esc_html( strtoupper( substr( $client->contact_name, 0, 1 ) ) ); ?>
                    </div>
                    <div class="es-user-details">
                        <div class="es-user-name"><?php echo esc_html( $client->contact_name ); ?></div>
                        <div class="es-user-company"><?php echo esc_html( $client->company_name ); ?></div>
                    </div>
                </div>
                <a href="<?php echo esc_url( home_url( '/elevate/logout' ) ); ?>" class="es-logout-btn" title="Abmelden">
                    <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                        <polyline points="16 17 21 12 16 7"></polyline>
                        <line x1="21" y1="12" x2="9" y2="12"></line>
                    </svg>
                </a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="es-main">
            <div class="es-content">
