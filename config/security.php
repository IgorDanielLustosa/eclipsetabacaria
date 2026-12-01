<?php

return [
    /*
    | Exige verificação em duas etapas (2FA/TOTP) para o Super Administrador.
    | Desativado somente durante a fase de testes; reative em produção com
    | SECURITY_REQUIRE_ADMIN_MFA=true e depois `php artisan config:cache`.
    | Usuários que ativarem o 2FA por conta própria continuam tendo o código exigido.
    */
    'require_admin_mfa' => (bool) env('SECURITY_REQUIRE_ADMIN_MFA', true),
];
