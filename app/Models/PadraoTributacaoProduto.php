<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PadraoTributacaoProduto extends Model
{
    use HasFactory;

    protected $fillable = [ 
        'perc_icms', 'perc_pis', 'perc_cofins', 'perc_ipi', 'cst_csosn', 'cst_pis', 'cst_cofins', 'cst_ipi', 'perc_red_bc', 
        'cEnq', 'pST', 'empresa_id', 'descricao', 'cfop_estadual', 'cfop_outro_estado', 'cest', 'ncm', 
        'codigo_beneficio_fiscal', 'cfop_entrada_estadual', 'cfop_entrada_outro_estado', 'padrao', 'modBCST', 'pMVAST', 'pICMSST', 
        'redBCST', 'perc_ibs', 'perc_cbs', 'cst_ibscbs', 'c_class_trib', 'regime_ibscbs',
        'perc_red_ibs', 'perc_red_cbs', 'incide_is', 'cst_is', 'c_class_trib_is', 'perc_is', 'concorre_zfm'
    ];

    public function _ncm(){
        return $this->belongsTo(Ncm::class, 'ncm', 'codigo');
    }

    public function produtos(){
        return $this->hasMany(Produto::class, 'padrao_id');
    }
}

