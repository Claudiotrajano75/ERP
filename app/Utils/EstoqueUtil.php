<?php

namespace App\Utils;

use Illuminate\Support\Str;
use App\Models\Estoque;
use App\Models\Produto;
use App\Models\Localizacao;
use App\Models\MovimentacaoProduto;
use Illuminate\Support\Facades\Auth;

class EstoqueUtil
{
    public function incrementaEstoque($produto_id, $quantidade, $produto_variacao_id, $local_id = null)
    {
        if (!$local_id) {
            $local_id = $this->localAtual();
        }
        $item = Estoque::where('produto_id', $produto_id)
            ->when($produto_variacao_id != null, function ($q) use ($produto_variacao_id) {
                return $q->where('produto_variacao_id', $produto_variacao_id);
            }, function ($q) {
                return $q->whereNull('produto_variacao_id');
            })
            ->when($local_id != null, function ($q) use ($local_id) {
                return $q->where('local_id', $local_id);
            })
            ->first();

        $produto = Produto::findOrFail($produto_id);
        if ($produto->combo) {
            foreach ($produto->itensDoCombo as $c) {
                $this->incrementaEstoque($c->item_id, $c->quantidade * $quantidade, $produto_variacao_id, $local_id);
            }
        } else {
            if ($item != null) {
                $item->quantidade += (float) $quantidade;
                $item->save();
            } else {
                Estoque::create([
                    'produto_id' => $produto_id,
                    'quantidade' => (float) $quantidade,
                    'produto_variacao_id' => $produto_variacao_id,
                    'local_id' => $local_id
                ]);
            }
        }
    }

    public function reduzEstoque($produto_id, $quantidade, $produto_variacao_id, $local_id = null)
    {
        if (!$local_id) {
            $local_id = $this->localAtual();
        }
        $item = Estoque::where('produto_id', $produto_id)
            ->when($produto_variacao_id != null, function ($q) use ($produto_variacao_id) {
                return $q->where('produto_variacao_id', $produto_variacao_id);
            }, function ($q) {
                return $q->whereNull('produto_variacao_id');
            })
            ->when($local_id != null, function ($q) use ($local_id) {
                return $q->where('local_id', $local_id);
            })
            ->first();

        if ($item != null) {
            $produto = $item->produto;
            if ($produto && $produto->combo) {
                foreach ($produto->itensDoCombo as $c) {
                    $this->reduzEstoque($c->item_id, $c->quantidade * $quantidade, $produto_variacao_id, $local_id);
                }
            } else {
                $item->quantidade -= (float) $quantidade;
                $item->save();
            }
        } else {
            $produto = Produto::findOrFail($produto_id);
            if ($produto->combo) {
                foreach ($produto->itensDoCombo as $c) {
                    $this->reduzEstoque($c->item_id, $c->quantidade * $quantidade, $produto_variacao_id, $local_id);
                }
            } else {
                // Cria o registro de estoque com saldo negativo para não perder rastreabilidade
                Estoque::create([
                    'produto_id' => $produto_id,
                    'quantidade' => -1 * abs((float) $quantidade),
                    'produto_variacao_id' => $produto_variacao_id,
                    'local_id' => $local_id
                ]);
            }
        }
    }

    public function reduzComposicao($produto_id, $quantidade, $produto_variacao_id = null)
    {
        $produto = Produto::findOrFail($produto_id);
        foreach ($produto->composicao as $item) {
            $this->reduzEstoque($item->ingrediente_id, ($item->quantidade * $quantidade), $produto_variacao_id);
        }
        $this->incrementaEstoque($produto_id, $quantidade, $produto_variacao_id);
    }

    public function verificaEstoqueComposicao($produto_id, $quantidade, $produto_variacao_id = null)
    {
        $produto = Produto::findOrFail($produto_id);
        $mensagem = "";
        foreach ($produto->composicao as $item) {
            $qtd = $item->quantidade * $quantidade;

            if($item->ingrediente->estoque){
                if($qtd > $item->ingrediente->estoque->quantidade){
                    $mensagem .= $item->ingrediente->nome . " com estoque insuficiente | ";
                }
            }else{
                $mensagem .= $item->ingrediente->nome . " sem nenhum estoque cadastrado | ";
            }
        }
        $mensagem = substr($mensagem, 0, strlen($mensagem)-2);
        return $mensagem;

    }

    public function verificaEstoqueCombo($produto, $quantidade)
    {

        $mensagem = "";
        foreach ($produto->itensDoCombo as $item) {
            $qtd = $item->quantidade * $quantidade;
            if($item->produtoDoCombo->gerenciar_estoque){
                if($item->produtoDoCombo->estoque){
                    if($qtd > $item->produtoDoCombo->estoque->quantidade){
                        $mensagem .= $item->produtoDoCombo->nome . " com estoque insuficiente | ";
                    }
                }else{
                    $mensagem .= $item->produtoDoCombo->nome . " sem nenhum estoque cadastrado | ";
                }
            }
        }
        $mensagem = substr($mensagem, 0, strlen($mensagem)-2);
        return $mensagem;

    }

