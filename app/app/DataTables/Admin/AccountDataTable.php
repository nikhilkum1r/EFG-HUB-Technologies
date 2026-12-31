<?php

namespace App\DataTables\Admin;

use App\Models\Account;
use App\Services\Ledger\LedgerService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

/**
 * Every open customer account with its balance from the ledger.
 */
class AccountDataTable extends DataTable
{
    /**
     * @param  QueryBuilder<Account>  $query
     */
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        $ledger = app(LedgerService::class);

        return (new EloquentDataTable($query))
            ->addIndexColumn()
            ->addColumn('customer', fn (Account $account): string => (string) $account->user?->name)
            ->filterColumn('customer', fn (QueryBuilder $query, string $keyword) => $query->whereHas('user', fn (QueryBuilder $user) => $user->where('name', 'like', "%{$keyword}%")->orWhere('email', 'like', "%{$keyword}%")))
            ->editColumn('type', fn (Account $account): string => $account->type->label())
            ->editColumn('currency', fn (Account $account): string => $account->currency->value)
            ->addColumn('balance', fn (Account $account): string => (string) $ledger->balances($account)['balance']->toScale(2))
            ->editColumn('status', fn (Account $account): View => view('admin.account.partials.status', compact('account')))
            ->addColumn('action', fn (Account $account): View => view('admin.account.partials.action', compact('account')))
            ->rawColumns(['status', 'action'])
            ->setRowId('id');
    }

    /**
     * @return QueryBuilder<Account>
     */
    public function query(Account $model): QueryBuilder
    {
        return $model->newQuery()->with('user');
    }

    public function html(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId('account-table')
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
                    'emptyTable' => __('No accounts yet'),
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
            Column::make('account_number')->title(__('Account number')),
            Column::computed('customer')->title(__('Customer'))->searchable(true)->orderable(false),
            Column::make('type')->title(__('Type'))->searchable(false),
            Column::make('currency')->title(__('Currency'))->searchable(false),
            Column::computed('balance')->title(__('Balance'))->searchable(false)->orderable(false)->addClass('text-right'),
            Column::make('status')->title(__('Status'))->searchable(false),
            Column::computed('action')->title(__('Action'))->exportable(false)->printable(false)->searchable(false)->orderable(false)->addClass('text-center'),
        ];
    }

    protected function filename(): string
    {
        return 'Account_'.date('YmdHis');
    }
}
