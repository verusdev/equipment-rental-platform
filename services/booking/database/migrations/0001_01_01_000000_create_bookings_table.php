<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');

        Schema::create('bookings', static function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->index();
            $table->foreignUuid('equipment_id')->index();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->decimal('total_price', 10, 2);
            $table->decimal('deposit', 10, 2)->default(0);
            $table->string('status')->default('draft');
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->timestamp('cancelled_at')->nullable();

            $table->index(['equipment_id', 'status']);
            $table->index(['user_id', 'status']);

            /*
             * EXCLUDE constraint предотвращает пересечение бронирований
             * на одно оборудование.
             *
             * btree_gist расширение требуется для GiST-индекса с оператором =.
             *
             * WITH (GiST) создаёт индекс по equipment_id с = и tsrange по
             * starts_at..ends_at с && (overlaps).
             *
             * Если кто-то попытается вставить или обновить бронь с
             * пересекающимся интервалом для того же equipment_id —
             * PostgreSQL бросит SQLSTATE 23P01.
             */
            $table->raw(
                <<<'SQL'
                CONSTRAINT bookings_no_overlap EXCLUDE USING gist (
                    equipment_id WITH =,
                    tsrange(starts_at, ends_at, '[)') WITH &&
                )
                SQL,
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
        DB::statement('DROP EXTENSION IF EXISTS btree_gist');
    }
};
