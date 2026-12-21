<?php

namespace App\Http\Controllers;

use App\Models\Cidade;
use App\Models\Fornecedor;
use App\Models\Cliente;
use App\Models\ProdutoFornecedor;
use App\Models\Empresa;
use App\Models\ProdutoUnico;
use App\Models\FaturaNfe;
use App\Models\ItemNfe;
use App\Models\ProdutoLocalizacao;
use App\Models\NaturezaOperacao;
use Illuminate\Http\Request;
use App\Models\Nfe;
use App\Models\PedidoEcommerce;
use App\Models\ComissaoVenda;
use App\Models\Cotacao;
use App\Models\Reserva;
use App\Models\Produto;
use App\Models\ConfigGeral;
use App\Models\Inutilizacao;
use App\Models\Transportadora;
use App\Models\Funcionario;
use App\Models\MargemComissao;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\DB;
use Laravel\Ui\Presets\React;
use NFePHP\DA\NFe\Danfe;
use NFePHP\DA\NFe\DanfeSimples;
use NFePHP\DA\NFe\DanfeEtiqueta;
use App\Services\NFeService;
use NFePHP\DA\NFe\Daevento;
use App\Utils\EstoqueUtil;
use App\Models\ContaReceber;
use App\Models\ContaPagar;
use App\Models\NuvemShopPedido;
use App\Models\WoocommercePedido;
use App\Models\OrdemServico;
use App\Models\PedidoMercadoLivre;
use Dompdf\Dompdf;
use File;
use App\Models\Contigencia;

class NfeController extends Controller
{
    protected $util;

    public function __construct(EstoqueUtil $util)
    {
        $this->util = $util;

        if (!is_dir(public_path('xml_nfe'))) {
            mkdir(public_path('xml_nfe'), 0777, true);
        }
        if (!is_dir(public_path('xml_nfe_cancelada'))) {
            mkdir(public_path('xml_nfe_cancelada'), 0777, true);
        }
        if (!is_dir(public_path('xml_nfe_correcao'))) {
            mkdir(public_path('xml_nfe_correcao'), 0777, true);
        }
        if (!is_dir(public_path('danfe_temp'))) {
            mkdir(public_path('danfe_temp'), 0777, true);
        }

        if (!is_dir(public_path('danfe'))) {
            mkdir(public_path('danfe'), 0777, true);
        }

        // $this->middleware('permission:nfe_create', ['only' => ['create', 'store']]);
        $this->middleware('permission:nfe_edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:nfe_view', ['only' => ['show', 'index']]);
        $this->middleware('permission:nfe_delete', ['only' => ['destroy']]);
    }

    private function setNumeroSequencial(){
        $docs = Nfe::where('empresa_id', request()->empresa_id)
        ->where('numero_sequencial', null)
        ->get();

        $last = Nfe::where('empresa_id', request()->empresa_id)
        ->orderBy('numero_sequencial', 'desc')
        ->where('numero_sequencial', '>', 0)->first();
        $numero = $last != null ? $last->numero_sequencial : 0;
        $numero++;

        foreach($docs as $d){
            $d->numero_sequencial = $numero;
            $d->save();
            $numero++;
        }
    }

    private function getContigencia($empresa_id){
        $active = Contigencia::
        where('empresa_id', $empresa_id)
        ->where('status', 1)
        ->where('documento', 'NFe')
        ->first();
        return $active;
    }

    private function corrigeNumeros($empresa_id){
        $empresa = Empresa::findOrFail($empresa_id);
        if($empresa->ambiente == 1){
            $numero = $empresa->numero_ultima_nfe_producao;
        }else{
            $numero = $empresa->numero_ultima_nfe_homologacao;
        }
        
        if($numero){
            Nfe::where('estado', 'novo')
            ->where('empresa_id', $empresa_id)
            ->update(['numero' => $numero+1]);
        }
    }

    public function index(Request $request)
    {

        $locais = __getLocaisAtivoUsuario();
        $locais = $locais->pluck(['id']);

        $start_date = $request->get('start_date');
        $end_date = $request->get('end_date');
        $cliente_id = $request->get('cliente_id');
        $estado = $request->get('estado');
        $tpNF = $request->get('tpNF');
        $local_id = $request->get('local_id');

        $this->corrigeNumeros(request()->empresa_id);

        $this->setNumeroSequencial();
        if ($tpNF == "") {
            $tpNF = 1;
        }
        $data = Nfe::where('empresa_id', request()->empresa_id)->where('orcamento', 0)
        ->when(!empty($start_date), function ($query) use ($start_date) {
            return $query->whereDate('created_at', '>=', $start_date);
        })
        ->when(!empty($end_date), function ($query) use ($end_date) {
            return $query->whereDate('created_at', '<=', $end_date);
        })
        ->when(!empty($cliente_id), function ($query) use ($cliente_id) {
            return $query->where('cliente_id', $cliente_id);
        })
        ->when($estado != "", function ($query) use ($estado) {
            return $query->where('estado', $estado);
        })
        ->when($tpNF != "-", function ($query) use ($tpNF) {
            return $query->where('tpNF', $tpNF);
        })
        ->when($local_id, function ($query) use ($local_id) {
            return $query->where('local_id', $local_id);
        })
        ->when(!$local_id, function ($query) use ($locais) {
            return $query->whereIn('local_id', $locais);
        })
        ->orderBy('created_at', 'desc')
        ->paginate($request->get('per_page', env("PAGINACAO", 10)) ?: 10);

        $contigencia = $this->getContigencia($request->empresa_id);
        $cliente = null;
        if (!empty($cliente_id)) {
            $cliente = Cliente::find($cliente_id);
        }
        return view('nfe.index', compact('data', 'contigencia', 'cliente'));
    }

    public function create(Request $request)
    {
        if (!__isCaixaAberto()) {
            session()->flash("flash_warning", "Abrir caixa antes de continuar!");
            return redirect()->route('caixa.create');
        }
        $clientes = Cliente::where('empresa_id', request()->empresa_id)->count();
        if ($clientes == 0) {
            session()->flash("flash_warning", "Primeiro cadastre um cliente!");
            return redirect()->route('clientes.create');
        }
        $sizeProdutos = Produto::where('empresa_id', request()->empresa_id)->count();
        if ($sizeProdutos == 0) {
            session()->flash("flash_warning", "Primeiro cadastre um produto!");
            return redirect()->route('produtos.create');
        }
        $transportadoras = Transportadora::where('empresa_id', request()->empresa_id)->get();
        $cidades = Cidade::all();
        $naturezas = NaturezaOperacao::where('empresa_id', request()->empresa_id)->get();
        if (sizeof($naturezas) == 0) {
            session()->flash("flash_warning", "Primeiro cadastre um natureza de operação!");
            return redirect()->route('natureza-operacao.create');
        }
        $empresa = Empresa::findOrFail(request()->empresa_id);
        $caixa = __isCaixaAberto();
        $empresa = __objetoParaEmissao($empresa, $caixa->local_id);

        $numeroNfe = Nfe::lastNumero($empresa);

        $isOrcamento = 0;
        if(isset($request->orcamento)){
            $isOrcamento = 1;
        }

        $naturezaPadrao = NaturezaOperacao::where('empresa_id', request()->empresa_id)
        ->where('padrao', 1)->first();
        return view('nfe.create', 
            compact('transportadoras', 'cidades', 'naturezas', 'numeroNfe', 'empresa', 'caixa', 
                'isOrcamento', 'naturezaPadrao')
        );
    }

    public function edit($id)
    {
        $item = Nfe::findOrFail($id);
        __validaObjetoEmpresa($item);
        $transportadoras = Transportadora::where('empresa_id', request()->empresa_id)->get();
        $cidades = Cidade::all();
        $naturezas = NaturezaOperacao::where('empresa_id', request()->empresa_id)->get();
        $caixa = __isCaixaAberto();

        return view('nfe.edit', compact('item', 'transportadoras', 'cidades', 'naturezas', 'caixa'));
    }

    public function duplicar($id)
    {
        $item = Nfe::findOrFail($id);
        __validaObjetoEmpresa($item);
        $transportadoras = Transportadora::where('empresa_id', request()->empresa_id)->get();
        $cidades = Cidade::all();
        $naturezas = NaturezaOperacao::where('empresa_id', request()->empresa_id)->get();
        $caixa = __isCaixaAberto();

        return view('nfe.duplicar', compact('item', 'transportadoras', 'cidades', 'naturezas', 'caixa'));
    }

    public function imprimir($id)
    {
        $item = Nfe::findOrFail($id);
        __validaObjetoEmpresa($item);

        $empresa = $item->empresa;
        $xml = null;

        if (!empty($item->chave) && file_exists(public_path('xml_nfe/') . $item->chave . '.xml')) {
            $xml = file_get_contents(public_path('xml_nfe/') . $item->chave . '.xml');
        } elseif (!empty($item->chave_importada) && file_exists(public_path('xml_entrada/') . $item->chave_importada . '.xml')) {
            $xml = file_get_contents(public_path('xml_entrada/') . $item->chave_importada . '.xml');
        } elseif (!empty($item->chave_importada) && file_exists(public_path('xml_dfe/') . $item->chave_importada . '.xml')) {
            $xml = file_get_contents(public_path('xml_dfe/') . $item->chave_importada . '.xml');
        }

        if ($xml) {
            $danfe = new Danfe($xml);
            if($empresa && $empresa->logo){
                $logoPath = public_path('/uploads/logos/') . $empresa->logo;
                if(file_exists($logoPath)){
                    $logo = 'data://text/plain;base64,'. base64_encode(file_get_contents($logoPath));
                    $danfe->logoParameters($logo, 'L');
                }
            }
            $pdf = $danfe->render();
            header("Content-Disposition: ; filename=DANFE $item->numero.pdf");
            return response($pdf)
            ->header('Content-Type', 'application/pdf');
        } else {
            session()->flash("flash_error", "Arquivo não encontrado");
            return redirect()->back();
        }
    }

