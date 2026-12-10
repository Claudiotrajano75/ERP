<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('movimentacao_produtos')) {
            return;
        }

        // Expande o ENUM tipo_transacao para suportar perda, devolucao, estorno e transferencia
        DB::statement("ALTER TABLE `movimentacao_produtos` MODIFY COLUMN `tipo_transacao` ENUM('venda_nfe','venda_nfce','compra','alteracao_estoque','perda','devolucao','estorno','transferencia') NOT NULL");

        Schema::table('movimentacao_produtos', function (Blueprint $table) {
            if (!Schema::hasColumn('movimentacao_produtos', 'custo_unitario')) {
                $table->decimal('custo_unitario', 14, 4)->nullable()->after('estoque_atual');
            }
            if (!Schema::hasColumn('movimentacao_produtos', 'local_id')) {
                $table->unsignedBigInteger('local_id')->nullable()->after('custo_unitario');
                $table->index('local_id', 'idx_mov_prod_local_id');
            }
            if (!Schema::hasColumn('movimentacao_produtos', 'estorno_de_id')) {
                $table->unsignedBigInteger('estorno_de_id')->nullable()->after('local_id');
                $table->index('estorno_de_id', 'idx_mov_prod_estorno_de_id');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('movimentacao_produtos')) {
            return;
        }

        Schema::table('movimentacao_produtos', function (Blueprint $table) {
            if (Schema::hasColumn('movimentacao_produtos', 'estorno_de_id')) {
                $table->dropIndex('idx_mov_prod_estorno_de_id');
                $table->dropColumn('estorno_de_id');
            }
            if (Schema::hasColumn('movimentacao_produtos', 'local_id')) {
                $table->dropIndex('idx_mov_prod_local_id');
                $table->dropColumn('local_id');
            }
            if (Schema::hasColumn('movimentacao_produtos', 'custo_unitario')) {
                $table->dropColumn('custo_unitario');
            }
        });

        DB::statement("UPDATE `movimentacao_produtos` SET `tipo_transacao` = 'alteracao_estoque' WHERE `tipo_transacao` IN ('perda','devolucao','estorno','transferencia')");
        DB::statement("ALTER TABLE `movimentacao_produtos` MODIFY COLUMN `tipo_transacao` ENUM('venda_nfe','venda_nfce','compra','alteracao_estoque') NOT NULL");
    }
};

