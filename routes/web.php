<?php

use App\Http\Controllers\Admin\ConviteController;
use App\Http\Controllers\Admin\EmpresaController;
use App\Http\Controllers\Admin\UsuarioController;
use App\Http\Controllers\AprovacaoController;
use App\Http\Controllers\AtividadeController;
use App\Http\Controllers\CalendarioController;
use App\Http\Controllers\ComentarioController;
use App\Http\Controllers\ConviteAceiteController;
use App\Http\Controllers\Empresa\CampoProjetoController;
use App\Http\Controllers\Empresa\CargoController;
use App\Http\Controllers\Empresa\DadosEmpresaController;
use App\Http\Controllers\Empresa\EquipeController;
use App\Http\Controllers\Empresa\SegmentoController;
use App\Http\Controllers\EstruturaController;
use App\Http\Controllers\GanttController;
use App\Http\Controllers\HoraController;
use App\Http\Controllers\IndicadoresController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\PainelController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\ProjetoController;
use App\Http\Controllers\RevisaoController;
use App\Http\Controllers\TarefaController;
use App\Http\Controllers\VisaoProjetoController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

// Css/js com versao no caminho (ver App\Support\Assets). Em producao o .htaccess atende antes; esta rota cobre o servidor embutido do PHP.
Route::get('/v{versao}/{caminho}', function (string $versao, string $caminho) {
    $arquivo = public_path($caminho);
    abort_unless(is_file($arquivo), 404);

    return response()->file($arquivo, ['Content-Type' => str_ends_with($caminho, '.css') ? 'text/css; charset=UTF-8' : 'application/javascript; charset=UTF-8']);
})->where(['versao' => '[0-9a-f]{8}', 'caminho' => '(css|js)/[A-Za-z0-9._-]+\.(css|js)'])->name('assets.versionado');

// Aceite de convite (link com validade, uso unico).
Route::middleware(['guest', 'throttle:10,1'])->group(function () {
    Route::get('/convite/{token}', [ConviteAceiteController::class, 'mostrar'])->name('convite.mostrar');
    Route::post('/convite/{token}', [ConviteAceiteController::class, 'aceitar'])->name('convite.aceitar');
});

Route::middleware(['auth', 'conta-ativa'])->get('/seguranca/2fa', fn () => view('seguranca.dois-fatores'))
    ->name('seguranca.2fa');

