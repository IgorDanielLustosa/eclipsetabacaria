<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends AdminController
{
    public function index(Request $request): Response
    {
        $this->requirePermission('reports.view');
        [$from, $to] = $this->period($request);
        $financial = $this->can('reports.financial.view') || $this->can('finance.view');

        return $this->page('Admin/Reports', [
            'period' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'byStatus' => $this->orders($from, $to)->select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status')
                ->mapWithKeys(fn ($v, $k) => [OrderStatus::from($k)->label() => $v]),
            'summary' => $financial ? $this->summary($from, $to) : null,
            'daily' => $this->orders($from, $to)->where('status', '!=', 'cancelled')
                ->selectRaw('DATE(created_at) as day, count(*) as orders'.($financial ? ', sum(total) as revenue' : ''))
                ->groupBy('day')->orderBy('day')->get(),
            'topProducts' => OrderItem::query()->whereIn('order_id', $this->orders($from, $to)->where('status', '!=', 'cancelled')->select('id'))
                ->selectRaw('product_name, sum(quantity) as quantity'.($financial ? ', sum(line_total) as revenue' : ''))
                ->groupBy('product_name')->orderByDesc('quantity')->limit(10)->get(),
            'canExport' => $this->can('reports.export'),
        ], 'Relatórios');
    }

    public function export(Request $request, AuditLogger $audit): StreamedResponse
    {
        $this->requirePermission('reports.export');
        [$from, $to] = $this->period($request);
        $financial = $this->can('reports.financial.view') || $this->can('finance.view');
        $orders = $this->orders($from, $to)->with('customer:id,name')->orderBy('id')->limit(20000)->get();
        $audit->log('reports.exported', 'reports', ['store_id' => $this->currentStore()->id, 'critical' => $financial,
            'metadata' => ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'rows' => $orders->count(), 'financial' => $financial]]);

        return response()->streamDownload(function () use ($orders, $financial) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Pedido', 'Data', 'Cliente', 'Modalidade', 'Status', ...($financial ? ['Subtotal', 'Desconto', 'Taxa', 'Total', 'Pagamento'] : [])], ';');
            foreach ($orders as $o) {
                fputcsv($out, [$o->id, $o->created_at->format('d/m/Y H:i'), preg_replace('/^[=+\-@]/', "'$0", (string) $o->customer?->name),
                    $o->fulfillment->label(), $o->status->label(),
                    ...($financial ? [$o->subtotal, $o->discount, $o->delivery_fee, $o->total, $o->payment_method->label()] : [])], ';');
            }
            fclose($out);
        }, 'pedidos-'.$from->format('Ymd').'-'.$to->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    private function summary(Carbon $from, Carbon $to): array
    {
        $valid = $this->orders($from, $to)->where('status', '!=', 'cancelled');

        return [
            'orders' => (clone $valid)->count(),
            'revenue' => (float) (clone $valid)->sum('total'),
            'discounts' => (float) (clone $valid)->sum('discount'),
            'delivery_fees' => (float) (clone $valid)->sum('delivery_fee'),
            'average_ticket' => round((float) (clone $valid)->avg('total'), 2),
            'cancelled' => $this->orders($from, $to)->where('status', 'cancelled')->count(),
        ];
    }

    private function orders(Carbon $from, Carbon $to)
    {
        return $this->scoped(Order::query())->whereBetween('created_at', [$from, $to]);
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function period(Request $request): array
    {
        $d = $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        $from = Carbon::parse($d['from'] ?? now()->subDays(29))->startOfDay();
        $to = Carbon::parse($d['to'] ?? now())->endOfDay();
        abort_if($from->diffInDays($to) > 366, 422, 'Período máximo de 1 ano.');

        return [$from, $to];
    }
}
