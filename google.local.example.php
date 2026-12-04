<?php
// Copier vers google.local.php, ignoré par Git. Ne jamais committer le secret.
// 'auto' : l'adresse de retour Google est calculée à partir de l'adresse du site
// (ex. http://localhost/Esprit-PW-2A6-2026-ETounsi/index.php?page=google-callback).
// Elle doit figurer dans la liste des URI autorisées du client OAuth (voir docs/cnam-google.md).
return [
    'client_id' => '',
    'client_secret' => '',
    'redirect_uri' => 'auto',
];
