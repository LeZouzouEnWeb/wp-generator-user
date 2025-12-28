<?php
/**
 * Plugin Name: WP Fake Users (Dev)
 * Description: Génère des utilisateurs fictifs pour les environnements de développement.
 * Version: 1.0.0
 * Author: Dev Tools
 */

defined('ABSPATH') || exit;

// Limiter éventuellement au seul environnement de développement
if (getenv('WP_ENV') !== 'development') {
	return;
}

add_action('admin_menu', 'wp_fake_users_dev_register_menu');

function wp_fake_users_dev_register_menu() {
    // Menu de premier niveau dans l'admin
    add_menu_page(
        'Fake Users (Dev)',
        'Fake Users (Dev)',
        'manage_options',
        'wp-fake-users-dev',
        'wp_fake_users_dev_page',
        'dashicons-admin-users',
        90
    );
}

function wp_fake_users_dev_page() {
    if (isset($_POST['generate_fake_users'])) {
        wp_fake_users_generate(intval($_POST['count'] ?? 5));
        echo '<div class="updated"><p>Utilisateurs fictifs créés.</p></div>';
    }
    ?>
<div class="wrap">
    <h1>Générateur d'utilisateurs fictifs (DEV)</h1>
    <form method="post">
        <label>Nombre d'utilisateurs :</label>
        <input type="number" name="count" value="5" min="1" max="100" />
        <p>
            <button class="button button-primary" name="generate_fake_users">
                Générer
            </button>
        </p>
    </form>
</div>
<?php
}

function wp_fake_users_get_name_pools(): array {
    static $pools = null;

    if ($pools !== null) {
        return $pools;
    }

    $defaultFirst = [
        'Alice', 'Lucas', 'Emma', 'Louis', 'Chloé', 'Hugo', 'Léa', 'Gabriel', 'Manon', 'Arthur',
        'Camille', 'Nathan', 'Sarah', 'Jules', 'Inès', 'Thomas', 'Zoé', 'Maxime', 'Lola',
    ];
    $defaultLast  = [
        'Martin', 'Bernard', 'Dubois', 'Thomas', 'Robert',
        'Durand', 'Leroy', 'Moreau', 'Fournier', 'Girard',
    ];

    $file = plugin_dir_path(__FILE__) . 'fake-user-names.json';
    if (!file_exists($file)) {
        $pools = [
            'firstNames' => $defaultFirst,
            'lastNames'  => $defaultLast,
        ];
        return $pools;
    }

    $contents = file_get_contents($file);
    $data     = json_decode($contents, true);

    if (!is_array($data) || empty($data['firstNames']) || empty($data['lastNames'])) {
        $pools = [
            'firstNames' => $defaultFirst,
            'lastNames'  => $defaultLast,
        ];
        return $pools;
    }

    $pools = [
        'firstNames' => array_values($data['firstNames']),
        'lastNames'  => array_values($data['lastNames']),
    ];

    return $pools;
}

function wp_fake_users_generate(int $count = 5) {
    for ($i = 0; $i < $count; $i++) {
        $pools     = wp_fake_users_get_name_pools();
        $firstName = $pools['firstNames'][array_rand($pools['firstNames'])];
        $lastName  = $pools['lastNames'][array_rand($pools['lastNames'])];

        $baseLogin = strtolower(sanitize_user($firstName . '.' . $lastName, true));
        // Suffixe numérique aléatoire à 5 chiffres (peut commencer par 0)
        $suffix    = sprintf('%05d', random_int(0, 99999));
        $username  = $baseLogin . '_' . $suffix;

        if (username_exists($username)) {
            continue;
        }

        $email = $baseLogin . '+' . $suffix . '@example.test';

        wp_insert_user([
            'user_login'   => $username,
            'user_pass'    => 'password',
            'user_email'   => $email,
            'role'         => 'subscriber',
            'first_name'   => $firstName,
            'last_name'    => $lastName,
            'display_name' => $firstName . ' ' . $lastName,
        ]);
    }
}