    public function downloadXml($id)
    {
        $item = Nfe::findOrFail($id);
        __validaObjetoEmpresa($item);

        if (!empty($item->chave_importada)) {
            if (file_exists(public_path('xml_entrada/') . $item->chave_importada . '.xml')) {
                return response()->download(public_path('xml_entrada/') . $item->chave_importada . '.xml');
            } elseif (file_exists(public_path('xml_dfe/') . $item->chave_importada . '.xml')) {
                return response()->download(public_path('xml_dfe/') . $item->chave_importada . '.xml');
            }
        }

        if($item->estado == 'aprovado'){
            if (file_exists(public_path('xml_nfe/') . $item->chave . '.xml')) {
                return response()->download(public_path('xml_nfe/') . $item->chave . '.xml');
            } else {
                session()->flash("flash_error", "Arquivo não encontrado");
                return redirect()->back();
            }
        }elseif($item->estado == 'cancelado'){
            if (file_exists(public_path('xml_nfe/') . $item->chave . '.xml')) {
                return response()->download(public_path('xml_nfe_cancelada/') . $item->chave . '.xml');
            } else {
                session()->flash("flash_error", "Arquivo não encontrado");
                return redirect()->back();
            }
        }else{
            session()->flash("flash_error", "Nada encontrado");
            return redirect()->back();
        }
    }

    public function danfeSimples($id)
    {
        $item = Nfe::findOrFail($id);
        __validaObjetoEmpresa($item);

        if (file_exists(public_path('xml_nfe/') . $item->chave . '.xml')) {
            $xml = file_get_contents(public_path('xml_nfe/') . $item->chave . '.xml');
            try {
                $danfe = new DanfeSimples($xml);
                $danfe->debugMode(false);
                $pdf = $danfe->render();
                return response($pdf)
                ->header('Content-Type', 'application/pdf');
            } catch (InvalidArgumentException $e) {
                echo "Ocorreu um erro durante o processamento :" . $e->getMessage();
            }
        } else {
            session()->flash("flash_error", "Arquivo não encontrado");
            return redirect()->back();
        }
    }

    public function danfeEtiqueta($id)
    {
        $item = Nfe::findOrFail($id);
        __validaObjetoEmpresa($item);

        if (file_exists(public_path('xml_nfe/') . $item->chave . '.xml')) {
            $xml = file_get_contents(public_path('xml_nfe/') . $item->chave . '.xml');
            try {
                $danfe = new DanfeEtiqueta($xml);
                $danfe->debugMode(false);
                $pdf = $danfe->render();
                return response($pdf)
                ->header('Content-Type', 'application/pdf');
            } catch (InvalidArgumentException $e) {
                echo "Ocorreu um erro durante o processamento :" . $e->getMessage();
            }
        } else {
            session()->flash("flash_error", "Arquivo não encontrado");
            return redirect()->back();
        }
    }

    public function imprimirCancela($id)
    {
        $item = Nfe::findOrFail($id);
        __validaObjetoEmpresa($item);

        $xml = file_get_contents(public_path('xml_nfe_cancelada/') . $item->chave . '.xml');
        $dadosEmitente = $this->getEmitente($item->empresa);

        $daevento = new Daevento($xml, $dadosEmitente);
        $daevento->debugMode(true);
        $pdf = $daevento->render();
        return response($pdf)
        ->header('Content-Type', 'application/pdf');
    }

    public function imprimirCorrecao($id)
    {
        $item = Nfe::findOrFail($id);
        __validaObjetoEmpresa($item);

        $xml = file_get_contents(public_path('xml_nfe_correcao/') . $item->chave . '.xml');
        $dadosEmitente = $this->getEmitente($item->empresa);
        $daevento = new Daevento($xml, $dadosEmitente);
        $daevento->debugMode(true);
        $pdf = $daevento->render();
        return response($pdf)
        ->header('Content-Type', 'application/pdf');
    }

    private function getEmitente($empresa)
    {
        return [
            'razao' => $empresa->nome,
            'logradouro' => $empresa->rua,
            'numero' => $empresa->numero,
            'complemento' => '',
            'bairro' => $empresa->bairro,
            'CEP' => preg_replace('/[^0-9]/', '', $empresa->cep),
            'municipio' => $empresa->cidade->nome,
            'UF' => $empresa->cidade->uf,
            'telefone' => $empresa->telefone,
            'email' => ''
        ];
    }

    private function validaCreditoCliente($request){
        if ($request->tpNF == 0) {
            return 0;
        }

        if(!isset($request->tipo_pagamento)){
            return 0;
        }
        $cliente = Cliente::findOrFail($request->cliente_id);
        $faturaPrazo = 0;
        $total = 0;
        if($request->tipo_pagamento){
            for ($i = 0; $i < sizeof($request->tipo_pagamento); $i++) {
                $vencimento = $request->data_vencimento[$i];
                $dataAtual = date('Y-m-d');
                if(strtotime($vencimento) > strtotime($dataAtual)){
                    $faturaPrazo = 1;
                    $total += __convert_value_bd($request->valor_fatura[$i]);
                }
            }
        }

        if($faturaPrazo == 0){
            return 0;
        }

        if($cliente->limite_credito == null || $cliente->limite_credito == 0){
            return "Cliente sem limite de crédito definido!";
        }

        $somaPendente = ContaReceber::where('cliente_id', $cliente->id)
        ->where('status', 0)->sum('valor_integral');
        $somaPendente += $total;
        if($somaPendente > $cliente->limite_credito){
            return "Limite de crédito do cliente ultrapassou em R$ " . __moeda($somaPendente-$cliente->limite_credito) . 
            " - Total de crédito definido para este cliente R$ " . __moeda($cliente->limite_credito);
        }
        return 0;
    }

