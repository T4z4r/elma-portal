<?php

namespace App\Http\Controllers;

use App\Services\AuditService;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Throwable;

class DatabaseBrowserController extends Controller
{
    public function index(Request $request, AuditService $audit)
    {
        $this->ensureSuperAdmin($request);

        try {
            $configured = config('source_database.tables', []);
            $actual = DB::connection(config('source_database.connection'))
                ->select("SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE'", ['dbo']);
            $actualNames = array_fill_keys(array_map(fn ($row) => (string) $row->TABLE_NAME, $actual), true);
            $tables = [];
            foreach ($configured as $key => $table) {
                if (($table['schema'] ?? '') === 'dbo' && isset($actualNames[$table['name']])) {
                    $tables[$key] = $table;
                }
            }
            $audit->record($request, 'source_db.list_tables', true, 'source_database', null, 'Listed configured source tables.');
            $error = null;
        } catch (Throwable $e) {
            report($e);
            $audit->record($request, 'source_db.list_tables', false, 'source_database', null, 'Source database table listing failed.');
            $tables = [];
            $error = extension_loaded('pdo_sqlsrv')
                ? 'The separate database connection is unavailable. Check SOURCE_DB settings, network access, and the read-only SQL Server account.'
                : 'The active PHP runtime is missing the PDO_SQLSRV extension. Install the Microsoft SQL Server PHP drivers for this PHP build and restart PHP before using the source database browser.';
        }

        return view('database.index', compact('tables', 'error'));
    }

    public function show(Request $request, string $table, AuditService $audit)
    {
        $this->ensureSuperAdmin($request);
        $configured = config('source_database.tables', []);
        abort_unless(isset($configured[$table]), 404);
        $target = $configured[$table];
        $connection = DB::connection(config('source_database.connection'));

        try {
            $columnMetadata = $connection->select(
                'SELECT COLUMN_NAME, DATA_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION',
                [$target['schema'], $target['name']]
            );
            abort_if($columnMetadata === [], 404);

            $columns = array_map(fn ($column) => (string) $column->COLUMN_NAME, $columnMetadata);
            $searchableColumns = array_map(
                fn ($column) => (string) $column->COLUMN_NAME,
                array_filter($columnMetadata, fn ($column) => in_array(strtolower((string) $column->DATA_TYPE), config('source_database.searchable_types', []), true))
            );
            $input = $request->validate([
                'q' => ['nullable', 'string', 'max:100'],
                'sort' => ['nullable', Rule::in($columns)],
                'direction' => ['nullable', Rule::in(['asc', 'desc'])],
                'perPage' => ['nullable', 'integer', 'min:1', 'max:'.config('source_database.max_page_size', 200)],
                'page' => ['nullable', 'integer', 'min:1'],
            ]);

            $query = $connection->table($target['schema'].'.'.$target['name']);
            $search = trim((string) ($input['q'] ?? ''));
            if ($search !== '' && $searchableColumns !== []) {
                $query->where(function (Builder $builder) use ($searchableColumns, $search): void {
                    foreach ($searchableColumns as $column) {
                        $builder->orWhere($column, 'like', '%'.$search.'%');
                    }
                });
            }

            $sort = $input['sort'] ?? $columns[0];
            $direction = $input['direction'] ?? 'desc';
            $perPage = (int) ($input['perPage'] ?? config('source_database.page_size', 50));
            $page = (int) ($input['page'] ?? 1);
            $records = $query->orderBy($sort, $direction)->simplePaginate($perPage, ['*'], 'page', $page)->withQueryString();
            $sensitivePattern = config('source_database.sensitive_column_pattern');
            $binaryColumns = array_map(
                fn ($column) => (string) $column->COLUMN_NAME,
                array_filter($columnMetadata, fn ($column) => in_array(strtolower((string) $column->DATA_TYPE), config('source_database.binary_types', []), true))
            );
            $rows = array_map(function ($record) use ($columns, $sensitivePattern, $binaryColumns): array {
                $row = [];
                foreach ($columns as $column) {
                    if (in_array($column, $binaryColumns, true)) {
                        $row[$column] = '[BINARY DATA]';
                        continue;
                    }
                    if (preg_match($sensitivePattern, $column)) {
                        $row[$column] = '[REDACTED]';
                        continue;
                    }

                    $value = $record->{$column} ?? null;
                    if (is_string($value) && strlen($value) > 2000) {
                        $value = mb_substr($value, 0, 2000).'… [truncated]';
                    }
                    $row[$column] = $value;
                }
                return $row;
            }, $records->items());

            $audit->record($request, 'source_db.read_table', true, 'source_database_table', $table, 'Read page '.$page.' ('.count($rows).' rows); search '.($search === '' ? 'off' : 'on').'.');
            $error = null;
        } catch (Throwable $e) {
            if ($e instanceof \Illuminate\Validation\ValidationException) throw $e;
            if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpException) throw $e;
            report($e);
            $audit->record($request, 'source_db.read_table', false, 'source_database_table', $table, 'Source table query failed.');
            $columns = [];
            $rows = [];
            $records = new LengthAwarePaginator([], 0, 50);
            $input = [];
            $error = extension_loaded('pdo_sqlsrv')
                ? 'This table could not be read. Check the source database permissions and connection.'
                : 'The active PHP runtime is missing the PDO_SQLSRV extension. Install the Microsoft SQL Server PHP drivers for this PHP build and restart PHP before using the source database browser.';
        }

        return view('database.show', [
            'tableKey' => $table,
            'table' => $target,
            'columns' => $columns,
            'rows' => $rows,
            'records' => $records,
            'input' => $input,
            'error' => $error,
        ]);
    }

    private function ensureSuperAdmin(Request $request): void
    {
        abort_unless($request->user()->can('database.view') || $request->user()->is_admin && $request->user()->role === 'super_admin', 403, 'Your account cannot browse the source database.');
    }
}
