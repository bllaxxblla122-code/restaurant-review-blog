<?php
require __DIR__ . '/includes/app.php';

// Dalja bëhet vetëm me POST dhe token CSRF, që një lidhje e huaj të mos e nxjerrë përdoruesin.
if (!is_post()) {
    redirect('index.php');
}
verify_csrf();

log_out();
start_app_session();
flash('Dole nga llogaria.');
redirect('index.php');
