<?php

namespace App\DataTables\Admin;

use App\Enums\ApplicationStatusEnum;
use App\Models\AccountApplication;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

/**
 * The review queue: every submitted application (drafts belong to the customer alone).
 */
class ApplicationDataTable extends DataTable
{
    /**
     * @param  QueryBuilder<AccountApplication>  $query
     */
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->addIndexColumn()
            ->addColumn('customer', fn (AccountApplication $application): string => (string) $application->user?->name)
            ->filterColumn('customer', fn (QueryBuilder $query, string $keyword) => $query->whereHas('user', fn (QueryBuilder $user) => $user->where('name', 'like', "%{$keyword}%")->orWhere('email', 'like', "%{$keyword}%")))
            ->addColumn('customer_number', fn (AccountApplication $application): string => $application->user?->customer_number ?? '—')
            ->filterColumn('customer_number', fn (QueryBuilder $query, string $keyword) => $query->whereHas('user', fn (QueryBuilder $user) => $user->where('customer_number', 'like', "%{$keyword}%")))
            ->editColumn('type', fn (AccountApplication $application): string => $application->type->label())
            ->addColumn('reviewer', fn (AccountApplication $application): string => $application->assignee?->name ?? '—')
            ->editColumn('submitted_at', fn (AccountApplication $application): string => (string) $application->submitted_at?->forViewer()?->format('d M Y H:i'))
            ->addColumn('waiting', fn (AccountApplication $application): View => view('admin.application.partials.waiting', compact('application')))
            ->editColumn('status', fn (AccountApplication $application): View => view('admin.application.partials.status', compact('application')))
            ->addColumn('action', fn (AccountApplication $application): View => view('admin.application.partials.action', compact('application')))
            ->rawColumns(['waiting', 'status', 'action'])
            ->setRowId('id');
    }

    /**
     * @return QueryBuilder<AccountApplication>
     */
    public function query(AccountApplication $model): QueryBuilder
    {
        return $model->newQuery()
            ->with(['user', 'assignee', 'statusHistories'])
            ->where('account_applications.status', '!=', ApplicationStatusEnum::Draft->value)
            ->when(request('status'), fn (QueryBuilder $query, string $status): QueryBuilder => $query->where('status', $status))
            ->when(request('type'), fn (QueryBuilder $query, string $type): QueryBuilder => $query->where('type', $type))
            ->when(request('reviewer'), fn (QueryBuilder $query, string $reviewer): QueryBuilder => $reviewer === 'none' ? $query->whereNull('assigned_admin_id') : $query->where('assigned_admin_id', $reviewer))
            ->when(request('submitted_from'), fn (QueryBuilder $query, string $date): QueryBuilder => $query->whereDate('submitted_at', '>=', $date))
            ->when(request('submitted_to'), fn (QueryBuilder $query, string $date): QueryBuilder => $query->whereDate('submitted_at', '<=', $date));
    }

    public function html(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId('application-table')
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->orderBy(6, 'desc')
            ->addTableClass('w-full text-sm text-left')
            ->parameters([
                'dom' => "<'dt-toolbar'<'dt-length'l><'dt-search'f>>".
                         "<'dt-scroll'tr>".
                         "<'dt-footer'<'dt-info'i><'dt-paging'p>>",
                'processing' => true,
                'serverSide' => true,
                'responsive' => true,
                'autoWidth' => false,
                'pagingType' => 'simple_numbers',
                'pageLength' => 10,
                'lengthMenu' => [[10, 25, 50, 100], [10, 25, 50, 100]],
                'language' => [
                    'search' => '',
                    'searchPlaceholder' => __('Search…'),
                    'lengthMenu' => '_MENU_',
                    'info' => __('Showing _START_–_END_ of _TOTAL_'),
                    'infoEmpty' => __('No entries'),
                    'infoFiltered' => __('(filtered from _MAX_)'),
                    'zeroRecords' => __('No matching records found'),
                    'emptyTable' => __('No applications yet'),
                    'paginate' => ['previous' => '‹', 'next' => '›'],
                ],
            ]);
    }

    /**
     * @return array<int, Column>
     */
    public function getColumns(): array
    {
        return [
            Column::computed('DT_RowIndex')->title('#')->width(50)->searchable(false)->orderable(false)->addClass('text-center'),
            Column::make('reference')->title(__('Reference')),
            Column::computed('customer')->title(__('Customer'))->searchable(true)->orderable(false),
            Column::computed('customer_number')->title(__('Customer no.'))->searchable(true)->orderable(false),
            Column::make('type')->title(__('Type'))->searchable(false),
            Column::computed('reviewer')->title(__('Reviewer'))->searchable(false)->orderable(false),
            Column::make('submitted_at')->title(__('Submitted'))->searchable(false),
            Column::computed('waiting')->title(__('Waiting'))->searchable(false)->orderable(false),
            Column::make('status')->title(__('Status'))->searchable(false),
            Column::computed('action')->title(__('Action'))->exportable(false)->printable(false)->searchable(false)->orderable(false)->addClass('text-center'),
        ];
    }

    protected function filename(): string
    {
        return 'Application_'.date('YmdHis');
    }
}