Route::middleware(['auth', 'conta-ativa', '2fa'])->group(function () {
    Route::get('/painel', PainelController::class)->name('painel');

    Route::get('/perfil', [PerfilController::class, 'edit'])->name('perfil.edit');
    Route::post('/perfil', [PerfilController::class, 'update'])->name('perfil.update');
    Route::post('/perfil/dispositivos/revogar-todos', [PerfilController::class, 'revogarTodosDispositivos'])->name('perfil.dispositivos.revogar-todos');
    Route::post('/perfil/dispositivos/{dispositivo}/revogar', [PerfilController::class, 'revogarDispositivo'])->name('perfil.dispositivos.revogar');
    Route::get('/perfil/foto', [PerfilController::class, 'foto'])->name('perfil.foto');
    Route::get('/empresa/logo', [DadosEmpresaController::class, 'logo'])->name('empresa.logo');

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('empresas', [EmpresaController::class, 'index'])->name('empresas.index');
        Route::get('empresas/nova', [EmpresaController::class, 'create'])->name('empresas.create');
        Route::post('empresas', [EmpresaController::class, 'store'])->name('empresas.store');
        Route::get('empresas/{empresa}', [EmpresaController::class, 'show'])->name('empresas.show');
        Route::patch('empresas/{empresa}/ativa', [EmpresaController::class, 'alternarAtiva'])->name('empresas.ativa');
        Route::post('empresas/{empresa}/convites', [ConviteController::class, 'store'])->name('convites.store');
        Route::delete('convites/{convite}', [ConviteController::class, 'destroy'])->name('convites.destroy');
        Route::patch('usuarios/{usuario}/ativo', [UsuarioController::class, 'alternarAtivo'])->name('usuarios.ativo');
        Route::post('usuarios/{usuario}/reenviar-acesso', [UsuarioController::class, 'reenviarAcesso'])->middleware('password.confirm')->name('usuarios.reenviar');
    });

    // Projetos
    Route::prefix('projetos')->name('projetos.')->group(function () {
        Route::get('/', [ProjetoController::class, 'index'])->middleware('can:projetos.ver')->name('index');
        Route::get('calendario', [CalendarioController::class, 'index'])->middleware('can:projetos.ver')->name('calendario');
        Route::get('indicadores', [IndicadoresController::class, 'index'])->middleware('can:projetos.ver')->name('indicadores');
        Route::post('visoes', [VisaoProjetoController::class, 'store'])->middleware('can:projetos.ver')->name('visoes.criar');
        Route::delete('visoes/{visao}', [VisaoProjetoController::class, 'destroy'])->middleware('can:projetos.ver')->name('visoes.remover');
        Route::get('novo', [ProjetoController::class, 'create'])->middleware('can:projetos.criar')->name('create');
        Route::post('/', [ProjetoController::class, 'store'])->middleware('can:projetos.criar')->name('store');
        Route::get('{projeto}', [ProjetoController::class, 'show'])->middleware('can:projetos.ver')->name('show');
        Route::get('{projeto}/estrutura', [ProjetoController::class, 'estrutura'])->middleware('can:projetos.ver')->name('estrutura');
        Route::get('{projeto}/subprojetos', [ProjetoController::class, 'subprojetos'])->middleware('can:projetos.ver')->name('subprojetos');
        Route::get('{projeto}/historico', [ProjetoController::class, 'historico'])->middleware('can:projetos.ver')->name('historico');
        Route::get('{projeto}/tarefas', [TarefaController::class, 'index'])->middleware('can:projetos.ver')->name('tarefas');
        Route::post('{projeto}/tarefas', [TarefaController::class, 'store'])->middleware('can:projetos.editar')->name('tarefas.criar');
        Route::put('{projeto}/tarefas/{tarefa}', [TarefaController::class, 'update'])->middleware('can:projetos.editar')->name('tarefas.atualizar');
        Route::patch('{projeto}/tarefas/{tarefa}/mover', [TarefaController::class, 'mover'])->middleware(['can:projetos.editar', 'throttle:120,1'])->name('tarefas.mover');
        Route::delete('{projeto}/tarefas/{tarefa}', [TarefaController::class, 'destroy'])->middleware('can:projetos.editar')->name('tarefas.remover');
        Route::get('{projeto}/gantt', [GanttController::class, 'index'])->middleware('can:projetos.ver')->name('gantt');
        Route::post('{projeto}/dependencias', [GanttController::class, 'criarDependencia'])->middleware('can:projetos.editar')->name('dependencias.criar');
        Route::delete('{projeto}/dependencias/{dependencia}', [GanttController::class, 'removerDependencia'])->middleware('can:projetos.editar')->name('dependencias.remover');
        Route::post('{projeto}/linha-de-base', [GanttController::class, 'linhaDeBase'])->middleware('can:projetos.aprovar_fase')->name('linha-de-base');
        Route::get('{projeto}/aprovacao', [AprovacaoController::class, 'index'])->middleware('can:projetos.ver')->name('aprovacao');
        Route::post('{projeto}/aprovadores', [AprovacaoController::class, 'store'])->middleware('can:projetos.editar')->name('aprovadores.criar');
        Route::delete('{projeto}/aprovadores/{aprovador}', [AprovacaoController::class, 'destroy'])->middleware('can:projetos.editar')->name('aprovadores.remover');
        Route::get('{projeto}/calendario', [CalendarioController::class, 'projeto'])->middleware('can:projetos.ver')->name('calendario.projeto');
        Route::get('{projeto}/atividade', [AtividadeController::class, 'index'])->middleware('can:projetos.ver')->name('atividade');
        Route::get('{projeto}/conversa', [ComentarioController::class, 'index'])->middleware('can:projetos.ver')->name('conversa');
        Route::post('{projeto}/comentarios', [ComentarioController::class, 'store'])->middleware(['can:projetos.editar', 'throttle:30,1'])->name('comentarios.criar');
        Route::delete('{projeto}/comentarios/{comentario}', [ComentarioController::class, 'destroy'])->middleware('can:projetos.ver')->name('comentarios.remover');
        Route::get('{projeto}/horas', [HoraController::class, 'index'])->middleware('can:projetos.ver')->name('horas');
        Route::post('{projeto}/horas', [HoraController::class, 'store'])->middleware(['can:projetos.editar', 'throttle:60,1'])->name('horas.criar');
        Route::delete('{projeto}/horas/{hora}', [HoraController::class, 'destroy'])->middleware('can:projetos.ver')->name('horas.remover');
        Route::get('{projeto}/foto', [ProjetoController::class, 'foto'])->middleware('can:projetos.ver')->name('foto');
        Route::post('{projeto}/foto', [ProjetoController::class, 'salvarFoto'])->middleware(['can:projetos.editar', 'throttle:20,1'])->name('foto.salvar');
        Route::delete('{projeto}/foto', [ProjetoController::class, 'removerFoto'])->middleware('can:projetos.editar')->name('foto.remover');
        Route::patch('{projeto}/campos-extras/{campo}', [ProjetoController::class, 'campoExtra'])->middleware(['can:projetos.editar', 'throttle:120,1'])->name('campo-extra');
        Route::patch('{projeto}/campos/{campo}', [ProjetoController::class, 'campo'])->middleware(['can:projetos.editar', 'throttle:120,1'])->name('campo');
        Route::get('{projeto}/editar', [ProjetoController::class, 'edit'])->middleware('can:projetos.editar')->name('edit');
        Route::put('{projeto}', [ProjetoController::class, 'update'])->middleware('can:projetos.editar')->name('update');
        Route::post('{projeto}/fase', [ProjetoController::class, 'decidirFase'])->middleware('can:projetos.aprovar_fase')->name('fase');
        Route::put('{projeto}/itens/{item}/entregavel', [ProjetoController::class, 'entregavel'])->middleware('can:projetos.editar')->name('itens.entregavel');
        Route::post('{projeto}/vinculos', [ProjetoController::class, 'vincularProjeto'])->middleware('can:projetos.editar')->name('vinculos.criar');
        Route::delete('{projeto}/vinculos/{subprojeto}', [ProjetoController::class, 'desvincularProjeto'])->middleware('can:projetos.editar')->name('vinculos.remover');
        Route::post('{projeto}/itens', [ProjetoController::class, 'vincularItem'])->middleware('can:projetos.editar')->name('itens.vincular');
        Route::delete('{projeto}/itens/{item}', [ProjetoController::class, 'desvincularItem'])->middleware('can:projetos.editar')->name('itens.desvincular');
    });

    // Itens e revisoes
    Route::prefix('itens')->name('itens.')->group(function () {
        Route::get('/', [ItemController::class, 'index'])->middleware('can:itens.ver')->name('index');
        Route::get('novo', [ItemController::class, 'create'])->middleware('can:itens.criar')->name('create');
        Route::post('/', [ItemController::class, 'store'])->middleware('can:itens.criar')->name('store');
        Route::get('{item}', [ItemController::class, 'show'])->middleware('can:itens.ver')->name('show');
        Route::get('{item}/editar', [ItemController::class, 'edit'])->middleware('can:itens.editar')->name('edit');
        Route::put('{item}', [ItemController::class, 'update'])->middleware('can:itens.editar')->name('update');

        Route::post('{item}/revisoes', [RevisaoController::class, 'nova'])->middleware('can:itens.editar')->name('revisoes.nova');
        Route::get('{item}/revisoes/{revisao}', [RevisaoController::class, 'show'])->middleware('can:itens.ver')->name('revisoes.show');
        Route::put('{item}/revisoes/{revisao}', [RevisaoController::class, 'update'])->middleware('can:itens.editar')->name('revisoes.update');
        Route::delete('{item}/revisoes/{revisao}', [RevisaoController::class, 'apagar'])->middleware('can:itens.editar')->name('revisoes.apagar');
        Route::post('{item}/revisoes/{revisao}/estrutura', [EstruturaController::class, 'store'])->middleware('can:estruturas.editar')->name('estrutura.store');
        Route::put('{item}/revisoes/{revisao}/estrutura/{linha}', [EstruturaController::class, 'update'])->middleware('can:estruturas.editar')->name('estrutura.update');
        Route::delete('{item}/revisoes/{revisao}/estrutura/{linha}', [EstruturaController::class, 'destroy'])->middleware('can:estruturas.editar')->name('estrutura.destroy');
        Route::post('{item}/revisoes/{revisao}/enviar', [RevisaoController::class, 'enviar'])->middleware('can:itens.enviar_revisao')->name('revisoes.enviar');
        Route::post('{item}/revisoes/{revisao}/devolver', [RevisaoController::class, 'devolver'])->middleware('can:itens.liberar')->name('revisoes.devolver');
        Route::post('{item}/revisoes/{revisao}/liberar', [RevisaoController::class, 'liberar'])->middleware('can:itens.liberar')->name('revisoes.liberar');
        Route::post('{item}/revisoes/{revisao}/obsoletar', [RevisaoController::class, 'obsoletar'])->middleware('can:itens.obsoletar')->name('revisoes.obsoletar');
    });

    // Equipe, cargos e permissoes da propria empresa (negar por padrao: cada rota exige a permissao).
    Route::prefix('equipe')->name('equipe.')->group(function () {
        Route::get('/', [EquipeController::class, 'index'])->middleware('can:usuarios.ver')->name('index');
        Route::post('convites', [EquipeController::class, 'convidar'])->middleware('can:usuarios.convidar')->name('convidar');
        Route::delete('convites/{convite}', [EquipeController::class, 'revogarConvite'])->middleware('can:usuarios.convidar')->name('convites.destroy');

        Route::middleware('can:usuarios.gerenciar')->group(function () {
            Route::get('usuarios/{usuario}/editar', [EquipeController::class, 'editar'])->middleware('password.confirm')->name('usuarios.editar');
            Route::put('usuarios/{usuario}', [EquipeController::class, 'atualizar'])->middleware('password.confirm')->name('usuarios.atualizar');
            Route::patch('usuarios/{usuario}/ativo', [EquipeController::class, 'alternarAtivo'])->name('usuarios.ativo');
            Route::post('usuarios/{usuario}/reenviar-acesso', [EquipeController::class, 'reenviarAcesso'])->middleware('password.confirm')->name('usuarios.reenviar');

            Route::get('cargos/novo', [CargoController::class, 'create'])->middleware('password.confirm')->name('cargos.create');
            Route::post('cargos', [CargoController::class, 'store'])->middleware('password.confirm')->name('cargos.store');
            Route::get('cargos/{cargo}/editar', [CargoController::class, 'edit'])->middleware('password.confirm')->name('cargos.edit');
            Route::put('cargos/{cargo}', [CargoController::class, 'update'])->middleware('password.confirm')->name('cargos.update');
            Route::delete('cargos/{cargo}', [CargoController::class, 'destroy'])->middleware('password.confirm')->name('cargos.destroy');
        });

        Route::get('cargos', [CargoController::class, 'index'])->middleware('can:usuarios.ver')->name('cargos.index');
    });

    Route::prefix('configuracoes')->name('configuracoes.')->group(function () {
        Route::get('empresa', [DadosEmpresaController::class, 'edit'])->middleware('can:configuracoes.ver')->name('empresa.edit');
        Route::post('empresa', [DadosEmpresaController::class, 'update'])->middleware(['can:configuracoes.alterar', 'throttle:10,1'])->name('empresa.update');
        Route::get('campos-projeto', [CampoProjetoController::class, 'index'])->middleware('can:configuracoes.ver')->name('campos.index');
        Route::post('campos-projeto', [CampoProjetoController::class, 'store'])->middleware(['can:configuracoes.alterar', 'throttle:20,1'])->name('campos.store');
        Route::put('campos-projeto/{campo}', [CampoProjetoController::class, 'update'])->middleware(['can:configuracoes.alterar', 'throttle:20,1'])->name('campos.update');
        Route::get('segmentos', [SegmentoController::class, 'index'])->middleware('can:configuracoes.ver')->name('segmentos.index');
        Route::put('segmentos/{segmento}', [SegmentoController::class, 'update'])->middleware(['can:configuracoes.alterar', 'throttle:10,1'])->name('segmentos.update');
    });
});
