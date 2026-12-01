<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\ReportService;
use App\Support\Money;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Inertia\Inertia;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request, ReportService $reports)
    {
        abort_unless($request->user()->hasPermission('reports.view'), 403);
        $type = $request->input('type', 'revenue');
        $filters = $request->only(['date_from', 'date_to', 'plan_id', 'customer_id', 'status', 'group', 'type', 'user_id', 'q']);

        return Inertia::render('Reports/Index', [
            'types' => $reports->types(),
            'filters' => $filters,
            'report' => $reports->run($type, $filters, true),
            'plans' => SubscriptionPlan::query()->orderBy('sort_order')->get()->map(fn ($plan) => ['id' => $plan->id, 'name' => $plan->name()]),
            'customers' => Customer::query()->orderBy('full_name')->limit(200)->get()->map(fn ($customer) => ['id' => $customer->id, 'name' => $customer->displayName()]),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function export(Request $request, ReportService $reports)
    {
        abort_unless($request->user()->hasPermission('reports.export'), 403);
        $format = $request->input('format', 'csv');
        $type = $request->input('type', 'revenue');
        $filters = $request->only(['date_from', 'date_to', 'plan_id', 'customer_id', 'status', 'group', 'user_id', 'q']);
        $report = $reports->run($type, $filters, false);
        $title = __('reports.types.'.$type);
        $filename = 'report-'.$type.'-'.now()->format('Ymd-His');

        return match ($format) {
            'xlsx' => $this->xlsx($report, $filename),
            'pdf' => Pdf::loadView('pdf.report', ['report' => $report, 'title' => $title])->setPaper('a4', 'landscape')->download($filename.'.pdf'),
            default => $this->csv($report, $filename),
        };
    }

    private function headers(array $report): array
    {
        return array_map(fn ($column) => __('reports.columns.'.$column['key']), $report['columns']);
    }

    private function values(array $report): array
    {
        return array_map(function ($row) use ($report) {
            return array_map(function ($column) use ($row) {
                $value = $row[$column['key']] ?? '';
                if (($column['format'] ?? '') === 'money') {
                    return Money::format($value);
                }

                return is_scalar($value) ? (string) $value : '';
            }, $report['columns']);
        }, $report['rows']['data']);
    }

    private function csv(array $report, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($report) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $this->headers($report));
            foreach ($this->values($report) as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        }, $filename.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function xlsx(array $report, string $filename): StreamedResponse
    {
        $sheet = new Spreadsheet();
        $active = $sheet->getActiveSheet();
        $active->fromArray(array_merge([$this->headers($report)], $this->values($report)), null, 'A1');

        return response()->streamDownload(function () use ($sheet) {
            (new Xlsx($sheet))->save('php://output');
        }, $filename.'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
