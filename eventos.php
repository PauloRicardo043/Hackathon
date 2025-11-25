<?php
session_start();
include('config.php');

// Buscar todos os eventos públicos
// Ajuste o filtro de status se quiser exibir só aprovados
$query_eventos = "
    SELECT *
    FROM eventos
    WHERE (cancelado = 0 OR cancelado IS NULL)
    AND status = 'APROVADO'
    ORDER BY data_inicio DESC, hora_inicio ASC
";

$result_eventos = mysqli_query($conn, $query_eventos);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Academia+ | Eventos</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <!-- Navbar padrão -->
    <header class="navbar">
        <div class="navbar__logo">
            <a href="index.php">
                <button type="button" class="btn btn-black">
                    <img src="img/logo.png" alt="Página Inicial">
                </button>
            </a>
            <div>
                <span>Gerenciamento de Eventos Instituto Federal Farroupilha</span>
            </div>
        </div>

        <div class="navbar__right">
            <nav class="navbar__menu">
                <a href="index.php">Início</a>
                <a href="eventos.php">Eventos</a>
                <a href="validacao.php">Validar Certificado</a>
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
            <h1 class="section-title">Todos os eventos</h1>
            <p class="section-subtitle">
                Aqui você pode visualizar todos os eventos cadastrados no sistema.
            </p>

            <div class="card-grid">
                <?php if ($result_eventos && mysqli_num_rows($result_eventos) > 0): ?>
                    <?php while ($evento = mysqli_fetch_assoc($result_eventos)): ?>
                        <article class="card">
                            <?php if (!empty($evento['banner'])): ?>
                                <!-- Ajuste o caminho da pasta de banners conforme o seu projeto -->
                                <div class="card__image">
                                    <img src="uploads/<?php echo htmlspecialchars($evento['banner']); ?>"
                                         alt="Banner do evento <?php echo htmlspecialchars($evento['nome']); ?>">
                                </div>
                            <?php endif; ?>

                            <div class="card__content">
                                <h2 class="section-title" style="font-size: 1.2rem; margin-bottom: .5rem;">
                                    <?php echo htmlspecialchars($evento['nome']); ?>
                                </h2>

                                <p class="section-subtitle">
                                    <?php echo date('d/m/Y', strtotime($evento['data_inicio'])); ?>
                                    <?php if (!empty($evento['data_fim']) && $evento['data_fim'] !== $evento['data_inicio']): ?>
                                        a <?php echo date('d/m/Y', strtotime($evento['data_fim'])); ?>
                                    <?php endif; ?>

                                    <?php if (!empty($evento['hora_inicio'])): ?>
                                        · <?php echo substr($evento['hora_inicio'], 0, 5); ?>
                                        <?php if (!empty($evento['hora_fim'])): ?>
                                            - <?php echo substr($evento['hora_fim'], 0, 5); ?>
                                        <?php endif; ?>
                                    <?php endif; ?>

                                    · <?php echo htmlspecialchars($evento['local_evento']); ?>
                                </p>

                                <?php if (!empty($evento['tipo_evento']) || !empty($evento['area_conhecimento'])): ?>
                                    <p class="section-subtitle" style="margin-top: .25rem;">
                                        <?php if (!empty($evento['tipo_evento'])): ?>
                                            <strong>Tipo:</strong> <?php echo htmlspecialchars($evento['tipo_evento']); ?>
                                        <?php endif; ?>
                                        <?php if (!empty($evento['area_conhecimento'])): ?>
                                            <?php if (!empty($evento['tipo_evento'])): ?> · <?php endif; ?>
                                            <strong>Área:</strong> <?php echo htmlspecialchars($evento['area_conhecimento']); ?>
                                        <?php endif; ?>
                                    </p>
                                <?php endif; ?>

                                <?php if (!empty($evento['descricao'])): ?>
                                    <p style="margin-top: .5rem;">
                                        <?php echo nl2br(htmlspecialchars($evento['descricao'])); ?>
                                    </p>
                                <?php endif; ?>

                                <div style="margin-top: .75rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: .5rem;">
                                    <div>
                                        <?php if (!empty($evento['valor']) && $evento['valor'] > 0): ?>
                                            <span class="badge badge--green">
                                                Pago · R$ <?php echo number_format($evento['valor'], 2, ',', '.'); ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge badge--green">
                                                Gratuito
                                            </span>
                                        <?php endif; ?>

                                        <?php if (!empty($evento['publico_destinado'])): ?>
                                            <span class="badge" style="margin-left: .5rem;">
                                                Público: <?php echo htmlspecialchars($evento['publico_destinado']); ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>

                                    <?php if (!empty($evento['insc_inicio']) || !empty($evento['insc_fim'])): ?>
                                        <small class="section-subtitle">
                                            Inscrições:
                                            <?php if (!empty($evento['insc_inicio'])): ?>
                                                <?php echo date('d/m/Y', strtotime($evento['insc_inicio'])); ?>
                                            <?php endif; ?>
                                            <?php if (!empty($evento['insc_fim'])): ?>
                                                até <?php echo date('d/m/Y', strtotime($evento['insc_fim'])); ?>
                                            <?php endif; ?>
                                        </small>
                                    <?php endif; ?>
                                </div>

                                <!-- Se quiser, aqui você pode colocar um link para detalhes do evento -->
                                <!-- <a href="detalhe_evento.php?id=<?php echo $evento['id']; ?>" class="btn btn--outline" style="margin-top: .75rem;">Ver detalhes</a> -->
                            </div>
                        </article>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="section-subtitle">
                        Ainda não há eventos cadastrados.
                    </p>
                <?php endif; ?>
            </div>
        </section>
    </main>
</body>
</html>
