<?php
/**
 * Dashboard Footer Partial
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
            </div>
        </main>
    </div>

    <script>
        // Global Dashboard JS
        window.ES_DASHBOARD = {
            ajax_url: '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>',
            nonce: '<?php echo esc_attr( wp_create_nonce( 'es_dashboard_nonce' ) ); ?>'
        };

        // Mobile Sidebar Toggle (inline for reliability)
        document.addEventListener('DOMContentLoaded', function() {
            var toggle = document.getElementById('es-mobile-toggle');
            var sidebar = document.getElementById('es-sidebar');
            var overlay = document.getElementById('es-sidebar-overlay');

            if (toggle && sidebar) {
                toggle.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    sidebar.classList.toggle('open');
                    if (overlay) overlay.classList.toggle('active');
                    console.log('Toggle clicked, sidebar open:', sidebar.classList.contains('open'));
                });
            }

            if (overlay) {
                overlay.addEventListener('click', function() {
                    sidebar.classList.remove('open');
                    overlay.classList.remove('active');
                });
            }
        });
    </script>
    <script src="<?php echo esc_url( ES_PLUGIN_URL . 'dashboard/js/dashboard.js' ); ?>?v=<?php echo esc_attr( ES_VERSION ); ?>"></script>
</body>
</html>
