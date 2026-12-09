<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReformaTributariaVigencia extends Model
{
    use HasFactory;

    protected $table = 'reforma_tributaria_vigencias';

    protected $fillable = [
        'ano',
        'descricao',
        'data_inicio',
        'data_fim',
        'aliquota_ibs_uf',
        'aliquota_ibs_mun',
        'aliquota_cbs',
        'extinguir_pis_cofins',
        'zerar_ipi_exceto_zfm',
        'exigir_crt_simples_mei',
        'data_inicio_crt_simples_mei',
        'ativo',
    ];

    protected $casts = [
        'aliquota_ibs_uf' => 'float',
        'aliquota_ibs_mun' => 'float',
        'aliquota_cbs' => 'float',
        'extinguir_pis_cofins' => 'boolean',
        'zerar_ipi_exceto_zfm' => 'boolean',
        'exigir_crt_simples_mei' => 'boolean',
        'ativo' => 'boolean',
    ];

    /**
     * Busca a regra de vigência aplicável para uma data de emissão específica.
     */
    public static function paraData($dataEmissao = null): ?self
    {
        $data = $dataEmissao
            ? Carbon::parse($dataEmissao)->format('Y-m-d')
            : Carbon::now()->format('Y-m-d');

        return self::where('ativo', true)
            ->whereDate('data_inicio', '<=', $data)
            ->where(function ($q) use ($data) {
                $q->whereNull('data_fim')
                    ->orWhereDate('data_fim', '>=', $data);
            })
            ->orderBy('data_inicio', 'desc')
            ->first();
    }
}

