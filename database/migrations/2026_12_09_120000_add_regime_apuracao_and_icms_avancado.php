<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['empresas', 'localizacaos'] as $tabela) {
            if (Schema::hasTable($tabela) && !Schema::hasColumn($tabela, 'regime_apuracao')) {
                Schema::table($tabela, function (Blueprint $table) {
                    $table->string('regime_apuracao', 35)->nullable()->after('tributacao');
                });

                // Popula automaticamente registros existentes sem quebrar nada
                DB::table($tabela)->where('tributacao', 'MEI')->update(['regime_apuracao' => 'mei']);
                DB::table($tabela)->where('tributacao', 'Simples Nacional')->update(['regime_apuracao' => 'simples_nacional']);
                DB::table($tabela)->where('tributacao', 'like', '%sublimite%')->update(['regime_apuracao' => 'simples_excesso_sublimite']);
                DB::table($tabela)->where('tributacao', 'Regime Normal')->update(['regime_apuracao' => 'lucro_presumido']);
            }
        }

        if (Schema::hasTable('item_nves')) {
            Schema::table('item_nves', function (Blueprint $table) {
                if (!Schema::hasColumn('item_nves', 'gera_credito_ibscbs')) {
                    $table->boolean('gera_credito_ibscbs')->default(true)->after('valor_cbs');
                }
                if (!Schema::hasColumn('item_nves', 'v_icms_deson')) {
                    $table->decimal('v_icms_deson', 12, 2)->default(0)->after('vbc_icms');
                }
                if (!Schema::hasColumn('item_nves', 'mot_des_icms')) {
                    $table->string('mot_des_icms', 2)->nullable()->after('v_icms_deson');
                }
                if (!Schema::hasColumn('item_nves', 'v_bc_st_ret')) {
                    $table->decimal('v_bc_st_ret', 12, 2)->default(0)->after('mot_des_icms');
                }
                if (!Schema::hasColumn('item_nves', 'p_st')) {
                    $table->decimal('p_st', 6, 4)->default(0)->after('v_bc_st_ret');
                }
                if (!Schema::hasColumn('item_nves', 'v_icms_st_ret')) {
                    $table->decimal('v_icms_st_ret', 12, 2)->default(0)->after('p_st');
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['empresas', 'localizacaos'] as $tabela) {
            if (Schema::hasTable($tabela) && Schema::hasColumn($tabela, 'regime_apuracao')) {
                Schema::table($tabela, function (Blueprint $table) {
                    $table->dropColumn('regime_apuracao');
                });
            }
        }

        if (Schema::hasTable('item_nves')) {
            Schema::table('item_nves', function (Blueprint $table) {
                $cols = ['gera_credito_ibscbs', 'v_icms_deson', 'mot_des_icms', 'v_bc_st_ret', 'p_st', 'v_icms_st_ret'];
                $exist = array_filter($cols, fn ($c) => Schema::hasColumn('item_nves', $c));
                if (!empty($exist)) {
                    $table->dropColumn($exist);
                }
            });
        }
    }
};

