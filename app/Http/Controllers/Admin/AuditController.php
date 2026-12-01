<?php

namespace App\Http\Controllers\Admin;

use App\Models\AuditLog;
use App\Models\Store;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Auditoria somente leitura: não existem rotas de edição ou exclusão.
 * Consultas filtradas, detalhes e exportações também são auditados.
 */
class AuditController extends AdminController
{
    private const EXPORT_LIMIT = 10000;

    public function __construct(private AuditLogger $audit) {}

    public function index(Request $request): Response
    {
        $this->requirePermission('audit.view');
        $filters = $this->filters($request);
        $base = AuditLog::query()->visibleTo($this->user());
        $query = $this->apply(clone $base, $filters);

        if (array_filter($filters, fn ($v) => $v !== null && $v !== '' && $v !== false)) {
            $this->audit->log('audit.searched', 'audit', ['metadata' => ['filters' => $filters]]);
        }

        $since = now()->subDay();
        $stats = [
            'total' => (clone $base)->count(),
            'last_24h' => (clone $base)->where('created_at', '>=', $since)->count(),
            'failed_logins_24h' => (clone $base)->where('action', 'auth.login_failed')->where('created_at', '>=', $since)->count(),
            'denied_24h' => (clone $base)->where('result', 'denied')->where('created_at', '>=', $since)->count(),
            'critical_24h' => (clone $base)->where('critical', true)->where('created_at', '>=', $since)->count(),
            'permission_changes' => (clone $base)->whereIn('action', ['users.roles_changed', 'users.permissions_changed', 'roles.permissions_changed', 'roles.created'])->count(),
            'finance_changes' => (clone $base)->where('module', 'finance')->count(),
            'active_users_24h' => (clone $base)->where('created_at', '>=', $since)->whereNotNull('user_id')->distinct()->count('user_id'),
            'suspicious' => (clone $base)->where('action', 'security.suspicious_activity')->latest('id')->limit(5)->get(['id', 'ip', 'created_at', 'description']),
        ];

        $logs = $query->with('store:id,name')->latest('id')->paginate(50)->withQueryString()->through(fn (AuditLog $l) => [
            'id' => $l->id, 'created_at' => $l->created_at->toIso8601String(), 'user' => $l->user_name ?? 'Sistema / visitante',
            'role' => $l->user_role, 'store' => $l->store?->name, 'action' => $l->action, 'module' => $l->module,
            'entity' => trim(($l->entity_type ?? '').' '.($l->entity_id ?? '')), 'result' => $l->result, 'critical' => $l->critical, 'ip' => $l->ip,
        ]);

        return $this->page('Admin/Audit/Index', [
            'logs' => $logs, 'stats' => $stats, 'filters' => $filters,
            'modules' => (clone $base)->distinct()->orderBy('module')->pluck('module'),
            'stores' => $this->user()->isSuperAdmin() ? Store::query()->orderBy('name')->get(['id', 'name']) : [],
            'abilities' => ['export' => $this->can('audit.export'), 'verify' => $this->user()->isSuperAdmin() && $this->can('audit.manage')],
        ], 'Auditoria');
    }

    public function show(AuditLog $log): Response
    {
        $this->requirePermission('audit.view');
        abort_unless(AuditLog::query()->visibleTo($this->user())->whereKey($log->id)->exists(), 404);
        $this->audit->log('audit.viewed', 'audit', ['entity_type' => 'AuditLog', 'entity_id' => $log->id]);
        $log->load(['store:id,name', 'onBehalfOf:id,name,email']);

        return $this->page('Admin/Audit/Show', ['log' => [
            ...$log->only(['id', 'user_id', 'user_name', 'user_role', 'action', 'module', 'entity_type', 'entity_id', 'description',
                'old_values', 'new_values', 'result', 'critical', 'reason', 'ip', 'user_agent', 'metadata', 'prev_hash', 'hash']),
            'created_at' => $log->created_at->toIso8601String(),
            'store' => $log->store?->name,
            'on_behalf_of' => $log->onBehalfOf ? "{$log->onBehalfOf->name} <{$log->onBehalfOf->email}>" : null,
        ]], "Registro #{$log->id}");
    }

