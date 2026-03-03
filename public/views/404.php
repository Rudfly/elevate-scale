<?php
/**
 * 404 Not Found Page
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seite nicht gefunden</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f8fafc;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .error-page {
            text-align: center;
            max-width: 400px;
        }
        .error-code {
            font-size: 6rem;
            font-weight: 700;
            color: #e2e8f0;
            line-height: 1;
        }
        .error-title {
            font-size: 1.5rem;
            color: #1e293b;
            margin: 20px 0 10px;
        }
        .error-message {
            color: #64748b;
            margin-bottom: 30px;
        }
        .error-link {
            display: inline-block;
            background: #3b82f6;
            color: white;
            padding: 12px 24px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            transition: background 0.2s;
        }
        .error-link:hover {
            background: #2563eb;
        }
    </style>
</head>
<body>
    <div class="error-page">
        <div class="error-code">404</div>
        <h1 class="error-title">Seite nicht gefunden</h1>
        <p class="error-message">
            Die angeforderte Seite existiert nicht oder wurde verschoben.
        </p>
        <a href="<?php echo esc_url( home_url() ); ?>" class="error-link">
            Zur Startseite
        </a>
    </div>
</body>
</html>
