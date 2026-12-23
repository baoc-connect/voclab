<?php

/**
 * Authenticated user profile.
 *
 * Users can update their own name, email, interface language and password.
 * Account identifiers and roles are never accepted from the submitted form.
 */

require_once __DIR__ . '/app/layout.php';
require_once __DIR__ . '/app/users.php';

if (admin_password_is_pending()) {
    redirect('setup_admin.php');
}

require_login();

header('Cache-Control: no-store');

$user = current_user();
$user_id = (int) $user['id'];
$profile = get_user_by_id($user_id);

if ($profile === null) {
    logout_user();
    redirect(authentication_url('login'));
}

$languages = get_available_interface_languages();
$errors = [];

$form = [
    'full_name' => $profile['full_name'],
    'email' => $profile['email'],
    'preferred_language' => $profile['preferred_language']
];

// Read scalar form values without accepting arrays.
$read_value = static function (string $key): string {
    $value = $_POST[$key] ?? '';

    return is_string($value) ? $value : '';
};

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf_token();

    $form['full_name'] = trim($read_value('full_name'));
    $form['email'] = trim($read_value('email'));
    $form['preferred_language'] = $read_value('preferred_language');

    $current_password = $read_value('current_password');
    $password = $read_value('password');
    $password_confirm = $read_value('password_confirm');

    $change_password = $password !== '' || $password_confirm !== '';

    if ($form['full_name'] === '') {
        $errors[] = t('full_name_required');
    }

    if ($form['email'] === '') {
        $errors[] = t('email_required');
    } elseif (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = t('email_invalid');
    } elseif (email_exists($form['email'], $user_id)) {
        $errors[] = t('email_exists');
    }

    if (!in_array($form['preferred_language'], $languages, true)) {
        $errors[] = t('profile_language_invalid');
    }

    if ($change_password) {
        if ($password === '' || $password_confirm === '') {
            $errors[] = t('new_password_required');
        } elseif ($password !== $password_confirm) {
            $errors[] = t('passwords_do_not_match');
        } elseif (strlen($password) < 8) {
            $errors[] = t('password_min_length');
        } elseif (
            strlen($password) > 72
            || str_contains($password, "\0")
        ) {
            $errors[] = t('profile_password_invalid');
        }
    }

    if ($errors === []) {
        $pdo = get_pdo();

        try {
            $pdo->beginTransaction();

            // Lock the account and verify that this session is still valid.
            $stmt = $pdo->prepare("
                SELECT
                    username,
                    role,
                    email,
                    password_hash,
                    session_version
                FROM voclab_users
                WHERE id = ?
                FOR UPDATE
            ");
            $stmt->execute([$user_id]);
            $account = $stmt->fetch();

            if (
                !$account
                || (int) $account['session_version']
                    !== (int) ($_SESSION['session_version'] ?? -1)
            ) {
                $pdo->rollBack();
                logout_user();
                redirect(authentication_url('login'));
            }

            $change_email = $form['email'] !== $account['email'];
            $sensitive_change = $change_password || $change_email;

            if (
                $sensitive_change
                && !password_verify(
                    $current_password,
                    $account['password_hash']
                )
            ) {
                $errors[] = t('profile_current_password_invalid');
                $pdo->rollBack();
            } else {
                // Update only fields that users are allowed to edit.
                $stmt = $pdo->prepare("
                    UPDATE voclab_users
                    SET
                        full_name = ?,
                        email = ?,
                        preferred_language = ?
                    WHERE id = ?
                ");
                $stmt->execute([
                    $form['full_name'],
                    $form['email'],
                    $form['preferred_language'],
                    $user_id
                ]);

                if ($change_password) {
                    $stmt = $pdo->prepare("
                        UPDATE voclab_users
                        SET password_hash = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([
                        password_hash($password, PASSWORD_DEFAULT),
                        $user_id
                    ]);
                }

                $session_version = (int) $account['session_version'];

                if ($sensitive_change) {
                    // Invalidate other sessions and outstanding recovery links.
                    $stmt = $pdo->prepare("
                        UPDATE voclab_users
                        SET session_version = session_version + 1
                        WHERE id = ?
                    ");
                    $stmt->execute([$user_id]);

                    $session_version++;

                    $stmt = $pdo->prepare("
                        DELETE FROM voclab_password_resets
                        WHERE user_id = ?
                    ");
                    $stmt->execute([$user_id]);
                }

                $pdo->commit();

                // Refresh this session without changing account permissions.
                if ($sensitive_change) {
                    session_regenerate_id(true);
                }

                $_SESSION['username'] = $account['username'];
                $_SESSION['role'] = $account['role'];
                $_SESSION['full_name'] = $form['full_name'];
                $_SESSION['preferred_language'] = $form['preferred_language'];
                $_SESSION['session_version'] = $session_version;

                set_interface_language($form['preferred_language']);

                $_SESSION['profile_saved'] = true;

                // Redirect so translations reload in the selected language.
                redirect(app_url('account/profile'));
            }
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = t('profile_save_error');
        }
    }

    // Passwords are never rendered back into the form.
    unset($current_password, $password, $password_confirm);
}

$saved = !empty($_SESSION['profile_saved']);
unset($_SESSION['profile_saved']);

?>
<!doctype html>
<html lang="<?= htmlspecialchars(current_interface_language(), ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= e('my_profile') ?> - <?= e('app_name') ?></title>

    <?php render_vendor_styles(false); ?>
</head>

<body>
    <div class="container-fluid py-3">

        <header class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3 mb-4">
            <div>
                <?php render_app_logo(); ?>
            </div>

            <?php render_header_user_area(); ?>
        </header>

        <nav class="d-flex flex-wrap gap-2 mb-4">
            <a
                href="<?= vocabulary_management_url_html('dashboard') ?>"
                class="btn btn-primary"
            >
                <?= e('back_to_dashboard') ?>
            </a>
        </nav>

        <div class="row">
            <div class="col-12">

                <div class="card shadow-sm">
                    <div class="card-header">
                        <h2 class="h4 mb-0"><?= e('my_profile') ?></h2>
                    </div>

                    <div class="card-body">

                        <?php if ($saved): ?>
                            <div class="alert alert-success" role="status">
                                <?= e('profile_saved') ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($errors !== []): ?>
                            <div class="alert alert-danger" role="alert">
                                <ul class="mb-0">
                                    <?php foreach ($errors as $error): ?>
                                        <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <form
                            method="post"
                            action="<?= app_url_html('account/profile') ?>"
                        >
                            <?= csrf_field() ?>

                            <div class="mb-3">
                                <label for="full_name" class="form-label">
                                    <?= e('full_name') ?>
                                </label>
                                <input
                                    type="text"
                                    id="full_name"
                                    name="full_name"
                                    class="form-control"
                                    autocomplete="name"
                                    value="<?= htmlspecialchars($form['full_name'], ENT_QUOTES, 'UTF-8') ?>"
                                    required
                                >
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label">
                                    <?= e('email') ?>
                                </label>
                                <input
                                    type="email"
                                    id="email"
                                    name="email"
                                    class="form-control"
                                    autocomplete="email"
                                    value="<?= htmlspecialchars($form['email'], ENT_QUOTES, 'UTF-8') ?>"
                                    required
                                >
                            </div>

                            <div class="mb-4">
                                <label for="preferred_language" class="form-label">
                                    <?= e('preferred_language') ?>
                                </label>
                                <select
                                    id="preferred_language"
                                    name="preferred_language"
                                    class="form-select"
                                    required
                                >
                                    <?php foreach ($languages as $language): ?>
                                        <option
                                            value="<?= htmlspecialchars($language, ENT_QUOTES, 'UTF-8') ?>"
                                            <?= $form['preferred_language'] === $language ? 'selected' : '' ?>
                                        >
                                            <?= htmlspecialchars(get_interface_language_label($language), ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-4">
                                <label for="current_password" class="form-label">
                                    <?= e('profile_current_password') ?>
                                </label>
                                <input
                                    type="password"
                                    id="current_password"
                                    name="current_password"
                                    class="form-control"
                                    autocomplete="current-password"
                                    aria-describedby="current_password_help"
                                >
                                <div id="current_password_help" class="form-text">
                                    <?= e('profile_current_password_help') ?>
                                </div>
                            </div>

                            <fieldset class="border rounded p-3 mb-4">
                                <legend class="float-none w-auto px-2 fs-5">
                                    <?= e('change_password') ?>
                                </legend>

                                <p class="text-muted">
                                    <?= e('leave_password_empty') ?>
                                </p>

                                <?php foreach ([
                                    'password' => 'new_password',
                                    'password_confirm' => 'confirm_new_password'
                                ] as $field => $label): ?>
                                    <div class="mb-3">
                                        <label for="<?= $field ?>" class="form-label">
                                            <?= e($label) ?>
                                        </label>

                                        <div class="input-group">
                                            <input
                                                type="password"
                                                id="<?= $field ?>"
                                                name="<?= $field ?>"
                                                class="form-control password-toggle-input"
                                                autocomplete="new-password"
                                            >
                                            <button
                                                type="button"
                                                class="btn btn-light border password-toggle-button"
                                                aria-label="<?= e('show_password') ?>"
                                                data-show-label="<?= e('show_password') ?>"
                                                data-hide-label="<?= e('hide_password') ?>"
                                            >
                                                <i class="bi bi-eye" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </fieldset>

                            <div class="d-flex flex-wrap gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <?= e('save_changes') ?>
                                </button>

                                <a
                                    href="<?= vocabulary_management_url_html('dashboard') ?>"
                                    class="btn btn-outline-secondary"
                                >
                                    <?= e('cancel') ?>
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php render_vendor_scripts(false, false); ?>
    <script src="<?= app_url_html('assets/js/password_toggle.js') ?>"></script>
</body>
</html>