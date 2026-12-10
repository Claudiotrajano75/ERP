<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MovimentacaoProduto extends Model
{
    use HasFactory;

    protected $fillable = [
        'produto_id', 'quantidade', 'tipo', 'codigo_transacao', 'tipo_transacao', 'produto_variacao_id', 'user_id',
        'estoque_atual', 'custo_unitario', 'local_id', 'estorno_de_id', 'observacao'
    ];

    public function produto(){
        return $this->belongsTo(Produto::class, 'produto_id');
    }

    public function user(){
        return $this->belongsTo(User::class, 'user_id');
    }

    public function produtoVariacao(){
        return $this->belongsTo(ProdutoVariacao::class, 'produto_variacao_id');
    }

    public function localizacao(){
        return $this->belongsTo(Localizacao::class, 'local_id');
    }

    public function estornoDe(){
        return $this->belongsTo(self::class, 'estorno_de_id');
    }

    public function estornadoPor(){
        return $this->hasOne(self::class, 'estorno_de_id');
    }

    public function tipoTransacao(){
        return match ($this->tipo_transacao) {
            'venda_nfe' => 'Venda NFe',
            'venda_nfce' => 'Venda NFCe',
            'compra' => 'Compra',
            'perda' => 'Perda / Quebra',
            'devolucao' => 'Devolução',
            'estorno' => 'Estorno',
            'transferencia' => 'Transferência',
            default => 'Alteração de estoque',
        };
    }
}
