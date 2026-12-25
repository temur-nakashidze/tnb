<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach ($this->columns() as $tableName => $columns) {
            $this->convertTable($tableName, $columns, toInteger: true);
        }
    }

    public function down(): void
    {
        foreach ($this->columns() as $tableName => $columns) {
            $this->convertTable($tableName, $columns, toInteger: false);
        }
    }

    /**
     * @return array<string, array<string, array{scale: int, signed: bool, nullable: bool, default: int|string|null}>>
     */
    private function columns(): array
    {
        return [
            'services' => [
                'default_price' => ['scale' => 2, 'signed' => false, 'nullable' => false, 'default' => 0],
            ],
            'appointments' => [
                'final_charge' => ['scale' => 2, 'signed' => false, 'nullable' => false, 'default' => 0],
            ],
            'appointment_services' => [
                'list_price_snapshot' => ['scale' => 2, 'signed' => false, 'nullable' => false, 'default' => null],
                'agreed_price' => ['scale' => 2, 'signed' => false, 'nullable' => true, 'default' => null],
            ],
            'purchases' => [
                'total_cost' => ['scale' => 2, 'signed' => false, 'nullable' => false, 'default' => null],
            ],
            'purchase_items' => [
                'line_cost' => ['scale' => 2, 'signed' => false, 'nullable' => false, 'default' => null],
            ],
            'stock_cost_layers' => [
                'unit_cost' => ['scale' => 6, 'signed' => false, 'nullable' => false, 'default' => null],
            ],
            'stock_cost_allocations' => [
                'unit_cost' => ['scale' => 6, 'signed' => false, 'nullable' => false, 'default' => null],
            ],
            'supplier_payments' => [
                'amount' => ['scale' => 2, 'signed' => false, 'nullable' => false, 'default' => null],
            ],
            'client_payments' => [
                'amount' => ['scale' => 2, 'signed' => false, 'nullable' => false, 'default' => null],
            ],
            'client_payment_allocations' => [
                'amount' => ['scale' => 2, 'signed' => false, 'nullable' => false, 'default' => null],
            ],
            'client_credit_movements' => [
                'amount' => ['scale' => 2, 'signed' => true, 'nullable' => false, 'default' => null],
            ],
            'refunds' => [
                'amount' => ['scale' => 2, 'signed' => false, 'nullable' => false, 'default' => null],
            ],
            'expenses' => [
                'amount' => ['scale' => 2, 'signed' => false, 'nullable' => false, 'default' => null],
            ],
            'service_consumptions' => [
                'cost_total' => ['scale' => 2, 'signed' => false, 'nullable' => true, 'default' => null],
            ],
        ];
    }

    /**
     * @param  array<string, array{scale: int, signed: bool, nullable: bool, default: int|string|null}>  $columns
     */
    private function convertTable(string $tableName, array $columns, bool $toInteger): void
    {
        Schema::table($tableName, function (Blueprint $table) use ($columns, $toInteger): void {
            foreach ($columns as $columnName => $details) {
                $temporaryName = $this->temporaryName($columnName, $toInteger);
                $column = $details['signed']
                    ? $table->bigInteger($temporaryName)
                    : $table->unsignedBigInteger($temporaryName);

                $column->nullable();
                if ($details['default'] !== null) {
                    $column->default($details['default']);
                }
            }
        });

        $driver = DB::connection()->getDriverName();
        $castType = in_array($driver, ['mysql', 'mariadb'], true) ? 'CHAR' : 'TEXT';
        $selections = ['id'];

        foreach (array_keys($columns) as $columnName) {
            $selections[] = DB::raw("CAST({$columnName} AS {$castType}) AS {$columnName}_source");
        }

        DB::table($tableName)
            ->select($selections)
            ->orderBy('id')
            ->chunkById(500, function ($rows) use ($tableName, $columns, $toInteger): void {
                foreach ($rows as $row) {
                    $updates = [];

                    foreach ($columns as $columnName => $details) {
                        $value = $row->{$columnName.'_source'};
                        $updates[$this->temporaryName($columnName, $toInteger)] = $value === null
                            ? null
                            : ($toInteger
                                ? $this->decimalToScaledInteger((string) $value, $details['scale'])
                                : $this->scaledIntegerToDecimal((string) $value, $details['scale']));
                    }

                    DB::table($tableName)->where('id', $row->id)->update($updates);
                }
            });

        Schema::table($tableName, function (Blueprint $table) use ($columns, $toInteger): void {
            foreach ($columns as $columnName => $details) {
                $table->dropColumn($columnName);
                $table->renameColumn($this->temporaryName($columnName, $toInteger), $columnName);
            }
        });

        Schema::table($tableName, function (Blueprint $table) use ($columns, $toInteger): void {
            foreach ($columns as $columnName => $details) {
                if ($toInteger) {
                    $column = $details['signed']
                        ? $table->bigInteger($columnName)
                        : $table->unsignedBigInteger($columnName);
                } else {
                    $column = $table->decimal($columnName, 14, $details['scale']);
                }

                if ($details['nullable']) {
                    $column->nullable();
                }

                if ($details['default'] !== null) {
                    $default = $toInteger
                        ? $details['default']
                        : bcdiv((string) $details['default'], (string) (10 ** $details['scale']), $details['scale']);
                    $column->default($default);
                }

                $column->change();
            }
        });
    }

    private function temporaryName(string $columnName, bool $toInteger): string
    {
        return $columnName.($toInteger ? '_minor_units' : '_decimal_units');
    }

    private function decimalToScaledInteger(string $value, int $scale): int
    {
        if (! preg_match('/^(-?)(\d+)(?:\.(\d+))?$/', trim($value), $matches)) {
            throw new RuntimeException("Cannot convert [{$value}] to integer minor units.");
        }

        $fraction = str_pad($matches[3] ?? '', $scale + 1, '0');
        $scaled = (int) ($matches[2].substr($fraction, 0, $scale));

        if ((int) ($fraction[$scale] ?? '0') >= 5) {
            $scaled++;
        }

        return ($matches[1] ?? '') === '-' ? -$scaled : $scaled;
    }

    private function scaledIntegerToDecimal(string $value, int $scale): string
    {
        $negative = str_starts_with($value, '-');
        $digits = str_pad(ltrim($value, '-'), $scale + 1, '0', STR_PAD_LEFT);
        $whole = substr($digits, 0, -$scale);
        $fraction = substr($digits, -$scale);

        return ($negative ? '-' : '').$whole.'.'.$fraction;
    }
};
