<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Estoque;
use App\Models\Produto;
use App\Models\MovimentacaoProduto;
use App\Utils\EstoqueUtil;
use App\Models\ProdutoLocalizacao;
use App\Models\Localizacao;
use App\Models\Empresa;
use Illuminate\Support\Facades\DB;

class EstoqueController extends Controller
{

    protected $util;

    public function __construct(EstoqueUtil $util)
    {
        $this->util = $util;
        $this->middleware('permission:estoque_create', ['only' => ['create', 'store', 'ajuste']]);
        $this->middleware('permission:estoque_edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:estoque_view', ['only' => ['show', 'index', 'movimentacoes', 'relatorioPdf']]);
        $this->middleware('permission:estoque_delete', ['only' => ['destroy']]);
    }

    public function index(Request $request){

        $data = Estoque::select('estoques.*')
        ->join('produtos', 'produtos.id', '=', 'estoques.produto_id')
        ->where('produtos.empresa_id', request()->empresa_id)
        ->when(!empty($request->produto), function ($q) use ($request) {
            return $q->where('produtos.nome', 'LIKE', "%$request->produto%");
        })
        ->orderBy('id', 'desc')
        // ->groupBy('estoques.produto_id')

        ->paginate(env("PAGINACAO"));

        // ─── KPI Stats ───
        $statsQuery = Estoque::join('produtos', 'produtos.id', '=', 'estoques.produto_id')
            ->where('produtos.empresa_id', request()->empresa_id);

        $stats = [
            'total_produtos' => (clone $statsQuery)->count(DB::raw('DISTINCT estoques.produto_id')),
            'total_itens' => (clone $statsQuery)->sum('estoques.quantidade'),
            'valor_estoque' => (clone $statsQuery)
                ->selectRaw('COALESCE(SUM(estoques.quantidade * produtos.valor_unitario), 0) as total')
                ->value('total'),
            'estoque_baixo' => (clone $statsQuery)
                ->where('produtos.gerenciar_estoque', 1)
                ->whereColumn('estoques.quantidade', '<', 'produtos.estoque_minimo')
                ->count(DB::raw('DISTINCT estoques.produto_id')),
        ];

        return view('estoque.index', compact('data', 'stats'));
    }

