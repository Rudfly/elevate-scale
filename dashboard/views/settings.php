<?php
/**
 * Settings View
 *
 * @var object $client
 * @var string $success
 * @var string $error
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

include ES_PLUGIN_DIR . 'dashboard/views/partials/header.php';
?>

<div class="es-settings">
    <div class="es-page-header">
        <h1>Einstellungen</h1>
    </div>

    <?php if ( $success ) : ?>
        <div class="es-alert es-alert-success"><?php echo esc_html( $success ); ?></div>
    <?php endif; ?>

    <?php if ( $error ) : ?>
        <div class="es-alert es-alert-error"><?php echo esc_html( $error ); ?></div>
    <?php endif; ?>

    <div class="es-settings-grid">
        <!-- Profile -->
        <div class="es-card">
            <div class="es-card-header">
                <h2>Profil</h2>
            </div>
            <div class="es-card-body">
                <form method="post">
                    <?php wp_nonce_field( 'es_settings', 'es_settings_nonce' ); ?>
                    <input type="hidden" name="action_type" value="update_profile">

                    <div class="es-form-group">
                        <label class="es-form-label">Ansprechpartner</label>
                        <input type="text" name="contact_name" class="es-form-input"
                               value="<?php echo esc_attr( $client->contact_name ); ?>" required>
                    </div>

                    <div class="es-form-group">
                        <label class="es-form-label">Firmenname</label>
                        <input type="text" name="company_name" class="es-form-input"
                               value="<?php echo esc_attr( $client->company_name ); ?>" required>
                    </div>

                    <div class="es-form-group">
                        <label class="es-form-label">E-Mail</label>
                        <input type="email" class="es-form-input" value="<?php echo esc_attr( $client->email ); ?>" disabled>
                        <p class="es-form-hint">E-Mail kann nicht geändert werden. Kontaktieren Sie den Support.</p>
                    </div>

                    <div class="es-form-group">
                        <label class="es-form-label">Telefon</label>
                        <input type="tel" name="phone" class="es-form-input"
                               value="<?php echo esc_attr( $client->phone ); ?>">
                    </div>

                    <button type="submit" class="es-btn es-btn-primary">Profil speichern</button>
                </form>
            </div>
        </div>

        <!-- Password -->
        <div class="es-card">
            <div class="es-card-header">
                <h2>Passwort ändern</h2>
            </div>
            <div class="es-card-body">
                <form method="post">
                    <?php wp_nonce_field( 'es_settings', 'es_settings_nonce' ); ?>
                    <input type="hidden" name="action_type" value="change_password">

                    <div class="es-form-group">
                        <label class="es-form-label">Aktuelles Passwort</label>
                        <input type="password" name="current_password" class="es-form-input" required>
                    </div>

                    <div class="es-form-group">
                        <label class="es-form-label">Neues Passwort</label>
                        <input type="password" name="new_password" class="es-form-input" required minlength="8">
                        <p class="es-form-hint">Mindestens 8 Zeichen</p>
                    </div>

                    <div class="es-form-group">
                        <label class="es-form-label">Neues Passwort bestätigen</label>
                        <input type="password" name="confirm_password" class="es-form-input" required>
                    </div>

                    <button type="submit" class="es-btn es-btn-primary">Passwort ändern</button>
                </form>
            </div>
        </div>

        <!-- Account Info -->
        <div class="es-card">
            <div class="es-card-header">
                <h2>Konto-Informationen</h2>
            </div>
            <div class="es-card-body">
                <div class="es-info-item">
                    <div class="es-info-label">Konto-Status</div>
                    <div class="es-info-value">
                        <span class="es-status-badge es-status-<?php echo esc_attr( $client->status ); ?>">
                            <?php
                            $statuses = array( 'active' => 'Aktiv', 'inactive' => 'Inaktiv', 'suspended' => 'Gesperrt' );
                            echo esc_html( $statuses[ $client->status ] ?? $client->status );
                            ?>
                        </span>
                    </div>
                </div>

                <div class="es-info-item">
                    <div class="es-info-label">Registriert seit</div>
                    <div class="es-info-value"><?php echo esc_html( gmdate( 'd.m.Y', strtotime( $client->created_at ) ) ); ?></div>
                </div>

                <div class="es-info-item">
                    <div class="es-info-label">Letzte Aktualisierung</div>
                    <div class="es-info-value"><?php echo esc_html( gmdate( 'd.m.Y H:i', strtotime( $client->updated_at ) ) ); ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .es-settings-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
        gap: 20px;
    }

    .es-form-hint {
        font-size: 0.75rem;
        color: var(--es-text-muted);
        margin-top: 5px;
    }

    .es-info-item {
        padding: 12px 0;
        border-bottom: 1px solid var(--es-border);
    }

    .es-info-item:last-child {
        border-bottom: none;
    }

    .es-info-label {
        font-size: 0.75rem;
        color: var(--es-text-muted);
        margin-bottom: 2px;
    }

    .es-info-value {
        font-weight: 500;
    }

    .es-status-badge {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 500;
    }

    .es-status-active { background: #dcfce7; color: #16a34a; }
    .es-status-inactive { background: #fefce8; color: #ca8a04; }
    .es-status-suspended { background: #fef2f2; color: #dc2626; }
</style>

<?php include ES_PLUGIN_DIR . 'dashboard/views/partials/footer.php'; ?>
