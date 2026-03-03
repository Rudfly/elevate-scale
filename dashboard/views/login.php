<?php
/**
 * Client Login Page
 *
 * @var string $error
 * @var string $success
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$logged_out = isset( $_GET['logged_out'] );
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Elevate Scale</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-container {
            width: 100%;
            max-width: 420px;
        }

        .login-logo {
            text-align: center;
            margin-bottom: 30px;
        }

        .login-logo h1 {
            color: white;
            font-size: 2rem;
            font-weight: 700;
        }

        .login-logo p {
            color: rgba(255,255,255,0.8);
            margin-top: 5px;
        }

        .login-card {
            background: white;
            border-radius: 16px;
            padding: 40px;
            box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25);
        }

        .login-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 8px;
        }

        .login-subtitle {
            color: #64748b;
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            font-weight: 500;
            color: #374151;
            margin-bottom: 8px;
        }

        .form-input {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 1rem;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .form-input:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .form-checkbox {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-checkbox input {
            width: 18px;
            height: 18px;
            accent-color: #3b82f6;
        }

        .form-checkbox label {
            color: #4b5563;
            font-size: 0.875rem;
        }

        .btn-login {
            width: 100%;
            padding: 14px;
            background: #3b82f6;
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s, transform 0.2s;
            margin-top: 10px;
        }

        .btn-login:hover {
            background: #2563eb;
            transform: translateY(-1px);
        }

        .btn-login:active {
            transform: translateY(0);
        }

        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 0.875rem;
        }

        .alert-error {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }

        .alert-success {
            background: #f0fdf4;
            color: #16a34a;
            border: 1px solid #bbf7d0;
        }

        .login-footer {
            text-align: center;
            margin-top: 30px;
            color: rgba(255,255,255,0.7);
            font-size: 0.875rem;
        }

        .login-footer a {
            color: white;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-logo">
            <h1>Elevate Scale</h1>
            <p>Recruiting Funnel System</p>
        </div>

        <div class="login-card">
            <h2 class="login-title">Willkommen zurück</h2>
            <p class="login-subtitle">Melden Sie sich in Ihrem Dashboard an</p>

            <?php if ( $error ) : ?>
                <div class="alert alert-error"><?php echo esc_html( $error ); ?></div>
            <?php endif; ?>

            <?php if ( $logged_out ) : ?>
                <div class="alert alert-success">Sie wurden erfolgreich abgemeldet.</div>
            <?php endif; ?>

            <form method="post">
                <?php wp_nonce_field( 'es_login', 'es_login_nonce' ); ?>

                <div class="form-group">
                    <label class="form-label" for="email">E-Mail</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="form-input"
                        placeholder="ihre@email.de"
                        required
                        autofocus
                    >
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Passwort</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-input"
                        placeholder="••••••••"
                        required
                    >
                </div>

                <div class="form-group form-checkbox">
                    <input type="checkbox" id="remember" name="remember">
                    <label for="remember">Angemeldet bleiben</label>
                </div>

                <button type="submit" class="btn-login">Anmelden</button>
            </form>
        </div>

        <div class="login-footer">
            <p>&copy; <?php echo gmdate( 'Y' ); ?> Elevate Scale. Alle Rechte vorbehalten.</p>
        </div>
    </div>
</body>
</html>
