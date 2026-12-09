<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ItemNfce extends Model
{
    use HasFactory;

    protected $table = 'item_nfces';

    protected $fillable = [
        'nfce_id', 'produto_id', 'quantidade', 'valor_unitario', 'sub_total', 'perc_icms', 'perc_pis',
        'perc_cofins', 'perc_ipi', 'perc_ibs', 'perc_cbs', 'cst_ibscbs', 'c_class_trib', 'regime_ibscbs',
        'perc_red_ibs', 'perc_red_cbs', 'vbc_ibscbs', 'valor_ibs', 'valor_cbs', 'incide_is', 'cst_is',
        'c_class_trib_is', 'perc_is', 'valor_is', 'concorre_zfm',
        'cst_csosn', 'cst_pis', 'cst_cofins', 'cst_ipi', 'perc_red_bc', 'cfop',
        'ncm', 'origem', 'cEnq', 'pST', 'vBCSTRet', 'cest', 'codigo_beneficio_fiscal', 'variacao_id'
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