    public function relatorioPdf(Request $request)
    {
        $query = Estoque::select('estoques.*')
            ->join('produtos', 'produtos.id', '=', 'estoques.produto_id')
            ->where('produtos.empresa_id', request()->empresa_id)
            ->when(!empty($request->produto), function ($q) use ($request) {
                return $q->where(function ($sub) use ($request) {
                    $sub->where('produtos.nome', 'LIKE', "%$request->produto%")
                        ->orWhere('produtos.codigo_barras', 'LIKE', "%$request->produto%")
                        ->orWhere('produtos.referencia', 'LIKE', "%$request->produto%");
                });
            })
            ->with(['produto.categoria', 'produto.estoqueLocais.local', 'local', 'produtoVariacao'])
            ->orderBy('produtos.nome', 'asc');

        $data = $query->get();

        // ─── KPI Stats Consolidados ───
        $statsQuery = Estoque::join('produtos', 'produtos.id', '=', 'estoques.produto_id')
            ->where('produtos.empresa_id', request()->empresa_id)
            ->when(!empty($request->produto), function ($q) use ($request) {
                return $q->where(function ($sub) use ($request) {
                    $sub->where('produtos.nome', 'LIKE', "%$request->produto%")
                        ->orWhere('produtos.codigo_barras', 'LIKE', "%$request->produto%")
                        ->orWhere('produtos.referencia', 'LIKE', "%$request->produto%");
                });
            });

        $stats = [
            'total_produtos' => (clone $statsQuery)->count(DB::raw('DISTINCT estoques.produto_id')),
            'total_itens'    => (clone $statsQuery)->sum('estoques.quantidade'),
            'valor_estoque'  => (clone $statsQuery)
                ->selectRaw('COALESCE(SUM(estoques.quantidade * produtos.valor_unitario), 0) as total')
                ->value('total'),
            'valor_custo'    => (clone $statsQuery)
                ->selectRaw('COALESCE(SUM(estoques.quantidade * produtos.valor_compra), 0) as total')
                ->value('total'),
            'estoque_baixo'  => (clone $statsQuery)
                ->where('produtos.gerenciar_estoque', 1)
                ->whereColumn('estoques.quantidade', '<=', 'produtos.estoque_minimo')
                ->count(DB::raw('DISTINCT estoques.produto_id')),
        ];

        $empresa = Empresa::findOrFail(request()->empresa_id);

        $logoBase64 = null;
        if (!empty($empresa->logo) && file_exists(public_path('uploads/logos/' . $empresa->logo))) {
            $logoPath = public_path('uploads/logos/' . $empresa->logo);
            $mime = @mime_content_type($logoPath) ?: 'image/png';
            $logoBase64 = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($logoPath));
        } elseif (file_exists(public_path('logo.png'))) {
            $logoBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents(public_path('logo.png')));
        }

        $countLocais = Localizacao::where('empresa_id', $empresa->id)->where('status', 1)->count();
        $pesquisaProduto = $request->produto ?? '';

        $html = view('estoque.relatorio_pdf', compact(
            'data',
            'stats',
            'empresa',
            'logoBase64',
            'countLocais',
            'pesquisaProduto'
        ))->render();

        $options = new \Dompdf\Options();
        $options->set('isRemoteEnabled', true);
        $options->set('isHtml5ParserEnabled', true);

        $domPdf = new \Dompdf\Dompdf($options);
        $domPdf->loadHtml($html);
        $domPdf->setPaper('A4', 'landscape');
        $domPdf->render();

        $nomeArquivo = 'Relatorio_Estoque_' . date('d_m_Y_His') . '.pdf';
        return response($domPdf->output(), 200)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="' . $nomeArquivo . '"');
    }

    private function buildMovimentacoesQuery(Request $request)
    {
        return MovimentacaoProduto::query()
            ->join('produtos', 'produtos.id', '=', 'movimentacao_produtos.produto_id')
            ->where('produtos.empresa_id', $request->empresa_id)
            ->when(!empty($request->produto_id), function ($q) use ($request) {
                return $q->where('movimentacao_produtos.produto_id', (int) $request->produto_id);
            })
            ->when(!empty($request->produto), function ($q) use ($request) {
                $termo = trim($request->produto);
                return $q->where(function ($sub) use ($termo) {
                    $sub->where('produtos.nome', 'LIKE', "%{$termo}%")
                        ->orWhere('produtos.codigo_barras', 'LIKE', "%{$termo}%")
                        ->orWhere('produtos.codigo_barras2', 'LIKE', "%{$termo}%")
                        ->orWhere('produtos.codigo_barras3', 'LIKE', "%{$termo}%")
                        ->orWhere('produtos.referencia', 'LIKE', "%{$termo}%");
                });
            })
            ->when(!empty($request->tipo), function ($q) use ($request) {
                return $q->where('movimentacao_produtos.tipo', $request->tipo);
            })
            ->when(!empty($request->tipo_transacao), function ($q) use ($request) {
                return $q->where('movimentacao_produtos.tipo_transacao', $request->tipo_transacao);
            })
            ->when(!empty($request->user_id), function ($q) use ($request) {
                return $q->where('movimentacao_produtos.user_id', (int) $request->user_id);
            })
            ->when(!empty($request->local_id), function ($q) use ($request) {
                return $q->where('movimentacao_produtos.local_id', (int) $request->local_id);
            })
            ->when(!empty($request->start_date), function ($q) use ($request) {
                return $q->whereDate('movimentacao_produtos.created_at', '>=', $request->start_date);
            })
            ->when(!empty($request->end_date), function ($q) use ($request) {
                return $q->whereDate('movimentacao_produtos.created_at', '<=', $request->end_date);
            })
            ->select('movimentacao_produtos.*');
    }

    private function applyMovimentacoesSort($query, Request $request)
    {
        $sort = $request->get('sort', 'id');
        $dir = strtolower($request->get('dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        $map = [
            'id' => 'movimentacao_produtos.id',
            'data' => 'movimentacao_produtos.created_at',
            'produto' => 'produtos.nome',
            'quantidade' => 'movimentacao_produtos.quantidade',
            'saldo' => 'movimentacao_produtos.estoque_atual',
        ];

        $col = $map[$sort] ?? 'movimentacao_produtos.id';
        return $query->orderBy($col, $dir)->orderBy('movimentacao_produtos.id', $dir);
    }

    public function movimentacoes(Request $request)
    {
        $query = $this->buildMovimentacoesQuery($request);

        $stats = [
            'total' => (clone $query)->count(),
            'entradas' => (clone $query)->where('movimentacao_produtos.tipo', 'incremento')->sum('movimentacao_produtos.quantidade'),
            'saidas' => (clone $query)->where('movimentacao_produtos.tipo', 'reducao')->sum('movimentacao_produtos.quantidade'),
            'ajustes' => (clone $query)->whereIn('movimentacao_produtos.tipo_transacao', ['alteracao_estoque', 'perda', 'estorno'])->count(),
        ];

        $data = $this->applyMovimentacoesSort((clone $query), $request)
            ->with(['produto', 'user', 'produtoVariacao', 'localizacao', 'estornadoPor', 'estornoDe'])
            ->paginate(env("PAGINACAO") ?: 25);

        $usuarios = \App\Models\User::whereHas('empresa', function ($q) use ($request) {
            $q->where('empresa_id', $request->empresa_id);
        })->orderBy('name')->get(['id', 'name']);

        $locais = __getLocaisAtivoUsuario();

        $produtoKardex = null;
        if (!empty($request->produto_id)) {
            $produtoKardex = Produto::where('empresa_id', $request->empresa_id)
                ->with('estoque')
                ->find((int) $request->produto_id);
        }

        return view('estoque.movimentacoes', compact('data', 'stats', 'usuarios', 'locais', 'produtoKardex'));
    }

    public function movimentacoesExport(Request $request)
    {
        $formato = strtolower($request->get('formato', 'csv'));
        $query = $this->buildMovimentacoesQuery($request);

        $stats = [
            'total' => (clone $query)->count(),
            'entradas' => (clone $query)->where('movimentacao_produtos.tipo', 'incremento')->sum('movimentacao_produtos.quantidade'),
            'saidas' => (clone $query)->where('movimentacao_produtos.tipo', 'reducao')->sum('movimentacao_produtos.quantidade'),
            'ajustes' => (clone $query)->where('movimentacao_produtos.tipo_transacao', 'alteracao_estoque')->count(),
        ];

        $itens = $this->applyMovimentacoesSort((clone $query), $request)
            ->with(['produto', 'user', 'produtoVariacao', 'localizacao', 'estornadoPor'])
            ->limit(5000)
            ->get();

        if ($formato === 'pdf') {
            $empresa = \App\Models\Empresa::findOrFail($request->empresa_id);
            $html = view('estoque.movimentacoes_pdf', [
                'itens' => $itens,
                'stats' => $stats,
                'empresa' => $empresa,
                'filtros' => $request->all(),
            ])->render();

            $options = new \Dompdf\Options();
            $options->set('isRemoteEnabled', true);
            $options->set('isHtml5ParserEnabled', true);

            $domPdf = new \Dompdf\Dompdf($options);
            $domPdf->loadHtml($html);
            $domPdf->setPaper('A4', 'landscape');
            $domPdf->render();

            $nomeArquivo = 'Movimentacoes_Estoque_' . date('d_m_Y_His') . '.pdf';
            return response($domPdf->output(), 200)
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', 'inline; filename="' . $nomeArquivo . '"');
        }

        // Exportação CSV (UTF-8 com BOM para abrir com acentos perfeitos no Excel)
        $nomeArquivo = 'Movimentacoes_Estoque_' . date('d_m_Y_His') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $nomeArquivo . '"',
        ];

        $callback = function () use ($itens) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Data/Hora', 'Produto', 'Variação', 'Unidade', 'Localização', 'Tipo', 'Origem',
                'Nº Doc.', 'Saldo Antes', 'Movimento', 'Saldo Após',
                'Custo Unit.', 'Origem Custo', 'Observação', 'Usuário'
            ], ';');

            foreach ($itens as $item) {
                $qtd = (float) $item->quantidade;
                $apos = (float) $item->estoque_atual;
                $antes = $item->tipo === 'incremento' ? ($apos - $qtd) : ($apos + $qtd);
                $sinal = $item->tipo === 'incremento' ? '+' : '-';
                $unidade = $item->produto ? ($item->produto->unidade ?: 'UN') : 'UN';
                $custoHist = $item->custo_unitario !== null;
                $custo = $custoHist ? (float) $item->custo_unitario : ($item->produto ? (float) ($item->produto->valor_compra ?? 0) : 0);

                fputcsv($out, [
                    __data_pt($item->created_at),
                    $item->produto ? $item->produto->nome : '--',
                    $item->produtoVariacao ? $item->produtoVariacao->descricao : '',
                    $unidade,
                    $item->localizacao ? $item->localizacao->descricao : '--',
                    $item->tipo === 'incremento' ? 'Entrada' : 'Saída',
                    $item->tipoTransacao(),
                    $item->codigo_transacao > 0 ? '#' . $item->codigo_transacao : '--',
                    number_format($antes, 3, ',', '.'),
                    $sinal . number_format($qtd, 3, ',', '.'),
                    number_format($apos, 3, ',', '.'),
                    number_format($custo, 2, ',', '.'),
                    $custoHist ? 'Histórico' : 'Atual Est.',
                    $item->observacao ?: '',
                    $item->user ? $item->user->name : '--',
                ], ';');
            }
            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function create()
    {
        return view('estoque.create');
    }

    public function edit(Request $request, $id)
    {
        $local_id = $request->local_id;
        $item = Estoque::findOrFail($id);
        $locais = Estoque::where('produto_id', $item->produto_id)->get();

        $firstLocation = Localizacao::where('empresa_id', $item->produto->empresa_id)->first();
        
        return view('estoque.edit', compact('item', 'locais', 'firstLocation'));
    }

    public function destroy($id)
    {
        $item = Estoque::findOrFail($id);
        $descricaoLog = $item->produto->nome;

        try {
            // Estorna a movimentação antes de remover o registro, para que a
            // exclusão deixe rastro na trilha de auditoria. O saldo resultante
            // do local após a remoção é 0.
            if ((float)$item->quantidade != 0) {
                $this->util->movimentacaoProduto(
                    $item->produto_id,
                    $item->quantidade,
                    'reducao',
                    $item->id,
                    'alteracao_estoque',
                    \Auth::user()->id,
                    $item->produto_variacao_id,
                    $item->local_id,
                    0
                );
            }

            $item->delete();
            session()->flash("flash_success", "estoque removido com sucesso!");
            __createLog(request()->empresa_id, 'Estoque', 'excluir', $descricaoLog);
        } catch (\Exception $e) {
            __createLog(request()->empresa_id, 'Estoque', 'erro', $e->getMessage());
            session()->flash("flash_error", 'Algo deu errado: '. $e->getMessage());
        }
        if ($request->input('redirect_to') === 'movimentacoes') {
            return redirect()->route('estoque.movimentacoes');
        }
        return redirect()->route('estoque.index');
    }

    public function store(Request $request)
    {
        try {
            if(isset($request->local_id)){
                ProdutoLocalizacao::updateOrCreate([
                    'produto_id' => $request->produto_id, 
                    'localizacao_id' => $request->local_id
                ]);
            }

            $this->util->incrementaEstoque($request->produto_id, $request->quantidade, $request->produto_variacao_id, $request->local_id);

            $transacao = Estoque::where('produto_id', $request->produto_id)->first();
            $tipo = 'incremento';
            $codigo_transacao = $transacao->id;
            $tipo_transacao = 'alteracao_estoque';

            $this->util->movimentacaoProduto($request->produto_id, $request->quantidade, $tipo, $codigo_transacao, $tipo_transacao, \Auth::user()->id, $request->produto_variacao_id, $request->local_id);

            __createLog($request->empresa_id, 'Estoque', 'cadastrar', $transacao->produto->nome . " - quantidade " . $request->quantidade);
            session()->flash("flash_success", "Estoque adicionado com sucesso!");
        } catch (\Exception $e) {
            // echo $e->getLine();
            // die;
            __createLog($request->empresa_id, 'Estoque', 'erro', $e->getMessage());
            session()->flash("flash_error", "Algo deu errado: " . $e->getMessage());
        }
        if ($request->input('redirect_to') === 'movimentacoes') {
            return redirect()->route('estoque.movimentacoes');
        }
        return redirect()->route('estoque.index');
    }

    public function ajuste(Request $request)
    {
        try {
            $request->validate([
                'produto_id' => 'required',
                'tipo' => 'required|in:entrada,saida',
                'quantidade' => 'required',
                'observacao' => 'required|string|min:3|max:255',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            session()->flash('flash_error', 'Informe o produto, o tipo, a quantidade e o motivo/observação (mínimo 3 caracteres).');
            return redirect()->back();
        }

        $produto_id = $request->produto_id;
        $quantidade = (float)__convert_value_bd($request->quantidade);
        $local_id = $request->local_id ?: $this->util->localAtual();
        $observacao = $request->observacao ? trim($request->observacao) : null;

        if ($quantidade <= 0) {
            session()->flash('flash_error', 'A quantidade deve ser maior que zero.');
            return redirect()->back();
        }

        $produto = Produto::findOrFail($produto_id);
        __validaObjetoEmpresa($produto);

        $tipoTransacao = in_array($request->tipo_transacao, ['alteracao_estoque', 'perda'], true)
            ? $request->tipo_transacao
            : 'alteracao_estoque';

        try {
            if ($request->tipo == 'entrada') {
                $this->util->incrementaEstoque($produto_id, $quantidade, null, $local_id);
                $tipo = 'incremento';
            } else {
                $estoque = Estoque::where('produto_id', $produto_id)
                ->where('local_id', $local_id)
                ->first();
                $disponivel = $estoque ? (float)$estoque->quantidade : 0;

                if ($quantidade > $disponivel) {
                    session()->flash('flash_error', 'Estoque insuficiente. Disponível: ' . number_format($disponivel, 3, ',', '.'));
                    return redirect()->back();
                }

                $this->util->reduzEstoque($produto_id, $quantidade, null, $local_id);
                $tipo = 'reducao';
            }

            $this->util->movimentacaoProduto(
                $produto_id,
                $quantidade,
                $tipo,
                0,
                $tipoTransacao,
                \Auth::user()->id,
                null,
                $local_id,
                null,
                $observacao
            );

            $acao = $request->tipo == 'entrada' ? 'Entrada' : 'Saída';
            __createLog($request->empresa_id, 'Estoque', 'cadastrar', $acao . " avulsa ({$tipoTransacao}) - " . $produto->nome . " - quantidade " . $quantidade);

            session()->flash('flash_success', 'Movimentação lançada com sucesso!');
        } catch (\Exception $e) {
            __createLog($request->empresa_id, 'Estoque', 'erro', $e->getMessage());
            session()->flash('flash_error', 'Algo deu errado: ' . $e->getMessage());
        }

        if ($request->input('redirect_to') === 'movimentacoes') {
            return redirect()->route('estoque.movimentacoes');
        }
        return redirect()->route('estoque.index');
    }

    /**
     * Estorna uma movimentação gerando um lançamento inverso (sem apagar o histórico).
     */
    public function estornarMovimentacao(Request $request, $id)
    {
        if (!\Auth::user()->can('estoque_edit') && !__isAdmin()) {
            session()->flash('flash_error', 'Você não tem permissão para estornar movimentações de estoque.');
            return redirect()->back();
        }

        $motivo = trim((string) $request->input('motivo', ''));
        if (mb_strlen($motivo) < 5) {
            session()->flash('flash_error', 'Informe o motivo do estorno (mínimo 5 caracteres).');
            return redirect()->back();
        }

        $mov = MovimentacaoProduto::with('produto')->findOrFail($id);
        if (!$mov->produto) {
            session()->flash('flash_error', 'Produto vinculado à movimentação não encontrado.');
            return redirect()->back();
        }
        __validaObjetoEmpresa($mov->produto);

        if ($mov->tipo_transacao === 'estorno') {
            session()->flash('flash_warning', 'Não é permitido estornar uma movimentação que já é um estorno.');
            return redirect()->back();
        }

        $jaEstornada = MovimentacaoProduto::where('estorno_de_id', $mov->id)->exists();
        if ($jaEstornada) {
            session()->flash('flash_warning', 'Esta movimentação já foi estornada anteriormente.');
            return redirect()->back();
        }

        $localId = $mov->local_id ?: $this->util->localAtual();
        $qtd = (float) $mov->quantidade;
        $tipoInverso = $mov->tipo === 'incremento' ? 'reducao' : 'incremento';
        $obsEstorno = mb_substr("Estorno mov. #{$mov->id}: {$motivo}", 0, 255);

        try {
            \Illuminate\Support\Facades\DB::transaction(function () use ($mov, $localId, $qtd, $tipoInverso, $obsEstorno) {
                if ($tipoInverso === 'incremento') {
                    $this->util->incrementaEstoque($mov->produto_id, $qtd, $mov->produto_variacao_id, $localId);
                } else {
                    $this->util->reduzEstoque($mov->produto_id, $qtd, $mov->produto_variacao_id, $localId);
                }

                $this->util->movimentacaoProduto(
                    $mov->produto_id,
                    $qtd,
                    $tipoInverso,
                    $mov->codigo_transacao ?: 0,
                    'estorno',
                    \Auth::user()->id,
                    $mov->produto_variacao_id,
                    $localId,
                    null,
                    $obsEstorno,
                    $mov->custo_unitario,
                    $mov->id
                );
            });

            __createLog($request->empresa_id, 'Estoque', 'editar', "Estorno da mov. #{$mov->id} ({$mov->produto->nome}) - qtd {$qtd} - motivo: {$motivo}");
            session()->flash('flash_success', "Movimentação #{$mov->id} estornada com sucesso! Um lançamento inverso foi registrado no Kardex.");
        } catch (\Exception $e) {
            __createLog($request->empresa_id, 'Estoque', 'erro', 'Erro ao estornar mov. #' . $mov->id . ': ' . $e->getMessage());
            session()->flash('flash_error', 'Erro ao estornar movimentação: ' . $e->getMessage());
        }

        return redirect()->back();
    }

    public function update(Request $request, $id){

        $item = Estoque::findOrFail($id);

        try{
            if(isset($request->local_id)){

                for($i=0; $i<sizeof($request->local_id); $i++){

                    $item = Estoque::findOrFail($request->local_id[$i]);

                    $diferenca = 0;
                    $tipo = 'incremento';

                    if($item->quantidade > $request->quantidade[$i]){
                        $diferenca = $item->quantidade - $request->quantidade[$i];
                        $tipo = 'reducao';
                    }else{
                        $diferenca = $request->quantidade[$i] - $item->quantidade;
                    }
                    $item->quantidade = $request->quantidade[$i];
                    $item->save();

                    $codigo_transacao = $item->id;
                    $tipo_transacao = 'alteracao_estoque';

                    $this->util->movimentacaoProduto($item->produto_id, $diferenca, $tipo, $codigo_transacao, $tipo_transacao, \Auth::user()->id, null, $item->local_id);

                    if(isset($request->novo_estoque)){

                        $firstLocation = Localizacao::where('empresa_id', $item->produto->empresa_id)->first();
                        ProdutoLocalizacao::updateOrCreate([
                            'produto_id' => $item->produto_id, 
                            'localizacao_id' => $firstLocation->id
                        ]);
                    }

                }
            }else{

                $diferenca = 0;
                $tipo = 'incremento';

                if($item->quantidade > $request->quantidade){
                    $diferenca = $item->quantidade - $request->quantidade;
                    $tipo = 'reducao';
                }else{
                    $diferenca = $request->quantidade - $item->quantidade;
                }
                $item->quantidade = $request->quantidade;
                $item->save();

                $codigo_transacao = $item->id;
                $tipo_transacao = 'alteracao_estoque';

                $this->util->movimentacaoProduto($item->produto_id, $diferenca, $tipo, $codigo_transacao, $tipo_transacao, \Auth::user()->id, null, $item->local_id);
            }
            __createLog($request->empresa_id, 'Estoque', 'editar', $item->produto->nome . " - quantidade " . $request->quantidade);
            session()->flash("flash_success", "Estoque alterado com sucesso!");
        }catch (\Exception $e) {
            // echo $e->getLine();
            // die;
            __createLog($request->empresa_id, 'Estoque', 'erro', $e->getMessage());
            session()->flash("flash_error", "Algo deu errado: " . $e->getMessage());
        }
        if ($request->input('redirect_to') === 'movimentacoes') {
            return redirect()->route('estoque.movimentacoes');
        }
        return redirect()->route('estoque.index');
    }
}
