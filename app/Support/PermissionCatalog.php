<?php

namespace App\Support;

/**
 * Fonte única de permissões e perfis padrão.
 * Para adicionar um módulo: inclua as chaves em PERMISSIONS, atribua aos perfis em ROLES
 * e rode `php artisan db:seed --class=RolesAndPermissionsSeeder` (idempotente).
 */
final class PermissionCatalog
{
    /** chave => [módulo, descrição] */
    public const PERMISSIONS = [
        'orders.view' => ['Pedidos', 'Visualizar pedidos da loja'],
        'orders.create' => ['Pedidos', 'Registrar pedidos manualmente'],
        'orders.update' => ['Pedidos', 'Atualizar status operacionais'],
        'orders.cancel' => ['Pedidos', 'Cancelar pedidos'],
        'orders.manage' => ['Pedidos', 'Gerenciar pedidos e pagamentos'],
        'orders.refund' => ['Pedidos', 'Registrar reembolsos'],
        'kitchen.view' => ['Cozinha', 'Visualizar a fila de produção'],
        'kitchen.update' => ['Cozinha', 'Atualizar status de preparo'],
        'products.view' => ['Produtos', 'Visualizar produtos e categorias'],
        'products.create' => ['Produtos', 'Criar produtos e categorias'],
        'products.update' => ['Produtos', 'Editar produtos, preços e estoque'],
        'products.delete' => ['Produtos', 'Excluir produtos e categorias'],
        'products.manage' => ['Produtos', 'Gerenciar catálogo completo'],
        'users.view' => ['Usuários', 'Visualizar usuários'],
        'users.create' => ['Usuários', 'Criar usuários da equipe'],
        'users.update' => ['Usuários', 'Editar usuários e vínculos'],
        'users.suspend' => ['Usuários', 'Suspender, bloquear e reativar contas'],
        'users.delete' => ['Usuários', 'Desativar contas'],
        'users.manage' => ['Usuários', 'Gerenciar permissões individuais'],
        'customers.view' => ['Usuários', 'Consultar clientes para atendimento'],
        'roles.view' => ['Funções', 'Visualizar funções e permissões'],
        'roles.manage' => ['Funções', 'Criar e editar funções'],
        'stores.view' => ['Lojas', 'Visualizar lojas'],
        'stores.manage' => ['Lojas', 'Criar e gerenciar lojas'],
        'finance.view' => ['Financeiro', 'Visualizar faturamento'],
        'finance.manage' => ['Financeiro', 'Registrar pagamentos'],
        'finance.refund' => ['Financeiro', 'Estornar pagamentos'],
        'finance.export' => ['Financeiro', 'Exportar dados financeiros'],
        'finance.bank_data.view' => ['Financeiro', 'Visualizar dados bancários'],
        'reports.view' => ['Relatórios', 'Visualizar relatórios operacionais'],
        'reports.export' => ['Relatórios', 'Exportar relatórios'],
        'reports.financial.view' => ['Relatórios', 'Visualizar relatórios financeiros'],
        'deliveries.view' => ['Entregas', 'Visualizar entregas'],
        'deliveries.assign' => ['Entregas', 'Atribuir entregadores'],
        'deliveries.update' => ['Entregas', 'Atualizar status de entrega'],
        'deliveries.manage' => ['Entregas', 'Gerenciar todas as entregas e regiões'],
        'coupons.view' => ['Cupons', 'Visualizar cupons'],
        'coupons.create' => ['Cupons', 'Criar cupons'],
        'coupons.update' => ['Cupons', 'Editar cupons'],
        'coupons.delete' => ['Cupons', 'Excluir cupons'],
        'coupons.manage' => ['Cupons', 'Gerenciar cupons'],
        'audit.view' => ['Auditoria', 'Consultar auditoria'],
        'audit.export' => ['Auditoria', 'Exportar auditoria'],
        'audit.manage' => ['Auditoria', 'Verificar integridade da auditoria'],
        'settings.view' => ['Configurações', 'Visualizar configurações da loja'],
        'settings.update' => ['Configurações', 'Editar configurações da loja e do site'],
        'settings.manage' => ['Configurações', 'Gerenciar configurações globais'],
        'messages.view' => ['Contato', 'Ler mensagens do formulário'],
        'messages.manage' => ['Contato', 'Gerenciar e excluir mensagens'],
        'catalog.view' => ['Cliente', 'Acessar o catálogo privado'],
        'shop.purchase' => ['Cliente', 'Comprar e acompanhar os próprios pedidos'],
    ];

    /** slug => [nome, nível, escopo de loja?, permissões ('*' = todas)] */
    public const ROLES = [
        'super_admin' => ['Super Administrador', 100, false, ['*']],
        'owner' => ['Proprietário', 80, true, [
            'orders.*', 'kitchen.*', 'products.*', 'users.view', 'users.create', 'users.update', 'users.suspend',
            'users.delete', 'users.manage', 'customers.view', 'roles.view', 'stores.view', 'finance.view', 'finance.manage',
            'finance.refund', 'finance.export', 'finance.bank_data.view', 'reports.*', 'deliveries.*', 'coupons.*',
            'audit.view', 'audit.export', 'settings.view', 'settings.update', 'messages.*',
        ]],
        'manager' => ['Gerente', 60, true, [
            'orders.view', 'orders.create', 'orders.update', 'orders.cancel', 'orders.manage', 'kitchen.*',
            'products.view', 'products.create', 'products.update', 'users.view', 'users.create', 'users.update',
            'users.suspend', 'customers.view', 'deliveries.*', 'reports.view', 'coupons.view', 'settings.view',
            'messages.view', 'messages.manage',
        ]],
        'attendant' => ['Atendente', 40, true, [
            'orders.view', 'orders.create', 'orders.update', 'products.view', 'deliveries.view', 'customers.view', 'messages.view',
        ]],
        'kitchen' => ['Cozinha', 30, true, ['kitchen.view', 'kitchen.update']],
        'courier' => ['Entregador', 20, true, ['deliveries.view', 'deliveries.update']],
        'customer' => ['Cliente', 10, false, ['catalog.view', 'shop.purchase']],
    ];

    /** @return list<string> */
    public static function expand(array $patterns): array
    {
        $all = array_keys(self::PERMISSIONS);
        if ($patterns === ['*']) {
            return $all;
        }
        $keys = [];
        foreach ($patterns as $p) {
            $keys = [...$keys, ...(str_ends_with($p, '.*')
                ? array_values(array_filter($all, fn ($k) => str_starts_with($k, substr($p, 0, -1))))
                : [$p])];
        }

        return array_values(array_unique($keys));
    }
}
