<?php

session_start();

// Conectar ao banco de dados
include('config.php');

// Variáveis para o certificado
$codigo_certificado = "";
$erro_validacao = "";
$certificado = null;

// Verificar se o formulário foi enviado
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['codigo_certificado'])) {
    $codigo_certificado = $_POST['codigo_certificado'];

    // Consultar o banco para o certificado
    $query = "SELECT * FROM certificados WHERE codigo_certificado = '$codigo_certificado'";
    $result = mysqli_query($conn, $query);

    if (mysqli_num_rows($result) > 0) {
        $certificado = mysqli_fetch_assoc($result);
    } else {
        $erro_validacao = "Certificado não encontrado.";
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Academia+ | Validação de Certificado</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <header class="navbar">
        <div class="navbar__logo">
            <a href="index.php">
                <button type="button" class="btn btn-black"><img src="img/logo.png" alt="Página Inicial"></button>
            </a>
            <div>
                <span>Gerenciamento de Eventos Instituto Federal Farroupilha</span>
            </div>
        </div>
        <div class="navbar__right">
            <nav class="navbar__menu">
                <a href="index.php">Início</a>
                <a href="eventos.php">Eventos</a>
            </nav>
            <?php if (isset($_SESSION['usuario_id'])): ?>
    <a href="logout.php" class="navbar__login">Sair</a>
<?php else: ?>
    <a href="login.php" class="navbar__login">Login</a>
<?php endif; ?>

        </div>
    </header>

    <main class="page-wrapper">
        <section class="card">
            <h1 class="section-title">Validação de certificado</h1>
            <p class="section-subtitle">
                Digite o código do certificado para visualizar os dados.
            </p>

            <form method="POST">
                <label for="codigo-cert">Código do certificado</label>
                <input type="text" id="codigo-cert" name="codigo_certificado" placeholder="Ex.: CERT-2025-UNI1234" value="<?php echo $codigo_certificado; ?>" required>
                <button type="submit" class="btn">Validar certificado</button>
            </form>

            <?php if ($erro_validacao): ?>
                <p style="color:red;"><?php echo $erro_validacao; ?></p>
            <?php endif; ?>

            <?php if ($certificado): ?>
                <section class="card">
                    <h2 class="section-title">Resultado da validação</h2>
                    <p class="section-subtitle">
                        Exemplo de como serão exibidas as informações após validação.
                    </p>

                    <table class="table">
                        <tr>
                            <th>Nome do participante</th>
                            <td><?php echo $certificado['nome_participante']; ?></td>
                        </tr>
                        <tr>
                            <th>Nome do evento</th>
                            <td><?php echo $certificado['nome_evento']; ?></td>
                        </tr>
                        <tr>
                            <th>Data e carga horária</th>
                            <td><?php echo $certificado['data_evento']; ?> · <?php echo $certificado['carga_horaria']; ?>h</td>
                        </tr>
                        <tr>
                            <th>Texto do certificado</th>
                            <td>
                                Certificamos que <?php echo $certificado['nome_participante']; ?> participou do evento
                                <?php echo $certificado['nome_evento']; ?> com carga horária de <?php echo $certificado['carga_horaria']; ?>h.
                            </td>
                        </tr>
                        <tr>
                            <th>Código de validação</th>
                            <td><?php echo $certificado['codigo_certificado']; ?></td>
                        </tr>
                    </table>

                    <p class="section-subtitle" style="margin-top:0.8rem;">
                        O layout final do certificado utilizará a imagem enviada pelo organizador
                        como fundo, com os dados posicionados sobre ela.
                    </p>
                </section>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
