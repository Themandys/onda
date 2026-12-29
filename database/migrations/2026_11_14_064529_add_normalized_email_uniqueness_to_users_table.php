<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Evita duplicados ignorando mayúsculas y espacios, y conserva todas las cuentas.
     */
    public function up(): void
    {
        $hasDuplicates = DB::table('users')
            ->selectRaw('LOWER(TRIM(email)) AS normalized_email')
            ->groupByRaw('LOWER(TRIM(email))')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasDuplicates) {
            throw new RuntimeException(
                'Hay correos duplicados al normalizar. No se modificó ninguna cuenta; corrige los duplicados antes de migrar.'
            );
        }

        DB::statement('UPDATE users SET email = LOWER(TRIM(email)) WHERE email <> LOWER(TRIM(email))');

        // MySQL/MariaDB no admiten índices sobre expresiones; ahí basta el índice
        // único de `email`, que ya compara sin distinguir mayúsculas.
        if (! $this->supportsExpressionIndexes()) {
            return;
        }

        DB::statement(
            'CREATE UNIQUE INDEX users_email_normalized_unique ON users (LOWER(TRIM(email)))'
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if ($this->supportsExpressionIndexes()) {
            DB::statement('DROP INDEX IF EXISTS users_email_normalized_unique');
        }
    }

    private function supportsExpressionIndexes(): bool
    {
        return in_array(DB::getDriverName(), ['sqlite', 'pgsql'], true);
    }
};
