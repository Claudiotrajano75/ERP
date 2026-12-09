<?php

namespace App\Http\Controllers;

use App\Models\ReformaTributariaVigencia;
use Illuminate\Http\Request;

class ReformaTributariaVigenciaController extends Controller
{
    public function index()
    {
        $vigencias = ReformaTributariaVigencia::orderBy('data_inicio', 'asc')->get();

        return view('contador.reforma_vigencias.index', compact('vigencias'));
    }

    public function edit($id)
    {
        $item = ReformaTributariaVigencia::findOrFail($id);

        return view('contador.reforma_vigencias.edit', compact('item'));
    }

    public function update(Request $request, $id)
    {
        $item = ReformaTributariaVigencia::findOrFail($id);

        $request->validate([
            'descricao' => 'required|string|max:120',
            'data_inicio' => 'required|date',
            'data_fim' => 'nullable|date|after_or_equal:data_inicio',
            'aliquota_ibs_uf' => 'required',
            'aliquota_ibs_mun' => 'required',
            'aliquota_cbs' => 'required',
            'data_inicio_crt_simples_mei' => 'nullable|date',
        ]);

        try {
            $item->update([
                'descricao' => $request->descricao,
                'data_inicio' => $request->data_inicio,
                'data_fim' => $request->data_fim ?: null,
                'aliquota_ibs_uf' => $this->parseDecimal($request->aliquota_ibs_uf),
                'aliquota_ibs_mun' => $this->parseDecimal($request->aliquota_ibs_mun),
                'aliquota_cbs' => $this->parseDecimal($request->aliquota_cbs),
                'extinguir_pis_cofins' => $request->boolean('extinguir_pis_cofins'),
                'zerar_ipi_exceto_zfm' => $request->boolean('zerar_ipi_exceto_zfm'),
                'exigir_crt_simples_mei' => $request->boolean('exigir_crt_simples_mei'),
                'data_inicio_crt_simples_mei' => $request->data_inicio_crt_simples_mei ?: null,
                'ativo' => $request->boolean('ativo'),
            ]);

            session()->flash('flash_success', "Vigência {$item->ano} atualizada com sucesso!");
        } catch (\Exception $e) {
            session()->flash('flash_error', 'Erro ao atualizar vigência: ' . $e->getMessage());
        }

        return redirect()->route('contador-reforma-vigencias.index');
    }

    public function create()
    {
        return view('contador.reforma_vigencias.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'ano' => 'required|integer|min:2026|max:2050',
            'descricao' => 'required|string|max:120',
            'data_inicio' => 'required|date',
            'data_fim' => 'nullable|date|after_or_equal:data_inicio',
            'aliquota_ibs_uf' => 'required',
            'aliquota_ibs_mun' => 'required',
            'aliquota_cbs' => 'required',
            'data_inicio_crt_simples_mei' => 'nullable|date',
        ]);

        try {
            ReformaTributariaVigencia::create([
                'ano' => (int) $request->ano,
                'descricao' => $request->descricao,
                'data_inicio' => $request->data_inicio,
                'data_fim' => $request->data_fim ?: null,
                'aliquota_ibs_uf' => $this->parseDecimal($request->aliquota_ibs_uf),
                'aliquota_ibs_mun' => $this->parseDecimal($request->aliquota_ibs_mun),
                'aliquota_cbs' => $this->parseDecimal($request->aliquota_cbs),
                'extinguir_pis_cofins' => $request->boolean('extinguir_pis_cofins'),
                'zerar_ipi_exceto_zfm' => $request->boolean('zerar_ipi_exceto_zfm'),
                'exigir_crt_simples_mei' => $request->boolean('exigir_crt_simples_mei'),
                'data_inicio_crt_simples_mei' => $request->data_inicio_crt_simples_mei ?: null,
                'ativo' => $request->boolean('ativo', true),
            ]);

            session()->flash('flash_success', 'Nova vigência da Reforma Tributária cadastrada com sucesso!');
        } catch (\Exception $e) {
            session()->flash('flash_error', 'Erro ao salvar vigência: ' . $e->getMessage());
        }

        return redirect()->route('contador-reforma-vigencias.index');
    }

    private function parseDecimal($value): float
    {
        $str = trim((string) $value);
        if (str_contains($str, ',')) {
            $str = str_replace('.', '', $str);
            $str = str_replace(',', '.', $str);
        }
        return (float) $str;
    }
}

