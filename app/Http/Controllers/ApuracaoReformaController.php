<?php

namespace App\Http\Controllers;

use App\Models\Empresa;
use App\Models\ItemNfce;
use App\Models\ItemNfe;
use App\Models\Produto;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ApuracaoReformaController extends Controller
{
    private function resolveEmpresa(Request $request): ?Empresa
    {
        if (function_exists('__isContador') && __isContador()) {
            $empresaId = Auth::user()->empresa->empresa->empresa_selecionada ?? null;
            return $empresaId ? Empresa::find($empresaId) : null;
        }

        $empresaId = $request->empresa_id ?? (Auth::user()->empresa->empresa_id ?? null);
        return $empresaId ? Empresa::find($empresaId) : null;
    }

    public function index(Request $request)
    {
        $empresa = $this->resolveEmpresa($request);

        if (!$empresa) {
            session()->flash('flash_warning', 'Selecione uma empresa antes de acessar a Apuração da Reforma Tributária.');
            return redirect()->back();
        }

        $startDate = $request->get('start_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::now()->endOfMonth()->format('Y-m-d'));

        $temDireitoCredito = $empresa->temDireitoCreditoIbsCbs();

        // 1. Débitos NF-e (Saídas aprovadas, exceto devoluções finNFe=4)
        $debitosNfe = DB::table('item_nves')
            ->join('nves', 'nves.id', '=', 'item_nves.nfe_id')
            ->where('nves.empresa_id', $empresa->id)
            ->where('nves.tpNF', 1)
            ->where('nves.estado', 'aprovado')
            ->where(function ($q) {
                $q->whereNull('nves.finNFe')->orWhere('nves.finNFe', '!=', 4);
            })
            ->whereBetween(DB::raw('DATE(COALESCE(nves.data_emissao, nves.created_at))'), [$startDate, $endDate])
            ->selectRaw('
                COUNT(DISTINCT nves.id) as qtd_notas,
                COALESCE(SUM(item_nves.vbc_ibscbs), 0) as vbc,
                COALESCE(SUM(item_nves.valor_ibs), 0) as valor_ibs,
                COALESCE(SUM(item_nves.valor_cbs), 0) as valor_cbs,
                COALESCE(SUM(item_nves.valor_is), 0) as valor_is
            ')
            ->first();

        // 2. Débitos NFC-e (Aprovadas)
        $debitosNfce = DB::table('item_nfces')
            ->join('nfces', 'nfces.id', '=', 'item_nfces.nfce_id')
            ->where('nfces.empresa_id', $empresa->id)
            ->where('nfces.estado', 'aprovado')
            ->whereBetween(DB::raw('DATE(COALESCE(nfces.data_emissao, nfces.created_at))'), [$startDate, $endDate])
            ->selectRaw('
                COUNT(DISTINCT nfces.id) as qtd_notas,
                COALESCE(SUM(item_nfces.vbc_ibscbs), 0) as vbc,
                COALESCE(SUM(item_nfces.valor_ibs), 0) as valor_ibs,
                COALESCE(SUM(item_nfces.valor_cbs), 0) as valor_cbs,
                COALESCE(SUM(item_nfces.valor_is), 0) as valor_is
            ')
            ->first();

        // 3. Estorno por Devoluções (finNFe = 4, aprovadas)
        $devolucoes = DB::table('item_nves')
            ->join('nves', 'nves.id', '=', 'item_nves.nfe_id')
            ->where('nves.empresa_id', $empresa->id)
            ->where('nves.estado', 'aprovado')
            ->where('nves.finNFe', 4)
            ->whereBetween(DB::raw('DATE(COALESCE(nves.data_emissao, nves.created_at))'), [$startDate, $endDate])
            ->selectRaw('
                COUNT(DISTINCT nves.id) as qtd_notas,
                COALESCE(SUM(item_nves.valor_ibs), 0) as valor_ibs,
                COALESCE(SUM(item_nves.valor_cbs), 0) as valor_cbs,
                COALESCE(SUM(item_nves.valor_is), 0) as valor_is
            ')
            ->first();

        // 4. Créditos de Compras / Entradas (tpNF = 0, não canceladas, gera_credito_ibscbs = 1)
        $creditosCompras = DB::table('item_nves')
            ->join('nves', 'nves.id', '=', 'item_nves.nfe_id')
            ->where('nves.empresa_id', $empresa->id)
            ->where('nves.tpNF', 0)
            ->where('nves.estado', '!=', 'cancelado')
            ->where(function ($q) {
                $q->where('nves.estado', 'aprovado')
                    ->orWhere(function ($sub) {
                        $sub->whereNotNull('nves.chave_importada')->where('nves.chave_importada', '!=', '');
                    });
            })
            ->where('item_nves.gera_credito_ibscbs', 1)
            ->whereBetween(DB::raw('DATE(COALESCE(nves.data_emissao, nves.created_at))'), [$startDate, $endDate])
            ->selectRaw('
                COUNT(DISTINCT nves.id) as qtd_notas,
                COALESCE(SUM(item_nves.vbc_ibscbs), 0) as vbc,
                COALESCE(SUM(item_nves.valor_ibs), 0) as valor_ibs,
                COALESCE(SUM(item_nves.valor_cbs), 0) as valor_cbs
            ')
            ->first();

        $totalDebitoIbs = (float) $debitosNfe->valor_ibs + (float) $debitosNfce->valor_ibs;
        $totalDebitoCbs = (float) $debitosNfe->valor_cbs + (float) $debitosNfce->valor_cbs;
        $totalDebitoIs = (float) $debitosNfe->valor_is + (float) $debitosNfce->valor_is;

        $estornoIbs = (float) $devolucoes->valor_ibs;
        $estornoCbs = (float) $devolucoes->valor_cbs;
        $estornoIs = (float) $devolucoes->valor_is;

        $creditoBrutoIbs = (float) $creditosCompras->valor_ibs;
        $creditoBrutoCbs = (float) $creditosCompras->valor_cbs;

        $creditoAproveitavelIbs = $temDireitoCredito ? $creditoBrutoIbs : 0.0;
        $creditoAproveitavelCbs = $temDireitoCredito ? $creditoBrutoCbs : 0.0;

        $saldoIbs = round($totalDebitoIbs - $estornoIbs - $creditoAproveitavelIbs, 2);
        $saldoCbs = round($totalDebitoCbs - $estornoCbs - $creditoAproveitavelCbs, 2);
        $saldoIs = round(max(0, $totalDebitoIs - $estornoIs), 2);

        // 5. Comparativo por Fase (2026 Teste vs 2027+ Efetivo)
        $comparativoAnos = DB::table('item_nves')
            ->join('nves', 'nves.id', '=', 'item_nves.nfe_id')
            ->where('nves.empresa_id', $empresa->id)
            ->where('nves.tpNF', 1)
            ->where('nves.estado', 'aprovado')
            ->whereIn(DB::raw('YEAR(COALESCE(nves.data_emissao, nves.created_at))'), [2026, 2027, 2028])
            ->groupBy(DB::raw('YEAR(COALESCE(nves.data_emissao, nves.created_at))'))
            ->selectRaw('
                YEAR(COALESCE(nves.data_emissao, nves.created_at)) as ano,
                COUNT(DISTINCT nves.id) as qtd_nfe,
                COALESCE(SUM(item_nves.valor_ibs), 0) as ibs,
                COALESCE(SUM(item_nves.valor_cbs), 0) as cbs,
                COALESCE(SUM(item_nves.valor_is), 0) as is_val
            ')
            ->get()
            ->keyBy('ano');

        $comparativoNfce = DB::table('item_nfces')
            ->join('nfces', 'nfces.id', '=', 'item_nfces.nfce_id')
            ->where('nfces.empresa_id', $empresa->id)
            ->where('nfces.estado', 'aprovado')
            ->whereIn(DB::raw('YEAR(COALESCE(nfces.data_emissao, nfces.created_at))'), [2026, 2027, 2028])
            ->groupBy(DB::raw('YEAR(COALESCE(nfces.data_emissao, nfces.created_at))'))
            ->selectRaw('
                YEAR(COALESCE(nfces.data_emissao, nfces.created_at)) as ano,
                COUNT(DISTINCT nfces.id) as qtd_nfce,
                COALESCE(SUM(item_nfces.valor_ibs), 0) as ibs,
                COALESCE(SUM(item_nfces.valor_cbs), 0) as cbs,
                COALESCE(SUM(item_nfces.valor_is), 0) as is_val
            ')
            ->get()
            ->keyBy('ano');

        $resumoAnual = [];
        foreach ([2026, 2027, 2028] as $ano) {
            $n = $comparativoAnos->get($ano);
            $c = $comparativoNfce->get($ano);
            $resumoAnual[$ano] = [
                'ano' => $ano,
                'fase' => $ano == 2026 ? 'Fase Teste (Compensável PIS/COFINS)' : 'Cobrança Efetiva (Transição LC 214/2025)',
                'docs' => (int) ($n->qtd_nfe ?? 0) + (int) ($c->qtd_nfce ?? 0),
                'ibs' => round((float) ($n->ibs ?? 0) + (float) ($c->ibs ?? 0), 2),
                'cbs' => round((float) ($n->cbs ?? 0) + (float) ($c->cbs ?? 0), 2),
                'is' => round((float) ($n->is_val ?? 0) + (float) ($c->is_val ?? 0), 2),
            ];
        }

        // 6. Auditoria Cadastral de Produtos da Empresa
        $totalProdutos = Produto::where('empresa_id', $empresa->id)->count();
        $semNcm = Produto::where('empresa_id', $empresa->id)
            ->where(function ($q) {
                $q->whereNull('ncm')->orWhereRaw("REPLACE(TRIM(ncm), '.', '') = ''")->orWhereRaw("CHAR_LENGTH(REPLACE(TRIM(ncm), '.', '')) < 8");
            })->count();
        $semCstIbsCbs = Produto::where('empresa_id', $empresa->id)
            ->where(function ($q) {
                $q->whereNull('cst_ibscbs')->orWhere('cst_ibscbs', '');
            })->count();
        $semClassTrib = Produto::where('empresa_id', $empresa->id)
            ->where(function ($q) {
                $q->whereNull('c_class_trib')->orWhere('c_class_trib', '');
            })->count();
        $comIs = Produto::where('empresa_id', $empresa->id)->where('incide_is', 1)->count();

        $auditoria = [
            'total_produtos' => $totalProdutos,
            'sem_ncm' => $semNcm,
            'sem_cst_ibscbs' => $semCstIbsCbs,
            'sem_c_class_trib' => $semClassTrib,
            'com_is' => $comIs,
            'prontos_pct' => $totalProdutos > 0
                ? round((($totalProdutos - max($semNcm, $semCstIbsCbs, $semClassTrib)) / $totalProdutos) * 100, 1)
                : 100,
        ];

        $produtosPendentes = Produto::where('empresa_id', $empresa->id)
            ->where(function ($q) {
                $q->whereNull('ncm')
                    ->orWhereRaw("CHAR_LENGTH(REPLACE(TRIM(ncm), '.', '')) < 8")
                    ->orWhereNull('cst_ibscbs')
                    ->orWhere('cst_ibscbs', '')
                    ->orWhereNull('c_class_trib')
                    ->orWhere('c_class_trib', '');
            })
            ->select('id', 'nome', 'ncm', 'cst_ibscbs', 'c_class_trib', 'incide_is', 'perc_is')
            ->limit(50)
            ->get();

        return view('contador.apuracao_reforma.index', compact(
            'empresa',
            'startDate',
            'endDate',
            'temDireitoCredito',
            'debitosNfe',
            'debitosNfce',
            'devolucoes',
            'creditosCompras',
            'totalDebitoIbs',
            'totalDebitoCbs',
            'totalDebitoIs',
            'estornoIbs',
            'estornoCbs',
            'estornoIs',
            'creditoBrutoIbs',
            'creditoBrutoCbs',
            'creditoAproveitavelIbs',
            'creditoAproveitavelCbs',
            'saldoIbs',
            'saldoCbs',
            'saldoIs',
            'resumoAnual',
            'auditoria',
            'produtosPendentes'
        ));
    }
}

