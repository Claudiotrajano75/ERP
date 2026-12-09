<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Empresa extends Model
{
    use HasFactory;

    protected $fillable = [
        'nome', 'nome_fantasia', 'cpf_cnpj', 'ie', 'email', 'celular', 'csc', 'csc_id', 'arquivo', 
        'senha', 'status', 'cep', 'rua', 'numero', 'bairro', 'complemento', 'cidade_id', 'tributacao', 
        'numero_ultima_nfe_producao', 'numero_ultima_nfe_homologacao', 'numero_serie_nfe',  
        'numero_ultima_nfce_producao', 'numero_ultima_nfce_homologacao', 'numero_serie_nfce', 'token', 'ambiente',
        'numero_ultima_cte_producao', 'numero_ultima_cte_homologacao', 'numero_serie_cte', 'natureza_id_pdv',
        'numero_ultima_mdfe_producao', 'numero_ultima_mdfe_homologacao', 'numero_serie_mdfe', 'logo',
        'tipo_contador', 'limite_cadastro_empresas', 'percentual_comissao', 'exclusao_icms_pis_cofins',
        'token_nfse', 'numero_ultima_nfse', 'numero_serie_nfse', 'numero_ultima_dps', 'numero_serie_dps', 'aut_xml', 'observacao_padrao_nfe', 'observacao_padrao_nfce',
        'perc_ap_cred', 'mensagem_aproveitamento_credito', 'simples_hibrido', 'regime_apuracao'
    ];

    protected $appends = [ 'info' ];

    public function getImgAttribute()
    {
        if($this->logo == ""){
            return "/imgs/no-image.png";
        }
        return "/uploads/logos/$this->logo";
    }

    public function getInfoAttribute()
    {
        return "$this->nome - $this->cpf_cnpj";
    }

    /**
     * Accessor para senha: descriptografa automaticamente quando lida.
     * Se senha_encrypted estiver preenchido, retorna o valor descriptografado.
     * Se não (dado legado antes da migration), retorna o texto plano.
     */
    public function getSenhaAttribute($value)
    {
        if (!empty($this->senha_encrypted)) {
            try {
                return \Illuminate\Support\Facades\Crypt::decryptString($this->senha_encrypted);
            } catch (\Exception $e) {
                // Se falhar na descriptografia (ex: APP_KEY trocada), fallback para valor legado
                return $value;
            }
        }
        return $value;
    }

    /**
     * Mutator para senha: criptografa automaticamente quando gravada.
     */
    public function setSenhaAttribute($value)
    {
        $this->attributes['senha'] = $value;
        if (!empty($value)) {
            $this->attributes['senha_encrypted'] = \Illuminate\Support\Facades\Crypt::encryptString($value);
        } else {
            $this->attributes['senha_encrypted'] = null;
        }
    }

    public function cidade(){
        return $this->belongsTo(Cidade::class, 'cidade_id');
    }

    public function configuracaoCardapio(){
        return $this->hasOne(ConfiguracaoCardapio::class, 'empresa_id');
    }

    public function configuracaoMarketPlace(){
        return $this->hasOne(MarketPlaceConfig::class, 'empresa_id');
    }

    public function configuracaoEcommerce(){
        return $this->hasOne(EcommerceConfig::class, 'empresa_id');
    }

    public function usuarios(){
        return $this->hasMany(UsuarioEmpresa::class, 'empresa_id');
    }

    public function roles(){
        return $this->hasMany(Role::class, 'empresa_id');
    }

    public function naturezasOperacao(){
        return $this->hasMany(NaturezaOperacao::class, 'empresa_id');
    }

    public function padraoTributacaoProduto(){
        return $this->hasMany(PadraoTributacaoProduto::class, 'empresa_id');
    }

    public function segmentos(){
        return $this->hasMany(SegmentoEmpresa::class, 'empresa_id');
    }

    public function empresaSelecionada(){
        return $this->belongsTo(Empresa::class, 'empresa_selecionada');
    }

    public function empresasAtribuidas(){
        return $this->hasMany(ContadorEmpresa::class, 'contador_id');
    }

    public function user(){
        return $this->hasMany(User::class, 'id');
    }

    public function plano(){
        return $this->hasOne(PlanoEmpresa::class, 'empresa_id')->with('plano')->orderBy('data_expiracao', 'desc');
    }

    public function financeiroPlano(){
        return $this->hasMany(FinanceiroPlano::class, 'empresa_id');
    }

    public function financeiro(){
        return $this->hasMany(FinanceiroContador::class, 'contador_id');
    }

    public static function estados(){
        return [
            '11' => 'RO',
            '12' => 'AC',
            '13' => 'AM',
            '14' => 'RR',
            '15' => 'PA',
            '16' => 'AP',
            '17' => 'TO',
            '21' => 'MA',
            '22' => 'PI',
            '23' => 'CE',
            '24' => 'RN',
            '25' => 'PB',
            '26' => 'PE',
            '27' => 'AL',
            '28' => 'SE',
            '29' => 'BA',
            '31' => 'MG',
            '32' => 'ES',
            '33' => 'RJ',
            '35' => 'SP',
            '41' => 'PR',
            '42' => 'SC',
            '43' => 'RS',
            '50' => 'MS',
            '51' => 'MT',
            '52' => 'GO',
            '53' => 'DF'
        ];
    }

    public function lastNumeroNFe($ambiente)
    {
        if($ambiente == 2){
            return $this->numero_ultima_nfe_homologacao+1;
        }else{
            return $this->numero_ultima_nfe_producao+1;
        }
    }

    public function lastNumeroNFCe($ambiente)
    {
        if($ambiente == 2){
            return $this->numero_ultima_nfce_homologacao+1;
        }else{
            return $this->numero_ultima_nfce_producao+1;
        }
    }

    public static function getCodUF($uf){
        foreach(Empresa::estados() as $key => $u){
            if($uf == $u){
                return $key;
            }
        }
    }

    public static function tiposTributacao(){
        return [
            'MEI' => 'MEI', 
            'Simples Nacional' => 'Simples Nacional',
            'Simples Nacional, excesso sublimite de receita bruta' => 'Simples Nacional, excesso sublimite de receita bruta',
            'Regime Normal' => 'Regime Normal'
        ];
    }

    public function getCRT(){
        if($this->tributacao == 'Simples Nacional') return 1;
        else if($this->tributacao == 'Simples Nacional, excesso sublimite de receita bruta') return 2;
        else if($this->tributacao == 'Regime Normal') return 3;
        else return 4;
    }

    public static function regimesApuracao(): array
    {
        return [
            'simples_nacional' => 'Simples Nacional (CRT 1)',
            'mei' => 'MEI — Microempreendedor Individual (CRT 4)',
            'simples_excesso_sublimite' => 'Simples Nacional — Excesso Sublimite (CRT 2)',
            'lucro_presumido' => 'Lucro Presumido — Regime Normal (CRT 3)',
            'lucro_real' => 'Lucro Real — Regime Normal (CRT 3)',
        ];
    }

    public function getRegimeApuracao(): string
    {
        if (!empty($this->regime_apuracao)) {
            return $this->regime_apuracao;
        }
        return match ($this->getCRT()) {
            1 => 'simples_nacional',
            2 => 'simples_excesso_sublimite',
            3 => 'lucro_presumido',
            default => 'mei',
        };
    }

    public function isLucroReal(): bool
    {
        return $this->getRegimeApuracao() === 'lucro_real';
    }

    public function isLucroPresumido(): bool
    {
        return $this->getRegimeApuracao() === 'lucro_presumido';
    }

    /**
     * Indica se a empresa apura créditos de IBS/CBS na não cumulatividade.
     */
    public function temDireitoCreditoIbsCbs(): bool
    {
        if (!empty($this->simples_hibrido)) {
            return true;
        }
        return in_array($this->getRegimeApuracao(), ['lucro_real', 'lucro_presumido', 'simples_excesso_sublimite'], true);
    }

}