    public function store(Request $request)
    {

        try {
            // Valida obrigatoriedade da forma de pagamento para NF-e normal de saída
            if (($request->orcamento == 0) && (!isset($request->is_compra)) && ($request->finNFe == 1 || !isset($request->finNFe))) {
                if (!$request->tipo_pagamento || empty($request->tipo_pagamento[0])) {
                    session()->flash("flash_error", "A forma de pagamento é obrigatória para emitir a NF-e!");
                    return redirect()->back()->withInput();
                }
            }

            $retornoCredito = $this->validaCreditoCliente($request);
            if($retornoCredito != 0){

                session()->flash("flash_error", $retornoCredito);
                return redirect()->back();
            }
            $nfe = DB::transaction(function () use ($request) {
                $cliente_id = isset($request->cliente_id) ? $request->cliente_id : null;
                $fornecedor_id = isset($request->fornecedor_id) ? $request->fornecedor_id : null;
                $empresa = Empresa::findOrFail($request->empresa_id);

                if (isset($request->cliente_id)) {
                    if ($request->cliente_id == null) {
                        $cliente_id = $this->cadastrarCliente($request);
                    } else {
                        $this->atualizaCliente($request);
                    }
                }
                if (isset($request->fornecedor_id)) {
                    if ($request->fornecedor_id == null) {
                        $fornecedor_id = $this->cadastrarFornecedor($request);
                    } else {
                        $this->atualizaFornecedor($request);
                    }
                }
                $transportadora_id = $request->transportadora_id;
                if ($request->transportadora_id == null) {
                    $transportadora_id = $this->cadastrarTransportadora($request);
                } else {
                    $this->atualizaTransportadora($request);
                }
                $config = Empresa::find($request->empresa_id);

                $tipoPagamento = $request->tipo_pagamento;

                $caixa = __isCaixaAberto();

                $local_id = $caixa->local_id;
                if(isset($request->local_id)){
                    $local_id = $request->local_id;
                }
                $totalCalculado = 0;
                if ($request->sub_total && is_array($request->sub_total)) {
                    foreach ($request->sub_total as $st) {
                        $totalCalculado += (float)__convert_value_bd($st);
                    }
                }
                $valorFrete = $request->valor_frete ? (float)__convert_value_bd($request->valor_frete) : 0;
                $desconto = $request->desconto ? (float)__convert_value_bd($request->desconto) : 0;
                $acrescimo = $request->acrescimo ? (float)__convert_value_bd($request->acrescimo) : 0;
                $totalFinal = $request->valor_total ? (float)__convert_value_bd($request->valor_total) : ($totalCalculado + $valorFrete + $acrescimo - $desconto);
                $valorProdutos = $request->valor_produtos ? (float)__convert_value_bd($request->valor_produtos) : $totalCalculado;

                if($caixa != null){
                    $empresa = __objetoParaEmissao($empresa, $local_id);
                }
                $request->merge([
                    'emissor_nome' => $config->nome,
                    'emissor_cpf_cnpj' => $config->cpf_cnpj,
                    'ambiente' => $config->ambiente,
                    'chave' => '',
                    'cliente_id' => $cliente_id,
                    'fornecedor_id' => $fornecedor_id,
                    'transportadora_id' => $transportadora_id,
                    'numero_serie' => $empresa->numero_serie_nfe ? $empresa->numero_serie_nfe : 0,
                    'numero' => $request->numero_nfe ? $request->numero_nfe : 0,
                    'estado' => 'novo',
                    'total' => $totalFinal,
                    'desconto' => $desconto,
                    'acrescimo' => $acrescimo,
                    'valor_produtos' => $valorProdutos,
                    'valor_frete' => $valorFrete,
                    'caixa_id' => $caixa ? $caixa->id : null,
                    'local_id' => $local_id,
                    // 'numero' => $request->numero ?? 0,
                    'tipo_pagamento' => $request->tipo_pagamento[0],
                    'user_id' => \Auth::user()->id,
                    'tpNF' => isset($request->is_compra) ? 0 : 1
                    // 'bandeira_cartao' => $request->bandeira_cartao ?? null,
                    // 'cnpj_cartao' => $request->cnpj_cartao ?? null,
                    // 'cAut_cartao' => $request->cAut_cartao ?? null
                ]);

                if($request->orcamento){
                    $request->merge([
                        'gerar_conta_receber' => 0,
                    ]);
                }

                $nfe = Nfe::create($request->all());

                $nfe->itens()->delete();
                $nfe->fatura()->delete();

                for ($i = 0; $i < sizeof($request->produto_id); $i++) {

                    // Ignora linhas em branco ou inválidas geradas por clonagem do formulário
                    if (empty($request->produto_id[$i]) || (int)$request->produto_id[$i] <= 0) continue;

                    $product = Produto::findOrFail($request->produto_id[$i]);
                    $variacao_id = isset($request->variacao_id[$i]) ? $request->variacao_id[$i] : null;
                    ItemNfe::create([
                        'nfe_id' => $nfe->id,
                        'produto_id' => (int)$request->produto_id[$i],
                        'quantidade' => __convert_value_bd($request->quantidade[$i]),
                        'valor_unitario' => __convert_value_bd($request->valor_unitario[$i]),
                        'sub_total' => __convert_value_bd($request->sub_total[$i]),
                        'perc_icms' => __convert_value_bd($request->perc_icms[$i]),
                        'perc_pis' => __convert_value_bd($request->perc_pis[$i]),
                        'perc_cofins' => __convert_value_bd($request->perc_cofins[$i]),
                        'perc_ipi' => __convert_value_bd($request->perc_ipi[$i]),
                        'perc_ibs' => __convert_value_bd($request->perc_ibs[$i]),
                        'perc_cbs' => __convert_value_bd($request->perc_cbs[$i]),
                        'cst_csosn' => $request->cst_csosn[$i],
                        'cst_pis' => $request->cst_pis[$i],
                        'cst_cofins' => $request->cst_cofins[$i],
                        'cst_ipi' => $request->cst_ipi[$i],
                        'perc_red_bc' => $request->perc_red_bc[$i] ? __convert_value_bd($request->perc_red_bc[$i]) : 0,
                        'cfop' => $request->cfop[$i],
                        'ncm' => $request->ncm[$i],
                        'codigo_beneficio_fiscal' => $request->codigo_beneficio_fiscal[$i],
                        'variacao_id' => $variacao_id,
                        'cEnq' => $product->cEnq,
                        'xPed' => $request->xPed[$i],
                        'nItemPed' => $request->nItemPed[$i],
                        'infAdProd' => $request->infAdProd[$i],
                    ]);
                    if (isset($request->is_compra)) {

                        $product->valor_compra = __convert_value_bd($request->valor_unitario[$i]);
                        $product->save();

                        ProdutoFornecedor::updateOrCreate([
                            'produto_id' => $product->id,
                            'fornecedor_id' => $fornecedor_id
                        ]);
                    }

                    if ($product->gerenciar_estoque && $request->orcamento == 0) {
                        if (isset($request->is_compra)) {

                            $this->util->incrementaEstoque($product->id, __convert_value_bd($request->quantidade[$i]), 
                                $variacao_id, $local_id);
                        } else {
                            $this->util->reduzEstoque($product->id, __convert_value_bd($request->quantidade[$i]), 
                                $variacao_id, $local_id);
                        }
                    }

                    if ($request->is_compra) {

                        $tipo = 'incremento';
                        $codigo_transacao = $nfe->id;
                        $tipo_transacao = 'compra';
                        $this->util->movimentacaoProduto($product->id, __convert_value_bd($request->quantidade[$i]), $tipo, $codigo_transacao, $tipo_transacao, \Auth::user()->id, $variacao_id, $local_id);
                    } else {
                        $tipo = 'reducao';
                        $codigo_transacao = $nfe->id;
                        $tipo_transacao = 'venda_nfe';
                        $this->util->movimentacaoProduto($product->id, __convert_value_bd($request->quantidade[$i]), $tipo, $codigo_transacao, $tipo_transacao, \Auth::user()->id, $variacao_id, $local_id);
                    }
                }


                if($request->tipo_pagamento){
                    if ($request->tipo_pagamento[0] != '') {
                        for ($i = 0; $i < sizeof($tipoPagamento); $i++) {
                            FaturaNfe::create([
                                'nfe_id' => $nfe->id,
                                'tipo_pagamento' => $tipoPagamento[$i],
                                'data_vencimento' => $request->data_vencimento[$i] ? $request->data_vencimento[$i] : date('Y-m-d'),
                                'valor' => __convert_value_bd($request->valor_fatura[$i])
                            ]);
                        }

                        if ($request->tpNF == 1) {
                            if ($request->gerar_conta_receber) {
                                for ($i = 0; $i < sizeof($tipoPagamento); $i++) {
                                    ContaReceber::create([
                                        'empresa_id' => $request->empresa_id,
                                        'nfe_id' => $nfe->id,
                                        'cliente_id' => $cliente_id,
                                        'valor_integral' => __convert_value_bd($request->valor_fatura[$i]),
                                        'tipo_pagamento' => $tipoPagamento[$i],
                                        'data_vencimento' => $request->data_vencimento[$i] ? $request->data_vencimento[$i] : date('Y-m-d'),
                                        'local_id' => $local_id,
                                    ]);
                                }
                            }
                        } else {
                            for ($i = 0; $i < sizeof($tipoPagamento); $i++) {
                                if ($request->gerar_conta_pagar) {
                                    ContaPagar::create([
                                        'empresa_id' => $request->empresa_id,
                                        'nfe_id' => $nfe->id,
                                        'fornecedor_id' => $fornecedor_id,
                                        'valor_integral' => __convert_value_bd($request->valor_fatura[$i]),
                                        'tipo_pagamento' => $tipoPagamento[$i],
                                        'data_vencimento' => $request->data_vencimento[$i] ? $request->data_vencimento[$i] : date('Y-m-d'),
                                        'local_id' => $local_id,
                                    ]);
                                }
                            }
                        }
                    }
                }

                if ($request->funcionario_id != null) {

                    $funcionario = Funcionario::findOrFail($request->funcionario_id);
                    $comissao = $funcionario->comissao;
                    $valorRetorno = $this->calcularComissaoVenda($nfe, $comissao, $request->empresa_id);

                    if($valorRetorno > 0){
                        ComissaoVenda::create([
                            'funcionario_id' => $request->funcionario_id,
                            'nfce_id' => null,
                            'nfe_id' => $nfe->id,
                            'tabela' => 'nfe',
                            'valor' => $valorRetorno,
                            'valor_venda' => __convert_value_bd($request->valor_total),
                            'status' => 0,
                            'empresa_id' => $request->empresa_id
                        ]);
                    }
                }

                // dd($request->all());
                if ($request->ordem_servico_id) {
                    $ordem = OrdemServico::findOrFail($request->ordem_servico_id);
                    $ordem->nfe_id = $nfe->id;
                    $ordem->save();
                }

                if ($request->pedido_ecommerce_id) {
                    $pedido = PedidoEcommerce::findOrFail($request->pedido_ecommerce_id);
                    $pedido->nfe_id = $nfe->id;
                    $pedido->estado = 'finalizado';
                    $pedido->save();
                }
                if ($request->pedido_mercado_livre_id) {
                    $pedido = PedidoMercadoLivre::findOrFail($request->pedido_mercado_livre_id);
                    $pedido->nfe_id = $nfe->id;
                    $pedido->save();
                }
                if ($request->pedido_nuvem_shop_id) {
                    $pedido = NuvemShopPedido::findOrFail($request->pedido_nuvem_shop_id);
                    $pedido->nfe_id = $nfe->id;
                    $pedido->save();
                }
                if ($request->cotacao_id) {
                    $cotacao = Cotacao::findOrFail($request->cotacao_id);
                    $cotacao->nfe_id = $nfe->id;
                    $cotacao->escolhida = 1;
                    $cotacao->estado = 'aprovada';
                    $cotacao->save();
                }
                if ($request->reserva_id) {
                    $reserva = Reserva::findOrFail($request->reserva_id);
                    $reserva->nfe_id = $nfe->id;

                    $reserva->save();
                }

                if ($request->pedido_woocommerce_id) {
                    $pedido = WoocommercePedido::findOrFail($request->pedido_woocommerce_id);
                    $pedido->nfe_id = $nfe->id;
                    $pedido->save();
                }

                return $nfe;
            });
session()->flash("flash_success", "Venda cadastrada!");
} catch (\Exception $e) {
    // echo $e->getMessage() . '<br>' . $e->getLine();
    // die;
    if ($request->orcamento == 1) {
        __createLog(request()->empresa_id, 'Orçamento', 'erro', $e->getMessage());
    }else if (isset($request->is_compra)) {
        __createLog(request()->empresa_id, 'Compra', 'erro', $e->getMessage());
    }else{
        __createLog(request()->empresa_id, 'Venda', 'erro', $e->getMessage());
    }
    session()->flash("flash_error", 'Algo deu errado: '. $e->getMessage());
    return redirect()->back();
}

if ($request->orcamento == 1) {
    $clienteInfo = ($nfe->cliente ? $nfe->cliente->info : 'Cliente');
    $descricaoLog = $clienteInfo . " R$ " . __moeda($nfe->total);
    __createLog($request->empresa_id, 'Orçamento', 'cadastrar', $descricaoLog);
    session()->flash("flash_success", "Orçamento cadastrado!");
    return redirect()->route('orcamentos.index');
}
if (isset($request->is_compra)) {
    $fornInfo = ($nfe->fornecedor ? $nfe->fornecedor->info : 'Fornecedor');
    $descricaoLog = $fornInfo . " R$ " . __moeda($nfe->total);
    __createLog($request->empresa_id, 'Compra', 'cadastrar', $descricaoLog);
    session()->flash("flash_success", "Compra cadastrada!");
    if($nfe){
        if ($nfe->isItemValidade()) {
            return redirect()->route('compras.info-validade', $nfe->id);
        }

        foreach($nfe->itens as $i){
            if($i->produto && $i->produto->tipo_unico){
                return redirect()->route('compras.set-codigo-unico', $nfe->id);
            }
        }
    }
    return redirect()->route('compras.index');
} else {
    $clienteInfo = ($nfe->cliente ? $nfe->cliente->info : 'Cliente');
    $descricaoLog = $clienteInfo . " R$ " . __moeda($nfe->total);
    __createLog($request->empresa_id, 'Venda', 'cadastrar', $descricaoLog);

    foreach($nfe->itens as $i){
        if($i->produto && $i->produto->tipo_unico){
            return redirect()->route('nfe.set-codigo-unico', $nfe->id);
        }
    }
    return redirect()->route('nfe.index');
}
}

private function calcularComissaoVenda($nfce, $comissao, $empresa_id)
{
    $valorRetorno = 0;
    $config = ConfigGeral::where('empresa_id', request()->empresa_id)->first();

    $tipoComissao = 'percentual_vendedor';
    if($config != null && $config->tipo_comissao == 'percentual_margem'){
        $tipoComissao = 'percentual_margem';
    }
    if($tipoComissao == 'percentual_vendedor'){
        $valorRetorno = ($nfce->total * $comissao) / 100;
    }else{
        foreach ($nfce->itens as $i) {

            $percentualLucro = ((($i->produto->valor_compra-$i->valor_unitario)/$i->produto->valor_compra)*100)*-1;
            $margens = MargemComissao::where('empresa_id', request()->empresa_id)->get();
            $margemComissao = null;
            $dif = 0;
            $difAnterior = 100;
            foreach($margens as $m){
                $margem = $m->margem;
                if($percentualLucro >= $margem){
                    $dif = $percentualLucro - $margem;
                    if($dif < $difAnterior){
                        $margemComissao = $m;
                        $difAnterior = $dif;
                    }
                }
            }
            if($margemComissao){
                $valorRetorno += ($i->sub_total * $margemComissao->percentual) / 100;
            }
        }
    }
    return $valorRetorno;
}

private function cadastrarCliente($request)
{
    $cliente = Cliente::create([
        'empresa_id' => $request->empresa_id,
        'razao_social' => $request->cliente_nome,
        'nome_fantasia' => $request->nome_fantasia ?? '',
        'cpf_cnpj' => $request->cliente_cpf_cnpj,
        'ie' => $request->ie,
        'contribuinte' => $request->contribuinte,
        'consumidor_final' => $request->consumidor_final,
        'email' => $request->email ?? '',
        'telefone' => $request->telefone ?? '',
        'cidade_id' => $request->cliente_cidade,
        'rua' => $request->cliente_rua,
        'cep' => $request->cep,
        'numero' => $request->cliente_numero,
        'bairro' => $request->cliente_bairro,
        'complemento' => $request->complemento
    ]);
    return $cliente->id;
}

private function atualizaCliente($request)
{
    $cliente = Cliente::findOrFail($request->cliente_id);
    $dados = [
        'razao_social' => $request->cliente_nome,
        'nome_fantasia' => $request->nome_fantasia ?? '',
        'cpf_cnpj' => $request->cliente_cpf_cnpj,
        'ie' => $request->ie,
        'contribuinte' => $request->contribuinte,
        'consumidor_final' => $request->consumidor_final,
        'email' => $request->email ?? '',
        'telefone' => $request->telefone ?? '',
        'rua' => $request->cliente_rua,
        'cep' => $request->cep,
        'numero' => $request->cliente_numero,
        'bairro' => $request->cliente_bairro,
        'complemento' => $request->complemento
    ];
    if (!empty($request->cliente_cidade)) {
        $dados['cidade_id'] = $request->cliente_cidade;
    }
    $cliente->update($dados);
    return $cliente->id;
}

private function cadastrarFornecedor($request)
{
    $fornecedor = Fornecedor::create([
        'empresa_id' => $request->empresa_id,
        'razao_social' => $request->fornecedor_nome,
        'nome_fantasia' => $request->nome_fantasia ?? '',
        'cpf_cnpj' => $request->fornecedor_cpf_cnpj,
        'ie' => $request->ie,
        'contribuinte' => $request->contribuinte,
        'consumidor_final' => $request->consumidor_final,
        'email' => $request->email ?? '',
        'telefone' => $request->telefone ?? '',
        'cidade_id' => $request->fornecedor_cidade,
        'rua' => $request->fornecedor_rua,
        'cep' => $request->cep,
        'numero' => $request->fornecedor_numero,
        'bairro' => $request->fornecedor_bairro,
        'complemento' => $request->complemento
    ]);
    return $fornecedor->id;
}

private function atualizaFornecedor($request)
{
    $fornecedor = Fornecedor::findOrFail($request->fornecedor_id);
    $dados = [
        'razao_social' => $request->fornecedor_nome,
        'nome_fantasia' => $request->nome_fantasia ?? '',
        'cpf_cnpj' => $request->fornecedor_cpf_cnpj,
        'ie' => $request->ie,
        'contribuinte' => $request->contribuinte,
        'consumidor_final' => $request->consumidor_final,
        'email' => $request->email ?? '',
        'telefone' => $request->telefone ?? '',
        'rua' => $request->fornecedor_rua,
        'cep' => $request->cep,
        'numero' => $request->fornecedor_numero,
        'bairro' => $request->fornecedor_bairro,
        'complemento' => $request->complemento
    ];
    if (!empty($request->fornecedor_cidade)) {
        $dados['cidade_id'] = $request->fornecedor_cidade;
    }
    $fornecedor->update($dados);
    return $fornecedor->id;
}

private function cadastrarTransportadora($request)
{
    if ($request->razao_social_transp) {
        $transportadora = Transportadora::create([
            'empresa_id' => $request->empresa_id,
            'razao_social' => $request->razao_social_transp,
            'nome_fantasia' => $request->nome_fantasia_transp ?? '',
            'cpf_cnpj' => $request->cpf_cnpj_transp,
            'ie' => $request->ie_transp,
            'antt' => $request->antt,
            'email' => $request->email_transp,
            'cidade_id' => $request->cidade_transp,
            'telefone' => $request->telefone_transp,
            'rua' => $request->rua_transp,
            'cep' => $request->cep_transp,
            'numero' => $request->numero_transp,
            'bairro' => $request->bairro_transp,
            'complemento' => $request->complemento_transp
        ]);
        return $transportadora->id;
    }
    return null;
}

private function atualizaTransportadora($request)
{
    if ($request->razao_social_transp) {
        $transportadora = Transportadora::findOrFail($request->transportadora_id);
        $transportadora->update([
            'empresa_id' => $request->empresa_id,
            'razao_social' => $request->razao_social_transp,
            'nome_fantasia' => $request->nome_fantasia_transp ?? '',
            'cpf_cnpj' => $request->cpf_cnpj_transp,
            'ie' => $request->ie_transp,
            'antt' => $request->antt,
            'email' => $request->email,
            'telefone' => $request->telefone,
            'cidade_id' => $request->cidade_transp,
            'rua' => $request->rua_transp,
            'cep' => $request->cep_transp,
            'numero' => $request->numero_transp,
            'bairro' => $request->bairro_transp,
            'complemento' => $request->complemento_transp
        ]);
        return $transportadora->id;
    }
    return null;
}

public function update(Request $request, $id)
{
        // dd($request);
    try {
        $item = Nfe::findOrFail($id);

        // Valida obrigatoriedade da forma de pagamento para NF-e normal de saída
        if (($item->orcamento == 0) && (!isset($request->is_compra)) && ($item->finNFe == 1)) {
            if (!$request->tipo_pagamento || empty($request->tipo_pagamento[0])) {
                session()->flash("flash_error", "A forma de pagamento é obrigatória para emitir a NF-e!");
                return redirect()->back()->withInput();
            }
        }

        DB::transaction(function () use ($request, $id, $item) {

            $cliente_id = isset($request->cliente_id) ? $request->cliente_id : $item->cliente_id;
            $fornecedor_id = isset($request->fornecedor_id) ? $request->fornecedor_id : $item->fornecedor_id;

            if (isset($request->cliente_id)) {
                if ($request->cliente_id == null) {
                    $cliente_id = $this->cadastrarCliente($request);
                } else {
                    $this->atualizaCliente($request);
                }
            }
            if (isset($request->fornecedor_id)) {
                if ($request->fornecedor_id == null) {
                    $fornecedor_id = $this->cadastrarFornecedor($request);
                } else {
                    $this->atualizaFornecedor($request);
                }
            }

            $transportadora_id = $request->transportadora_id;
            if ($request->transportadora_id == null) {
                $transportadora_id = $this->cadastrarTransportadora($request);
            } else {
                $this->atualizaTransportadora($request);
            }
            $config = Empresa::find($request->empresa_id);
            $tipoPagamento = $request->tipo_pagamento;
            
            $request->merge([
                'emissor_nome' => $config->nome,
                'emissor_cpf_cnpj' => $config->cpf_cnpj,
                'ambiente' => $config->ambiente,
                'chave' => '',
                'cliente_id' => $cliente_id,
                'fornecedor_id' => $fornecedor_id,
                'transportadora_id' => $transportadora_id,
                'numero' => $request->numero_nfe ? $request->numero_nfe : 0,
                'total' => __convert_value_bd($request->valor_total),
                'desconto' => __convert_value_bd($request->desconto),
                'acrescimo' => __convert_value_bd($request->acrescimo),
                'valor_produtos' => __convert_value_bd($request->valor_produtos ?? $request->valor_total) ?? 0,
                'valor_frete' => $request->valor_frete ? __convert_value_bd($request->valor_frete) : 0,
                'tipo_pagamento' => $request->tipo_pagamento[0],
            ]);

            $item->fill($request->all())->save();

            foreach($item->itens as $x){
                $product = $x->produto;
                if ($product && $product->gerenciar_estoque && $item->orcamento == 0) {
                    if (isset($request->is_compra)) {
                        $this->util->reduzEstoque($product->id, $x->quantidade, $x->variacao_id, $item->local_id);
                        $tipoRev = 'reducao';
                    } else {
                        $this->util->incrementaEstoque($product->id, $x->quantidade, $x->variacao_id, $item->local_id);
                        $tipoRev = 'incremento';
                    }
                    $this->util->movimentacaoProduto(
                        $product->id,
                        $x->quantidade,
                        $tipoRev,
                        $item->id,
                        'estorno',
                        \Auth::id(),
                        $x->variacao_id,
                        $item->local_id,
                        null,
                        'Estorno por edição da NF-e #' . $item->id
                    );
                }
            }

            $item->itens()->delete();
            $item->fatura()->delete();

            for ($i = 0; $i < sizeof($request->produto_id); $i++) {
                // Ignora linhas em branco ou inválidas geradas por clonagem do formulário
                if (empty($request->produto_id[$i]) || (int)$request->produto_id[$i] <= 0) continue;

                $product = Produto::findOrFail($request->produto_id[$i]);
                $variacao_id = isset($request->variacao_id[$i]) ? $request->variacao_id[$i] : null;

                ItemNfe::create([
                    'nfe_id' => $item->id,
                    'produto_id' => (int)$request->produto_id[$i],
                    'quantidade' => __convert_value_bd($request->quantidade[$i]),
                    'valor_unitario' => __convert_value_bd($request->valor_unitario[$i]),
                    'sub_total' => __convert_value_bd($request->sub_total[$i]),
                    'perc_icms' => __convert_value_bd($request->perc_icms[$i]),
                    'perc_pis' => __convert_value_bd($request->perc_pis[$i]),
                    'perc_cofins' => __convert_value_bd($request->perc_cofins[$i]),
                    'perc_ipi' => __convert_value_bd($request->perc_ipi[$i]),
                    'perc_ibs' => __convert_value_bd($request->perc_ibs[$i]),
                    'perc_cbs' => __convert_value_bd($request->perc_cbs[$i]),
                    'cst_csosn' => $request->cst_csosn[$i],
                    'cst_pis' => $request->cst_pis[$i],
                    'cst_cofins' => $request->cst_cofins[$i],
                    'cst_ipi' => $request->cst_ipi[$i],
                    'perc_red_bc' => $request->perc_red_bc[$i] ? __convert_value_bd($request->perc_red_bc[$i]) : 0,
                    'cfop' => $request->cfop[$i],
                    'ncm' => $request->ncm[$i],
                    'codigo_beneficio_fiscal' => $request->codigo_beneficio_fiscal[$i],
                    'variacao_id' => $variacao_id,
                    'xPed' => $request->xPed[$i],
                    'nItemPed' => $request->nItemPed[$i],
                    'infAdProd' => $request->infAdProd[$i],
                ]);

                if ($product->gerenciar_estoque && $item->orcamento == 0) {
                    $qtdNova = __convert_value_bd($request->quantidade[$i]);
                    if (isset($request->is_compra)) {
                        $this->util->incrementaEstoque($product->id, $qtdNova, $variacao_id, $item->local_id);
                        $tipoNovo = 'incremento';
                        $origemNova = 'compra';
                    } else {
                        $this->util->reduzEstoque($product->id, $qtdNova, $variacao_id, $item->local_id);
                        $tipoNovo = 'reducao';
                        $origemNova = 'venda_nfe';
                    }
                    $this->util->movimentacaoProduto(
                        $product->id,
                        $qtdNova,
                        $tipoNovo,
                        $item->id,
                        $origemNova,
                        \Auth::id(),
                        $variacao_id,
                        $item->local_id,
                        null,
                        'Edição da NF-e #' . $item->id
                    );
                }
            }

            ContaReceber::where('nfe_id', $item->id)->delete();
            ContaPagar::where('nfe_id', $item->id)->delete();
            FaturaNfe::where('nfe_id', $item->id)->delete();

            if ($request->tpNF == 1) {

                if ($request->gerar_conta_receber) {
                    for ($i = 0; $i < sizeof($tipoPagamento); $i++) {
                        if(isset($request->valor_fatura[$i])){
                            ContaReceber::create([
                                'empresa_id' => $request->empresa_id,
                                'nfe_id' => $item->id,
                                'cliente_id' => $request->cliente_id,
                                'valor_integral' => __convert_value_bd($request->valor_fatura[$i]),
                                'tipo_pagamento' => $request->tipo_pagamento[$i],
                                'data_vencimento' => $request->data_vencimento[$i],
                                'local_id' => $item->local_id
                            ]);
                        }
                    }
                }
            } else {
                if ($request->gerar_conta_pagar) {
                    ContaPagar::create([
                        'empresa_id' => $request->empresa_id,
                        'nfe_id' => $item->id,
                        'fornecedor_id' => $request->fornecedor_id,
                        'valor_integral' => __convert_value_bd($request->valor_fatura[$i]),
                        'tipo_pagamento' => $request->tipo_pagamento[$i],
                        'data_vencimento' => $request->data_vencimento[$i],
                        'local_id' => $item->local_id
                    ]);
                }
            }

            if ($request->tipo_pagamento) {
                for ($i = 0; $i < sizeof($tipoPagamento); $i++) {
                    $d = FaturaNfe::create([
                        'nfe_id' => $item->id,
                        'tipo_pagamento' => $tipoPagamento[$i],
                        'data_vencimento' => $request->data_vencimento[$i],
                        'valor' => __convert_value_bd($request->valor_fatura[$i])
                    ]);
                }
            }

            if ($request->funcionario_id != null) {

                $comissao = ComissaoVenda::where('empresa_id', $item->empresa_id)
                ->where('nfe_id', $item->id)->first();

                if($comissao){
                    $comissao->delete();
                }

                $funcionario = Funcionario::findOrFail($request->funcionario_id);
                $comissao = $funcionario->comissao;
                $valorRetorno = $this->calcularComissaoVenda($item, $comissao, $request->empresa_id);

                if($valorRetorno > 0){
                    ComissaoVenda::create([
                        'funcionario_id' => $request->funcionario_id,
                        'nfce_id' => null,
                        'nfe_id' => $item->id,
                        'tabela' => 'nfe',
                        'valor' => $valorRetorno,
                        'valor_venda' => __convert_value_bd($request->valor_total),
                        'status' => 0,
                        'empresa_id' => $request->empresa_id
                    ]);
                }
            }

        });
session()->flash("flash_success", "Venda alterada com sucesso!");
} catch (\Exception $e) {
    // echo $e->getMessage() . '<br>' . $e->getLine();
    // die;
    $item = Nfe::findOrFail($id);
    if ($item->orcamento == 1) {
        __createLog(request()->empresa_id, 'Orçamento', 'erro', $e->getMessage());
    }else if ($item->tpNF == 0) {
        __createLog(request()->empresa_id, 'Compra', 'erro', $e->getMessage());
    }else{
        __createLog(request()->empresa_id, 'Venda', 'erro', $e->getMessage());
    }
    session()->flash("flash_error", 'Algo deu errado: ' . $e->getMessage());
}

$item = Nfe::findOrFail($id);

if ($item->orcamento == 1) {
    $clienteInfo = ($item->cliente ? $item->cliente->info : 'Cliente');
    $descricaoLog = $clienteInfo . " R$ " . __moeda($item->total);
    __createLog($request->empresa_id, 'Orçamento', 'editar', $descricaoLog);
    session()->flash("flash_success", "Orçamento atualizado!");
    return redirect()->route('orcamentos.index');
}
if (isset($request->is_compra)) {
    $fornInfo = ($item->fornecedor ? $item->fornecedor->info : 'Fornecedor');
    $descricaoLog = $fornInfo . " R$ " . __moeda($item->total);
    __createLog($request->empresa_id, 'Compra', 'editar', $descricaoLog);
    session()->flash("flash_success", "Compra atualizada!");
    return redirect()->route('compras.index');
} else {
    $clienteInfo = ($item->cliente ? $item->cliente->info : 'Cliente');
    $descricaoLog = $clienteInfo . " R$ " . __moeda($item->total);
    __createLog($request->empresa_id, 'Venda', 'editar', $descricaoLog);

    return redirect()->route('nfe.index');
}
}


public function destroy($id)
{
    $item = Nfe::findOrFail($id);
    __validaObjetoEmpresa($item);

    try {

        if ($item->estado !== 'cancelado' && (int)$item->orcamento === 0) {
            $this->util->estornarEstoqueDocumento(
                $item->load('itens.produto'),
                'nfe',
                \Auth::id(),
                'Exclusão da NF-e #' . $item->id
            );
        }

        $comissao = ComissaoVenda::where('empresa_id', $item->empresa_id)
        ->where('nfe_id', $item->id)->first();

        if($comissao){
            $comissao->delete();
        }

        $item->itens()->delete();
        $item->fatura()->delete();
        ProdutoUnico::where('nfe_id', $id)->delete();
        $item->delete();

        if($item->orcamento == 1){
            $clienteInfo = ($item->cliente ? $item->cliente->info : 'Cliente');
            $descricaoLog = $clienteInfo . " R$ " . __moeda($item->total);
            __createLog(request()->empresa_id, 'Orçamento', 'excluir', $descricaoLog);
            session()->flash("flash_success", "Orçamento removido!");
        }else if($item->tpNF == 0){
            $fornInfo = ($item->fornecedor ? $item->fornecedor->info : 'Fornecedor');
            $descricaoLog = $fornInfo . " R$ " . __moeda($item->total);
            __createLog(request()->empresa_id, 'Compra', 'excluir', $descricaoLog);
            session()->flash("flash_success", "Compra removida!");
        }else{
            $clienteInfo = ($item->cliente ? $item->cliente->info : 'Cliente');
            $descricaoLog = $clienteInfo . " R$ " . __moeda($item->total);
            __createLog(request()->empresa_id, 'Venda', 'excluir', $descricaoLog);
            session()->flash("flash_success", "Venda removida!");
        }
    } catch (\Exception $e) {
        // echo $e->getLine();
        // die;
        if ($item->orcamento == 1) {
            __createLog(request()->empresa_id, 'Orçamento', 'erro', $e->getMessage());
        }else if ($item->tpNF == 0) {
            __createLog(request()->empresa_id, 'Compra', 'erro', $e->getMessage());
        }else{
            __createLog(request()->empresa_id, 'Venda', 'erro', $e->getMessage());
        }
        session()->flash("flash_error", 'Algo deu errado: '. $e->getMessage());
    }
    return redirect()->back();
}    public function xmlTemp($id)
    {
        $item = Nfe::findOrFail($id);

        if ($item->natureza == null) {
            session()->flash("flash_error", "Natureza de Operação não definida para esta NFe. Edite a NFe e selecione a Natureza de Operação antes de gerar o XML.");
            return redirect()->route('nfe.show', $id);
        }

        $empresa = $item->empresa;
        $empresa = __objetoParaEmissao($empresa, $item->local_id);

        if ($empresa->arquivo == null) {
            session()->flash("flash_error", "Certificado não encontrado para este emitente");
            return redirect()->route('config.index');
        }

    $nfe_service = new NFeService([
        "atualizacao" => date('Y-m-d h:i:s'),
        "tpAmb" => (int)$empresa->ambiente,
        "razaosocial" => $empresa->nome,
        "siglaUF" => $empresa->cidade->uf,
        "cnpj" => preg_replace('/[^0-9]/', '', $empresa->cpf_cnpj),
        "schemes" => "PL_010",
        "versao" => "4.00",
    ], $empresa);

    $doc = $nfe_service->gerarXml($item);

    if (!isset($doc['erros_xml'])) {
        $xml = $doc['xml'];

        return response($xml)
        ->header('Content-Type', 'application/xml');
    } else {
        return response()->json($doc['erros_xml'], 401);
    }
}    public function danfeTemporaria($id)
    {
        $item = Nfe::findOrFail($id);
        __validaObjetoEmpresa($item);

        if ($item->natureza == null) {
            session()->flash("flash_error", "Natureza de Operação não definida para esta NFe. Edite a NFe e selecione a Natureza de Operação antes de gerar o DANFE.");
            return redirect()->route('nfe.show', $id);
        }

        $empresa = $item->empresa;
        $empresa = __objetoParaEmissao($empresa, $item->local_id);
        
        if ($empresa->arquivo == null) {
            session()->flash("flash_error", "Certificado não encontrado para este emitente");
            return redirect()->route('config.index');
        }

    $nfe_service = new NFeService([
        "atualizacao" => date('Y-m-d h:i:s'),
        "tpAmb" => (int)$empresa->ambiente,
        "razaosocial" => $empresa->nome,
        "siglaUF" => $empresa->cidade->uf,
        "cnpj" => preg_replace('/[^0-9]/', '', $empresa->cpf_cnpj),
        "schemes" => "PL_009_V4",
        "versao" => "4.00",
    ], $empresa);

    $doc = $nfe_service->gerarXml($item);

    if (!isset($doc['erros_xml'])) {
        $xml = $doc['xml'];
        
        $xmlTemp = simplexml_load_string($xml);

        $itensComErro = "";
        $regime = $empresa->tributacao;
        foreach ($xmlTemp->infNFe->det as $item) {
            if (isset($item->imposto->ICMS)) {
                $icms = (array_values((array)$item->imposto->ICMS));
                if(sizeof($icms) == 0){
                    $itensComErro .= " Produto " . $item->prod->xProd . " não formando a TAG ICMS, confira se o CST do item corresponde a tributação, regime configurado: $regime";
                }
            }
        }

        if($itensComErro){
            session()->flash("flash_error", $itensComErro);
            return redirect()->back();
        }

        $danfe = new Danfe($xml);
        if($empresa->logo){
            $logoPath = public_path('/uploads/logos/') . $empresa->logo;
            if(file_exists($logoPath)){
                $logo = 'data://text/plain;base64,'. base64_encode(file_get_contents($logoPath));
                $danfe->logoParameters($logo, 'L');
            }
        }
        $pdf = $danfe->render();
        return response($pdf)
        ->header('Content-Type', 'application/pdf');
    } else {
        return response()->json($doc['erros_xml'], 401);
    }
}

public function inutilizar(Request $request)
{
    $start_date = $request->get('start_date');
    $end_date = $request->get('end_date');
    $query = Inutilizacao::where('empresa_id', request()->empresa_id)
        ->where('modelo', '55');

    $stats = [
        'total'     => (clone $query)->count(),
        'aprovados' => (clone $query)->where('estado', 'aprovado')->count(),
        'rejeitados'=> (clone $query)->where('estado', 'rejeitado')->count(),
        'novos'     => (clone $query)->where('estado', 'novo')->count(),
    ];

    $data = $query->orderBy('id', 'desc')
    ->when(!empty($start_date), function ($query) use ($start_date) {
        return $query->whereDate('created_at', '>=', $start_date);
    })
    ->when(!empty($end_date), function ($query) use ($end_date) {
        return $query->whereDate('created_at', '<=', $end_date);
    })
    ->get();
    $modelo = '55';
    return view('inutilizacao.index', compact('data', 'modelo', 'stats'));
}

public function inutilStore(Request $request)
{
    $request->merge([
        'estado' => 'novo',
        'modelo' => '55'
    ]);
    try {

        Inutilizacao::create($request->all());
        session()->flash("flash_success", "Inutilização criada!");
    } catch (\Exception $e) {
        echo $e->getMessage() . '<br>' . $e->getLine();
        die;
        session()->flash("flash_error", 'Algo deu errado: '. $e->getMessage());
    }
    return redirect()->back();
}

public function inutilDestroy($id)
{
    $item = Inutilizacao::findOrFail($id);
    try {
        $item->delete();
        session()->flash("flash_success", "Inutilização removida!");
    } catch (\Exception $e) {
        session()->flash("flash_error", 'Algo deu errado: '. $e->getMessage());
    }
    return redirect()->back();
}

public function alterarEstado($id)
{
    $item = Nfe::findOrFail($id);
    $tipo = request()->tipo;

    return view('nfe.estado_fiscal', compact('item', 'tipo'));
}

public function storeEstado(Request $request, $id)
{
    $item = Nfe::findOrFail($id);
    try {
        $item->estado = $request->estado_emissao;
        if ($request->hasFile('file')) {
            $xml = simplexml_load_file($request->file);
            $chave = substr($xml->NFe->infNFe->attributes()->Id, 3, 44);
            $file = $request->file;
            $file->move(public_path('xml_nfe/'), $chave . '.xml');
            $item->chave = $chave;
            $item->data_emissao = date('Y-m-d H:i:s');
            $item->numero = (int)$xml->NFe->infNFe->ide->nNF;
        }
        $item->save();
        session()->flash("flash_success", "Estado alterado");
    } catch (\Exception $e) {
        session()->flash("flash_error", "Algo deu errado: " . $e->getMessage());
    }
    if($request->tipo == 'devolucao'){
        return redirect()->route('devolucao.index');
    }
    return redirect()->route('nfe.index');
}    public function imprimirVenda($id)
    {
        $item = Nfe::findOrFail($id);
        __validaObjetoEmpresa($item);
        $config = Empresa::where('id', $item->empresa_id)->first();

        $p = view('nfe.imprimir', compact('config', 'item'))->render();

        $domPdf = new Dompdf(["enable_remote" => true]);
        $domPdf->loadHtml($p);
        $domPdf->setPaper("A4");
        $domPdf->render();

        $nomeArquivo = $item->tpNF == 1 ? 'Orçamento de Venda' : 'Orçamento de Compra';
        return response($domPdf->output())
        ->header('Content-Type', 'application/pdf')
        ->header('Content-Disposition', 'inline; filename="' . $nomeArquivo . '.pdf"');
    }

public function show($id)
{
    $data = Nfe::findOrFail($id);
    __validaObjetoEmpresa($data);
    return view('nfe.show', compact('data'));
}

public function importZip(){

    $zip_loaded = extension_loaded('zip') ? true : false;
    if ($zip_loaded === false) {
        session()->flash('flash_error', "Por favor instale/habilite o PHP zip para importar");
        return redirect()->back();
    }
    return view('nfe.import_zip');
}

public function importZipStore(Request $request){
    if ($request->hasFile('file')) {

        if (!is_dir(public_path('extract'))) {
            mkdir(public_path('extract'), 0777, true);
        }

        $zip = new \ZipArchive();
        $zip->open($request->file);
        $destino = public_path('extract');

        $this->clearFolder($destino);

        if($zip->extractTo($destino) == TRUE){

            $data = $this->preparaXmls($destino);

            if(sizeof($data) == 0){
                session()->flash('flash_error', "Algo errado com o arquivo!");
                return redirect()->back();
            }

            return view('nfe.import_zip_view', compact('data'));

        }else {
            session()->flash('flash_error', "Erro ao desconpactar arquivo");
            return redirect()->back();
        }
        $zip->close();
    }else{
        session()->flash('flash_error', 'Nenhum arquivo selecionado!');
        return redirect()->back();
    }
}

private function clearFolder($destino){
    $files = glob($destino."/*");
    foreach($files as $file){ 
        if(is_file($file)) unlink($file); 
    }
}

private function preparaXmls($destino){
    $files = glob($destino."/*");
    $data = [];
    foreach($files as $file){
        if(is_file($file)){
            try{
                $xml = simplexml_load_file($file);

                $cliente = $this->getCliente($xml);

                $produtos = $this->getProdutos($xml);
                $fatura = $this->getFatura($xml);

                if($produtos != null){
                    $item = [
                        'data' => (string)$xml->NFe->infNFe->ide->dhEmi,
                        'serie' => (string)$xml->NFe->infNFe->ide->serie,
                        'chave' => substr($xml->NFe->infNFe->attributes()->Id, 3, 44),
                        'valor_total' => (float)$xml->NFe->infNFe->total->ICMSTot->vProd,
                        'numero_nfe' => (int)$xml->NFe->infNFe->ide->nNF,
                        'desconto' => (float)$xml->NFe->infNFe->total->ICMSTot->vDesc,
                        'cliente' => $cliente,
                        'produtos' => $produtos,
                        'fatura' => $fatura,
                        'file' => $file,
                        'natureza' => (string)$xml->NFe->infNFe->ide->natOp[0],
                        'observacao' => (string)$xml->NFe->infNFe->infAdic ? $xml->NFe->infNFe->infAdic->infCpl[0] : '',
                        'tipo_pagamento' => (string)$xml->NFe->infNFe->pag->detPag->tPag,
                        'finNFe' => (string)$xml->NFe->infNFe->ide->finNFe,
                        'data_emissao'
                    ];
                    array_push($data, $item);
                    // dd($item);
                }
            }catch(\Exception $e){

            }
        }
    }

    return $data;
}

private function getCliente($xml){

    if(!isset($xml->NFe->infNFe->dest->enderDest->cMun)){ 
        return null;
    }
    $cidade = Cidade::where('codigo', $xml->NFe->infNFe->dest->enderDest->cMun)->first();

    $dadosCliente = [
        'cpf_cnpj' => isset($xml->NFe->infNFe->dest->CNPJ) ? (string)$xml->NFe->infNFe->dest->CNPJ : (string)$xml->NFe->infNFe->dest->CPF,
        'razao_social' => (string)$xml->NFe->infNFe->dest->xNome,               
        'nome_fantasia' => (string)$xml->NFe->infNFe->dest->xFant,
        'rua' => (string)$xml->NFe->infNFe->dest->enderDest->xLgr,
        'numero' => (string)$xml->NFe->infNFe->dest->enderDest->nro,
        'bairro' => (string)$xml->NFe->infNFe->dest->enderDest->xBairro,
        'cep' => (string)$xml->NFe->infNFe->dest->enderDest->CEP,
        'telefone' => (string)$xml->NFe->infNFe->dest->enderDest->fone,
        'ie_rg' => (string)$xml->NFe->infNFe->dest->IE,
        'cidade_id' => $cidade->id,
        'cidade_info' => "$cidade->nome ($cidade->uf)",
        'consumidor_final' => (string)$xml->NFe->infNFe->dest->IE ? 1 : 0,
        'status' => 1,
        'contribuinte' => 1,
        'empresa_id' => request()->empresa_id
    ];
    return $dadosCliente;
}

private function getProdutos($xml){
    $itens = [];
    try{

        foreach($xml->NFe->infNFe->det as $item) {

            $produto = Produto::verificaCadastrado(
                $item->prod->cEAN,
                $item->prod->xProd,
                $item->prod->cProd,
                request()->empresa_id
            );

            $trib = Produto::getTrib($item->imposto);
            // dd($trib);
            $cfops = $this->getCfpos((string)$item->prod->CFOP);
            $item = [
                'codigo' => (string)$item->prod->cProd,
                'nome' => (string)$item->prod->xProd,
                'ncm' => (string)$item->prod->NCM,
                'cfop' => (string)$item->prod->CFOP,
                'cfop_estadual' => $cfops['cfop_estadual'],
                'cfop_outro_estado' => $cfops['cfop_outro_estado'],
                'cfop_entrada_estadual' => $cfops['cfop_entrada_estadual'],
                'cfop_entrada_outro_estado' => $cfops['cfop_entrada_outro_estado'],
                'unidade' => (string)$item->prod->uCom,
                'valor_unitario' => (float)$item->prod->vUnCom,
                'sub_total' => (float)$item->prod->vProd,
                'quantidade' => (float)$item->prod->qCom,
                'codigo_barras' => (string)$item->prod->cEAN == 'SEM GTIN' ? '' : (string)$item->prod->cEAN,
                'produto_id' => $produto ? $produto->id : 0,
                'cest' => (string)$item->prod->CEST ? (string)$item->prod->CEST : '',
                'empresa_id' => request()->empresa_id,

                'cst_csosn' => $trib['cst_csosn'],
                'cst_ipi' => $trib['cst_ipi'],
                'cst_pis' => $trib['cst_pis'],
                'cst_cofins' => $trib['cst_cofins'],

                'perc_icms' => $trib['pICMS'],
                'perc_pis' => $trib['pPIS'],
                'perc_cofins' => $trib['pCOFINS'],
                'perc_ipi' => $trib['pIPI'],
                'perc_red_bc' => $trib['pRedBC'],
                'origem' => $trib['orig'],
                'cEnq' => '999'

            ];
            array_push($itens, $item);

        }
        return $itens;
    }catch(\Exception $e){
        return null;
    }
}

private function getFatura($xml){
    $fatura = [];

    try{
        if (!empty($xml->NFe->infNFe->cobr->dup))
        {
            foreach($xml->NFe->infNFe->cobr->dup as $dup) {
                $titulo = $dup->nDup;
                $vencimento = $dup->dVenc;

                $vlr_parcela = number_format((double) $dup->vDup, 2, ".", ""); 

                $parcela = [
                    'numero' => (int)$titulo,
                    'vencimento' => (string)$dup->dVenc,
                    'valor_parcela' => $vlr_parcela,
                    'rand' => rand(0, 10000)
                ];
                array_push($fatura, $parcela);
            }
        }else{

            $vencimento = explode('-', substr($xml->NFe->infNFe->ide->dhEmi[0], 0,10));

            $parcela = [
                'numero' => 1,
                'vencimento' => substr($xml->NFe->infNFe->ide->dhEmi[0], 0,10),
                'valor_parcela' => (float)$xml->NFe->infNFe->pag->detPag->vPag[0],
                'rand' => rand(0, 10000)
            ];
            array_push($fatura, $parcela);
        }
    }catch(\Exception $e){

    }

    return $fatura;
}

private function getCfpos($cfop){

    $n = substr($cfop, 1, 4);
    return [
        'cfop_estadual' => '5'.$n,
        'cfop_outro_estado' => '6'.$n,
        'cfop_entrada_estadual' => '1'.$n,
        'cfop_entrada_outro_estado' => '2'.$n,
    ];
}

public function importZipStoreFiles(Request $request){
    try{

        $cont = DB::transaction(function () use ($request) {
            $selecionados = [];
            for($i=0; $i<sizeof($request->file_id); $i++){
                $selecionados[] = $request->file_id[$i];
            }
            $cont = 0;
            for($i=0; $i<sizeof($request->data); $i++){
                $data = json_decode($request->data[$i]);
                if(in_array($data->chave, $selecionados)){

                    $cliente = $this->insereCliente($data->cliente);
                    $produtos = $this->insereProdutos($data->produtos, $request->local_id);

                    $nfe = $this->salvarVenda($data, $cliente, $request->local_id);
                    if($nfe != 0){
                        File::copy($data->file, public_path("xml_nfe/").$data->chave.".xml");
                        $cont++;
                    }
                }
            }
            return $cont;
        });
        session()->flash("flash_success", 'Total de vendas salvas: ' . $cont);
        return redirect()->route('nfe.index');
    }catch(\Exception $e){
        // echo $e->getLine();
        // die;
        session()->flash("flash_error", 'Algo deu errado: '. $e->getMessage());
        return redirect()->route('nfe.index');
    }
}

private function salvarVenda($venda, $cliente, $local_id){
    $natureza = $this->insereNatureza($venda->natureza);
    $empresa = Empresa::findOrFail($cliente->empresa_id);
    $empresa = __objetoParaEmissao($empresa, $local_id);

    $dataVenda = [
        'cliente_id' => $cliente->id,
        'estado' => 'aprovado',
        'empresa_id' => $cliente->empresa_id,
        'numero' => $venda->numero_nfe,
        'natureza_id' => $natureza->id,
        'chave' => $venda->chave,
        'emissor_nome' => $empresa->nome,
        'emissor_cpf_cnpj' => $empresa->cpf_cnpj,
        'numero_serie' => $venda->serie,
        'total' => $venda->valor_total,
        'desconto' => $venda->desconto,
        'tipo_pagamento' => $venda->tipo_pagamento,
        'observacao' => $venda->observacao,
        'tpNF' => 1,
        'finNFe' => $venda->finNFe,
        'local_id' => $local_id,
    ];

    $nfe = Nfe::where('empresa_id', $cliente->empresa_id)
    ->where('chave', $venda->chave)->first();
    if($nfe == null){
        $nfe = Nfe::create($dataVenda);

        $nfe->data_emissao = $venda->data;
        $nfe->created_at = $venda->data;
        $nfe->save();
    }else{

        $nfe->data_emissao = $venda->data;
        $nfe->created_at = $venda->data;
        $nfe->save();
        return 0;
    }

    $nfe->data_emissao = $venda->data;
    $nfe->save();
    foreach($venda->produtos as $i){
        $p = Produto::where('empresa_id', $cliente->empresa_id)
        ->where('nome', $i->nome)->first();
        if($p != null){
            $ncm = $i->ncm;
            $mask = '####.##.##';
            if(!str_contains($ncm, ".")){
                $ncm = __mask($ncm, $mask);
            }

            ItemNfe::create([
                'nfe_id' => $nfe->id,
                'produto_id' => $p->id,
                'quantidade' => $i->quantidade,
                'valor_unitario' => $i->valor_unitario,
                'sub_total' => $i->sub_total,
                'perc_icms' => $i->perc_icms,
                'perc_pis' => $i->perc_pis,
                'perc_cofins' => $i->perc_pis,
                'perc_ipi' => $i->perc_pis,
                'cst_csosn' => $i->perc_pis,
                'cst_pis' => $i->perc_pis,
                'cst_cofins' => $i->perc_pis,
                'cst_ipi' => $i->perc_pis,
                'perc_red_bc' => $i->perc_pis,
                'cfop' => $i->cfop,
                'ncm' => $ncm,
                'cEnq' => $i->cEnq,
                'origem' => $i->origem,
                'cest' => $i->cest

            ]);
        }
    }

    foreach($venda->fatura as $f){
        FaturaNfe::create([
            'nfe_id' => $nfe->id,
            'tipo_pagamento' => $venda->tipo_pagamento,
            'data_vencimento' => $f->vencimento,
            'valor' => __convert_value_bd($f->valor_parcela)
        ]);

        if(strtotime($f->vencimento) >= strtotime(date('Y-m-d'))){
            ContaReceber::create([
                'empresa_id' => $nfe->empresa_id,
                'nfe_id' => $nfe->id,
                'cliente_id' => $cliente->id,
                'valor_integral' => __convert_value_bd($f->valor_parcela),
                'tipo_pagamento' => $venda->tipo_pagamento,
                'data_vencimento' => $f->vencimento,
                'local_id' => $local_id,
            ]);
        }
    }

    return 1;

}

private function insereNatureza($descricao){
    $natureza = NaturezaOperacao::where('descricao', $descricao)
    ->where('empresa_id', request()->empresa_id)
    ->first();

    if($natureza != null) return $natureza;

    $data = [
        'descricao' => $descricao,
        'empresa_id' => request()->empresa_id,
    ];
    return NaturezaOperacao::create($data);
}

private function insereCliente($data){

    if(!isset($data->cpf_cnpj)) return null;
    $cpf_cnpj = $data->cpf_cnpj;

    $mask = '##.###.###/####-##';

    if(strlen($cpf_cnpj) == 11){
        $mask = '###.###.###.##';
    }

    if(!str_contains($cpf_cnpj, ".")){
        $cpf_cnpj = __mask($cpf_cnpj, $mask);
    }

    $data->cpf_cnpj = $cpf_cnpj;

    $cliente = Cliente::where('cpf_cnpj', $cpf_cnpj)->where('empresa_id', request()->empresa_id)
    ->first();

    if($cliente != null) return $cliente;

    return Cliente::create((array)$data);

}

private function insereProdutos($data, $local_id){
    $produtos = [];
    foreach($data as $item){
        $produto = Produto::where('empresa_id', request()->empresa_id)
        ->where('nome', $item->nome)->first();

        if($produto == null){

            $ncm = $item->ncm;
            $mask = '####.##.##';
            if(!str_contains($ncm, ".")){
                $item->ncm = __mask($ncm, $mask);
            }
            
            $p = Produto::create((array)$item);
            ProdutoLocalizacao::updateOrCreate([
                'produto_id' => $p->id, 
                'localizacao_id' => $local_id
            ]);
            array_push($produtos, $p);
        }else{
            array_push($produtos, $produto);
        }

    }
    return $produtos;
}

public function setCodigoUnico($id)
{
    $item = Nfe::findOrFail($id);
    __validaObjetoEmpresa($item);

    $produtos = [];
    foreach ($item->itens as $i) {
        if ($i->produto->tipo_unico) {
            for ($x=0; $x<$i->quantidade; $x++) {
                array_push($produtos, $i);
            }
        }
    }
    return view('nfe.set_codigo_unico', compact('produtos', 'item'));
}

public function setarCodigoUnico(Request $request)
{   
    $nfe = Nfe::findOrFail($request->nfe_id);
    for ($i = 0; $i < sizeof($request->codigo); $i++) {
        $item = ProdutoUnico::findOrFail($request->codigo[$i]);
        $item->em_estoque = 0;
        $item->save();
        ProdutoUnico::create([
            'nfe_id' => $request->nfe_id,
            'nfce_id' => null,
            'produto_id' => $item->produto_id,
            'codigo' => $item->codigo,
            'observacao' => $request->observacao[$i] ?? '',
            'tipo' => 'saida',
            'em_estoque' => 0
        ]);
    }

    session()->flash('flash_success', 'Dados definidos com sucesso!');
    return redirect()->route('nfe.index');
}

