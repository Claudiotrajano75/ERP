<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('reforma_tributaria_vigencias')) {
            Schema::create('reforma_tributaria_vigencias', function (Blueprint $table) {
                $table->id();
                $table->integer('ano');
                $table->string('descricao', 120);
                $table->date('data_inicio');
                $table->date('data_fim')->nullable();
                $table->decimal('aliquota_ibs_uf', 6, 4)->default(0.1000);
                $table->decimal('aliquota_ibs_mun', 6, 4)->default(0.0000);
                $table->decimal('aliquota_cbs', 6, 4)->default(0.9000);
                $table->boolean('extinguir_pis_cofins')->default(false);
                $table->boolean('zerar_ipi_exceto_zfm')->default(false);
                $table->boolean('exigir_crt_simples_mei')->default(false);
                $table->date('data_inicio_crt_simples_mei')->nullable();
                $table->boolean('ativo')->default(true);
                $table->timestamps();
            });

            DB::table('reforma_tributaria_vigencias')->insert([
                [
                    'ano' => 2026,
                    'descricao' => 'Ano-teste Reforma Tributária 2026 (IBS 0,1% + CBS 0,9% compensáveis)',
                    'data_inicio' => '2026-01-01',
                    'data_fim' => '2026-12-31',
                    'aliquota_ibs_uf' => 0.1000,
                    'aliquota_ibs_mun' => 0.0000,
                    'aliquota_cbs' => 0.9000,
                    'extinguir_pis_cofins' => false,
                    'zerar_ipi_exceto_zfm' => false,
                    'exigir_crt_simples_mei' => false,
                    'data_inicio_crt_simples_mei' => null,
                    'ativo' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'ano' => 2027,
                    'descricao' => 'Transição 2027-2028 (CBS plena reduzida 0,1 p.p., IBS 0,1%, extinção PIS/COFINS, IPI zerado salvo ZFM, IS ativo)',
                    'data_inicio' => '2027-01-01',
                    'data_fim' => '2028-12-31',
                    'aliquota_ibs_uf' => 0.1000,
                    'aliquota_ibs_mun' => 0.0000,
                    'aliquota_cbs' => 8.7000,
                    'extinguir_pis_cofins' => true,
                    'zerar_ipi_exceto_zfm' => true,
                    'exigir_crt_simples_mei' => true,
                    'data_inicio_crt_simples_mei' => '2027-01-04',
                    'ativo' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }

        $tabelasCadastro = ['produtos', 'padrao_tributacao_produtos', 'natureza_operacaos'];
        foreach ($tabelasCadastro as $tabela) {
            Schema::table($tabela, function (Blueprint $table) use ($tabela) {
                if (!Schema::hasColumn($tabela, 'cst_ibscbs')) {
                    $table->string('cst_ibscbs', 3)->nullable()->after('perc_cbs');
                }
                if (!Schema::hasColumn($tabela, 'c_class_trib')) {
                    $table->string('c_class_trib', 10)->nullable()->after('cst_ibscbs');
                }
                if (!Schema::hasColumn($tabela, 'regime_ibscbs')) {
                    $table->string('regime_ibscbs', 30)->nullable()->after('c_class_trib');
                }
                if (!Schema::hasColumn($tabela, 'perc_red_ibs')) {
                    $table->decimal('perc_red_ibs', 5, 2)->default(0)->after('regime_ibscbs');
                }
                if (!Schema::hasColumn($tabela, 'perc_red_cbs')) {
                    $table->decimal('perc_red_cbs', 5, 2)->default(0)->after('perc_red_ibs');
                }
                if (!Schema::hasColumn($tabela, 'incide_is')) {
                    $table->boolean('incide_is')->default(false)->after('perc_red_cbs');
                }
                if (!Schema::hasColumn($tabela, 'cst_is')) {
                    $table->string('cst_is', 3)->nullable()->after('incide_is');
                }
                if (!Schema::hasColumn($tabela, 'c_class_trib_is')) {
                    $table->string('c_class_trib_is', 10)->nullable()->after('cst_is');
                }
                if (!Schema::hasColumn($tabela, 'perc_is')) {
                    $table->decimal('perc_is', 5, 2)->default(0)->after('c_class_trib_is');
                }
                if (!Schema::hasColumn($tabela, 'concorre_zfm')) {
                    $table->boolean('concorre_zfm')->default(false)->after('perc_is');
                }
            });
        }

        $tabelasItens = ['item_nves', 'item_nfces'];
        foreach ($tabelasItens as $tabela) {
            Schema::table($tabela, function (Blueprint $table) use ($tabela) {
                if (!Schema::hasColumn($tabela, 'cst_ibscbs')) {
                    $table->string('cst_ibscbs', 3)->nullable()->after('perc_cbs');
                }
                if (!Schema::hasColumn($tabela, 'c_class_trib')) {
                    $table->string('c_class_trib', 10)->nullable()->after('cst_ibscbs');
                }
                if (!Schema::hasColumn($tabela, 'regime_ibscbs')) {
                    $table->string('regime_ibscbs', 30)->nullable()->after('c_class_trib');
                }
                if (!Schema::hasColumn($tabela, 'perc_red_ibs')) {
                    $table->decimal('perc_red_ibs', 5, 2)->default(0)->after('regime_ibscbs');
                }
                if (!Schema::hasColumn($tabela, 'perc_red_cbs')) {
                    $table->decimal('perc_red_cbs', 5, 2)->default(0)->after('perc_red_ibs');
                }
                if (!Schema::hasColumn($tabela, 'vbc_ibscbs')) {
                    $table->decimal('vbc_ibscbs', 12, 2)->default(0)->after('perc_red_cbs');
                }
                if (!Schema::hasColumn($tabela, 'valor_ibs')) {
                    $table->decimal('valor_ibs', 12, 2)->default(0)->after('vbc_ibscbs');
                }
                if (!Schema::hasColumn($tabela, 'valor_cbs')) {
                    $table->decimal('valor_cbs', 12, 2)->default(0)->after('valor_ibs');
                }
                if (!Schema::hasColumn($tabela, 'incide_is')) {
                    $table->boolean('incide_is')->default(false)->after('valor_cbs');
                }
                if (!Schema::hasColumn($tabela, 'cst_is')) {
                    $table->string('cst_is', 3)->nullable()->after('incide_is');
                }
                if (!Schema::hasColumn($tabela, 'c_class_trib_is')) {
                    $table->string('c_class_trib_is', 10)->nullable()->after('cst_is');
                }
                if (!Schema::hasColumn($tabela, 'perc_is')) {
                    $table->decimal('perc_is', 5, 2)->default(0)->after('c_class_trib_is');
                }
                if (!Schema::hasColumn($tabela, 'valor_is')) {
                    $table->decimal('valor_is', 12, 2)->default(0)->after('perc_is');
                }
                if (!Schema::hasColumn($tabela, 'concorre_zfm')) {
                    $table->boolean('concorre_zfm')->default(false)->after('valor_is');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reforma_tributaria_vigencias');

        $colsCadastro = [
            'cst_ibscbs', 'c_class_trib', 'regime_ibscbs', 'perc_red_ibs', 'perc_red_cbs',
            'incide_is', 'cst_is', 'c_class_trib_is', 'perc_is', 'concorre_zfm'
        ];
        foreach (['produtos', 'padrao_tributacao_produtos', 'natureza_operacaos'] as $tabela) {
            Schema::table($tabela, function (Blueprint $table) use ($tabela, $colsCadastro) {
                $existentes = array_filter($colsCadastro, fn ($c) => Schema::hasColumn($tabela, $c));
                if (!empty($existentes)) {
                    $table->dropColumn($existentes);
                }
            });
        }

        $colsItens = array_merge($colsCadastro, ['vbc_ibscbs', 'valor_ibs', 'valor_cbs', 'valor_is']);
        foreach (['item_nves', 'item_nfces'] as $tabela) {
            Schema::table($tabela, function (Blueprint $table) use ($tabela, $colsItens) {
                $existentes = array_filter($colsItens, fn ($c) => Schema::hasColumn($tabela, $c));
                if (!empty($existentes)) {
                    $table->dropColumn($existentes);
                }
            });
        }
    }
};