    public function localAtual()
    {
        $usuario_id = Auth::user() ? Auth::user()->id : null;
        if (!$usuario_id) {
            return null;
        }

        $local = Localizacao::where('usuario_localizacaos.usuario_id', $usuario_id)
        ->select('localizacaos.*')
        ->join('usuario_localizacaos', 'usuario_localizacaos.localizacao_id', '=', 'localizacaos.id')
        ->first();

        return $local ? $local->id : null;
    }

    /**
     * Localiza o registro de estoque correto para registrar o saldo da movimentação.
     * Prioriza o local informado; se não existir, cai para o primeiro registro do produto.
     */
    private function estoqueParaMovimentacao($produto_id, $produto_variacao_id = null, $local_id = null)
    {
        $base = function () use ($produto_id, $produto_variacao_id) {
            return Estoque::where('produto_id', $produto_id)
            ->when($produto_variacao_id != null, function ($q) use ($produto_variacao_id) {
                return $q->where('produto_variacao_id', $produto_variacao_id);
            });
        };

        if ($local_id != null) {
            $item = $base()->where('local_id', $local_id)->first();
            if ($item) {
                return $item;
            }
        }

        return $base()->first();
    }

    public function movimentacaoProduto($produto_id, $quantidade, $tipo, $codigo_transacao, $tipo_transacao, $user_id,
        $produto_variacao_id = null, $local_id = null, $estoque_atual = null, $observacao = null,
        $custo_unitario = null, $estorno_de_id = null){

        $localResolvido = $local_id ?: $this->localAtual();

        if ($estoque_atual === null) {
            $estoque = $this->estoqueParaMovimentacao($produto_id, $produto_variacao_id, $localResolvido);
            $estoque_atual = $estoque ? $estoque->quantidade : 0;
        }

        if ($custo_unitario === null) {
            $custo_unitario = Produto::where('id', $produto_id)->value('valor_compra');
        }

        $dados = [
            'produto_id' => $produto_id,
            'quantidade' => $quantidade,
            'tipo' => $tipo,
            'codigo_transacao' => $codigo_transacao,
            'tipo_transacao' => $tipo_transacao,
            'produto_variacao_id' => $produto_variacao_id,
            'user_id' => $user_id,
            'estoque_atual' => $estoque_atual,
            'custo_unitario' => $custo_unitario !== null ? (float) $custo_unitario : null,
            'local_id' => $localResolvido ?: null,
            'estorno_de_id' => $estorno_de_id ?: null,
        ];

        if ($observacao !== null && $observacao !== '') {
            $dados['observacao'] = $observacao;
        }

        return MovimentacaoProduto::create($dados);
    }

    /**
     * Estorna o estoque de todos os itens de uma NF-e ou NFC-e cancelada/excluída
     * e registra as movimentações correspondentes no Kardex.
     */
    public function estornarEstoqueDocumento($documento, string $tipoDoc = 'nfce', ?int $userId = null, ?string $motivo = null): int
    {
        if (!$documento || !$documento->itens) {
            return 0;
        }

        $userId = $userId ?: (Auth::check() ? Auth::user()->id : ($documento->user_id ?? $documento->usuario_id ?? null));
        $localId = $documento->local_id ?? $this->localAtual();
        $isEntrada = ($tipoDoc === 'nfe' && isset($documento->tpNF) && (int) $documento->tpNF === 0);
        $count = 0;

        foreach ($documento->itens as $i) {
            $produto = $i->produto ?? Produto::find($i->produto_id);
            if (!$produto || !$produto->gerenciar_estoque) {
                continue;
            }

            $qtd = (float) $i->quantidade;
            if ($qtd <= 0) {
                continue;
            }

            $variacaoId = $i->variacao_id ?? null;

            if ($isEntrada) {
                $this->reduzEstoque($produto->id, $qtd, $variacaoId, $localId);
                $tipoMov = 'reducao';
            } else {
                $this->incrementaEstoque($produto->id, $qtd, $variacaoId, $localId);
                $tipoMov = 'incremento';
            }

            $obs = $motivo ?: ('Estorno automático — cancelamento ' . strtoupper($tipoDoc) . ' #' . $documento->id);
            $this->movimentacaoProduto(
                $produto->id,
                $qtd,
                $tipoMov,
                $documento->id,
                'estorno',
                $userId,
                $variacaoId,
                $localId,
                null,
                mb_substr($obs, 0, 255)
            );
            $count++;
        }

        return $count;
    }

}