    public function export(Request $request): StreamedResponse|\Illuminate\Http\Response
    {
        $this->requirePermission('audit.export');
        $format = $request->validate(['format' => ['required', Rule::in(['csv', 'xls', 'print'])]])['format'];
        $filters = $this->filters($request);
        $rows = $this->apply(AuditLog::query()->visibleTo($this->user()), $filters)->with('store:id,name')
            ->latest('id')->limit(self::EXPORT_LIMIT)->get();

        $this->audit->log('audit.exported', 'audit', ['critical' => true,
            'metadata' => ['format' => $format, 'filters' => $filters, 'rows' => $rows->count()]]);

        $header = ['ID', 'Data/hora', 'Usuário', 'Perfil', 'Loja', 'Ação', 'Módulo', 'Entidade', 'ID entidade', 'Resultado', 'Crítico', 'IP', 'Motivo', 'Descrição'];
        $data = $rows->map(fn (AuditLog $l) => [
            $l->id, $l->created_at->format('d/m/Y H:i:s'), $l->user_name ?? 'Sistema / visitante', $l->user_role, $l->store?->name,
            $l->action, $l->module, $l->entity_type, $l->entity_id, $l->result, $l->critical ? 'sim' : 'não', $l->ip, $l->reason, $l->description,
        ]);
        $name = 'auditoria-'.now()->format('Ymd-His');

        if ($format === 'print') {
            return response()->view('exports.audit-print', ['header' => $header, 'rows' => $data, 'filters' => $filters])
                ->header('Cache-Control', 'private, no-store');
        }
        if ($format === 'xls') {
            // SpreadsheetML (XML) — abre no Excel/LibreOffice sem dependências externas.
            return response()->streamDownload(function () use ($header, $data) {
                echo view('exports.spreadsheet', ['sheet' => 'Auditoria', 'header' => $header, 'rows' => $data])->render();
            }, "{$name}.xls", ['Content-Type' => 'application/vnd.ms-excel; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
        }

        return response()->streamDownload(function () use ($header, $data) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM: acentos corretos no Excel
            fputcsv($out, $header, ';');
            foreach ($data as $row) {
                // Neutraliza injeção de fórmulas em planilhas (=, +, -, @).
                fputcsv($out, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v, $row), ';');
            }
            fclose($out);
        }, "{$name}.csv", ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    public function verify(): RedirectResponse
    {
        abort_unless($this->user()->isSuperAdmin() && $this->can('audit.manage'), 403);
        $broken = $this->audit->verify();
        $this->audit->log('audit.integrity_checked', 'audit', ['result' => $broken ? 'failure' : 'success', 'critical' => (bool) $broken,
            'metadata' => ['first_invalid_id' => $broken]]);

        return back()->with($broken ? 'error' : 'success', $broken
            ? "ALERTA: a cadeia de auditoria está quebrada a partir do registro #{$broken}."
            : 'Integridade verificada: nenhum registro foi alterado ou removido.');
    }

    private function filters(Request $request): array
    {
        $f = $request->validate([
            'user' => ['nullable', 'string', 'max:120'], 'role' => ['nullable', 'string', 'max:60'], 'store_id' => ['nullable', 'integer'],
            'module' => ['nullable', 'string', 'max:40'], 'action' => ['nullable', 'string', 'max:60'], 'result' => ['nullable', Rule::in(['success', 'failure', 'denied'])],
            'from' => ['nullable', 'date'], 'to' => ['nullable', 'date'], 'ip' => ['nullable', 'ip'], 'entity' => ['nullable', 'string', 'max:64'],
            'critical' => ['nullable', 'boolean'],
        ]);

        return ['user' => $f['user'] ?? null, 'role' => $f['role'] ?? null, 'store_id' => $f['store_id'] ?? null, 'module' => $f['module'] ?? null,
            'action' => $f['action'] ?? null, 'result' => $f['result'] ?? null, 'from' => $f['from'] ?? null, 'to' => $f['to'] ?? null,
            'ip' => $f['ip'] ?? null, 'entity' => $f['entity'] ?? null, 'critical' => (bool) ($f['critical'] ?? false)];
    }

    private function apply(Builder $q, array $f): Builder
    {
        $like = fn (string $v) => '%'.addcslashes($v, '%_\\').'%';

        return $q
            ->when($f['user'], fn ($q, $v) => ctype_digit($v) ? $q->where('user_id', (int) $v) : $q->where('user_name', 'like', $like($v)))
            ->when($f['role'], fn ($q, $v) => $q->where('user_role', 'like', $like($v)))
            ->when($f['store_id'], fn ($q, $v) => $q->where('store_id', $v))
            ->when($f['module'], fn ($q, $v) => $q->where('module', $v))
            ->when($f['action'], fn ($q, $v) => $q->where('action', 'like', $like($v)))
            ->when($f['result'], fn ($q, $v) => $q->where('result', $v))
            ->when($f['from'], fn ($q, $v) => $q->where('created_at', '>=', Carbon::parse($v)->startOfDay()))
            ->when($f['to'], fn ($q, $v) => $q->where('created_at', '<=', Carbon::parse($v)->endOfDay()))
            ->when($f['ip'], fn ($q, $v) => $q->where('ip', $v))
            ->when($f['entity'], fn ($q, $v) => $q->where(fn ($w) => $w->where('entity_id', $v)->orWhere('id', ctype_digit($v) ? (int) $v : 0)))
            ->when($f['critical'], fn ($q) => $q->where('critical', true));
    }
}
