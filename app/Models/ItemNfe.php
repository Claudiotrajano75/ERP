<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ItemNfe extends Model
{
    use HasFactory;

    protected $table = 'item_nves';

    protected $fillable = [
        'nfe_id', 'produto_id', 'quantidade', 'valor_unitario', 'sub_total', 'perc_icms', 'perc_pis',
        'perc_cofins', 'perc_ipi', 'perc_ibs', 'perc_cbs', 'cst_ibscbs', 'c_class_trib', 'regime_ibscbs',
        'perc_red_ibs', 'perc_red_cbs', 'vbc_ibscbs', 'valor_ibs', 'valor_cbs', 'gera_credito_ibscbs', 'incide_is', 'cst_is',
        'c_class_trib_is', 'perc_is', 'valor_is', 'concorre_zfm',
        'cst_csosn', 'cst_pis', 'cst_cofins', 'cst_ipi', 'perc_red_bc', 'cfop',
        'ncm', 'cEnq', 'pST', 'vBCSTRet', 'origem', 'cest', 'codigo_beneficio_fiscal', 'valor_custo', 'lote',
        'data_vencimento', 'variacao_id', 'vbc_icms', 'v_icms_deson', 'mot_des_icms', 'v_bc_st_ret', 'p_st', 'v_icms_st_ret',
        'vbc_pis', 'vbc_cofins', 'vbc_ipi', 'xPed', 'nItemPed',
        'infAdProd'
    ];

    public function produto(){
        return $this->belongsTo(Produto::class, 'produto_id');
    }

    public function produtoVariacao(){
        return $this->belongsTo(ProdutoVariacao::class, 'variacao_id');
    }

    public function descricao(){
        if (!$this->produto) {
            return "Item não localizado";
        }
        if($this->variacao_id == null){
            return $this->produto->nome;
        }
        if($this->produtoVariacao){
            return $this->produto->nome . " - " . $this->produtoVariacao->descricao;
        }

        return $this->produto->nome;
    }
}