    public function atualizarValorCompra(Request $request)
    {
        try {
            $empresa_id = request()->empresa_id ?: (\Illuminate\Support\Facades\Auth::user() && \Illuminate\Support\Facades\Auth::user()->empresa ? \Illuminate\Support\Facades\Auth::user()->empresa->empresa_id : null);

            $produto = Produto::when($empresa_id, function ($q) use ($empresa_id) {
                return $q->where('empresa_id', $empresa_id);
            })->findOrFail($request->produto_id);

            $valorStr = (string) $request->valor_compra;
            $valorStr = str_replace(['R$', ' '], '', $valorStr);
            if (strpos($valorStr, ',') !== false) {
                $valorStr = str_replace('.', '', $valorStr);
                $valorStr = str_replace(',', '.', $valorStr);
            }
            $valor = (float) $valorStr;

            $produto->valor_compra = $valor;
            $produto->save();

            if ($request->item_id) {
                $item = ItemNfe::find($request->item_id);
                if ($item && \Illuminate\Support\Facades\Schema::hasColumn('item_nves', 'valor_custo')) {
                    $item->valor_custo = $valor;
                    $item->save();
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Valor de compra atualizado com sucesso!',
                'valor' => $valor,
                'valor_formatado' => number_format($valor, 2, ',', '.')
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erro ao atualizar valor de compra: ' . $e->getMessage()
            ], 500);
        }
    }

}

