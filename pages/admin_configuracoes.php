<?php
require_once __DIR__ . '/../lib/database/connection.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/admin.php';

exigirAdmin();

$adminId = (int) $_SESSION['usuario_id'];
$tema = (($_SESSION['tema'] ?? 'claro') === 'escuro') ? 'escuro' : 'claro';
$erro = '';
$sucesso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificarCSRF();

    $cadastrosAbertos = isset($_POST['cadastros_abertos']) ? '1' : '0';

    try {
        $pdo->beginTransaction();

        $cadastrosAnteriores = adminObterConfiguracao($pdo, 'cadastros_abertos', '1');
        adminSalvarConfiguracao($pdo, $adminId, 'cadastros_abertos', $cadastrosAbertos);

        adminRegistrarAcao(
            $pdo,
            $adminId,
            'alterar_configuracoes',
            'plataforma',
            null,
            'Cadastro público: '
                . ($cadastrosAnteriores === '1' ? 'aberto' : 'fechado') . ' → '
                . ($cadastrosAbertos === '1' ? 'aberto' : 'fechado') . '.'
        );

        $pdo->commit();
        header('Location: admin_configuracoes.php?salvo=1');
        exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log($e->getMessage());
        $erro = 'Não foi possível salvar as configurações.';
    }
}

if (isset($_GET['salvo'])) {
    $sucesso = 'Configurações da plataforma atualizadas.';
}

$cadastrosAbertos = adminObterConfiguracao($pdo, 'cadastros_abertos', '1') === '1';
?>
<!DOCTYPE html>
<html lang="pt-BR" data-theme="<?= adminEscapar($tema) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configurações da plataforma | TarefAí</title>
    <link rel="stylesheet" href="../css/dashboard.css">
    <link rel="stylesheet" href="../css/admin.css">
</head>
<body>
<section class="dashboard-container">
    <?php require __DIR__ . '/../components/sidebar.php'; ?>
    <main class="main-content admin-main">
        <header class="topbar">
            <section><span class="topbar-label">ADMINISTRAÇÃO</span><h1>Configurações da plataforma</h1></section>
            <span class="admin-badge admin">Configurações globais</span>
        </header>
        <p class="admin-intro">Estas opções afetam o funcionamento geral do TarefAí, não as preferências individuais de cada usuário.</p>

        <?php if ($erro): ?><section class="admin-alert error"><?= adminEscapar($erro) ?></section><?php endif; ?>
        <?php if ($sucesso): ?><section class="admin-alert success"><?= adminEscapar($sucesso) ?></section><?php endif; ?>

        <section class="admin-card">
            <h2>Cadastro de usuários</h2>
            <p>Controle se novos usuários podem criar contas na plataforma.</p>

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= adminEscapar($_SESSION['csrf_token']) ?>">
                <section class="admin-form-grid">
                    <section class="admin-field full">
                        <label for="cadastros_abertos">Cadastro público</label>
                        <label style="display:flex;align-items:center;gap:10px;font-weight:500">
                            <input type="checkbox" id="cadastros_abertos" name="cadastros_abertos" value="1" <?= $cadastrosAbertos ? 'checked' : '' ?>>
                            Permitir que visitantes criem novas contas
                        </label>
                        <small>Ao desativar, a página de cadastro informa que os registros estão temporariamente fechados. Administradores ainda podem acessar a plataforma normalmente.</small>
                    </section>
                </section>
                <section style="margin-top:20px">
                    <button class="admin-btn primary" type="submit">Salvar configurações</button>
                </section>
            </form>
        </section>

        <section class="admin-note" style="margin-top:18px">
           Alterar o papel de um usuário para administrador concede acesso a esta área administrativa, mas não o torna gestor de nenhum projeto.
        </section>
    </main>
</section>
</body>
</html>
