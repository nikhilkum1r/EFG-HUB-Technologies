<?php

namespace App\DataTables\Admin;

use App\Models\BankTransaction;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

/**
 * Every recorded bank transaction and where it stands.
 */
class DepositDataTable extends DataTable
{
    /**
     * @param  QueryBuilder<BankTransaction>  $query
     */
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->addIndexColumn()
            ->editColumn('value_date', fn (BankTransaction $transaction): string => $transaction->value_date->format('d M Y'))
            ->editColumn('amount', fn (BankTransaction $transaction): string => $transaction->currency->value.' '.number_format((float) $transaction->amount, 2))
            ->addColumn('account', fn (BankTransaction $transaction): string => $transaction->account ? $transaction->account->account_number.' · '.$transaction->account->user?->name : '—')
            ->editColumn('status', fn (BankTransaction $transaction): View => view('admin.deposit.partials.status', compact('transaction')))
            ->addColumn('action', fn (BankTransaction $transaction): View => view('admin.deposit.partials.action', compact('transaction')))
            ->rawColumns(['status', 'action'])
            ->setRowId('id');
    }

    /**
     * @return QueryBuilder<BankTransaction>
     */
    public function query(BankTransaction $model): QueryBuilder
    {
        return $model->newQuery()
            ->with('account.user')
            ->when(request('status'), fn (QueryBuilder $query, string $status): QueryBuilder => $query->where('status', $status));
    }

    public function html(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId('deposit-table')
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->orderBy(1, 'desc')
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
                    'emptyTable' => __('No bank transactions yet'),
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
            Column::make('value_date')->title(__('Value date'))->searchable(false),
            Column::make('bank_reference')->title(__('Bank transaction')),
            Column::make('payer_name')->title(__('Payer')),
            Column::make('amount')->title(__('Amount'))->searchable(false)->addClass('text-right'),
            Column::computed('account')->title(__('Account'))->searchable(false)->orderable(false),
            Column::make('status')->title(__('Status'))->searchable(false),
            Column::computed('action')->title(__('Action'))->exportable(false)->printable(false)->searchable(false)->orderable(false)->addClass('text-center'),
        ];
    }

    protected function filename(): string
    {
        return 'Deposit_'.date('YmdHis');
    }
}
