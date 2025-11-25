<?php
// Inicia a sessão para o controle de usuário
session_start();

// Inclui o arquivo de configuração do banco de dados
include('config.php');

// Verifica se o formulário foi enviado (método POST)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Recebe os dados do formulário
    $email = $_POST['email'];
    $senha = $_POST['senha'];

    // Prepara a consulta SQL para buscar o usuário com base no e-mail
    $sql = "SELECT * FROM usuarios WHERE email = ? LIMIT 1";
    $stmt = $conn->prepare($sql);  // Prepara a consulta para evitar SQL Injection
    $stmt->bind_param("s", $email); // Vincula o valor do e-mail à consulta
    $stmt->execute(); // Executa a consulta
    $result = $stmt->get_result(); // Obtém o resultado da consulta

    // Verifica se o usuário existe no banco de dados
    if ($result->num_rows > 0) {
        // Se o usuário for encontrado, obtém os dados do usuário
        $usuario = $result->fetch_assoc();

        // ATENÇÃO: A verificação de senha foi alterada para comparação de texto plano.
        // Recomenda-se fortemente o uso de password_hash() para armazenar senhas de forma segura.
        if ($senha === $usuario['senha']) {

            // Se a senha for válida, armazena os dados do usuário na sessão
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['usuario_nome'] = $usuario['nome'];
            $_SESSION['usuario_tipo'] = $usuario['tipo_cadastro'];

            // Redireciona o usuário para a página correta com base no tipo de cadastro
            if ($usuario['tipo_cadastro'] === 'Administrador') {
                // Se for administrador, redireciona para a página do administrador
                header('Location: admin.php');
                exit(); // Para garantir que o código pare aqui
            } elseif ($usuario['tipo_cadastro'] === 'Organizador') {
                // Se for organizador, redireciona para a página do organizador
                header('Location: organizador.php');
                exit();
            } elseif ($usuario['tipo_cadastro'] === 'Participante') {
                header('Location: participante.php');
                exit();
            } else {
                // fallback de segurança
                header('Location: index.php');
                exit();
            }

        } else {
            // Se a senha for incorreta
            $erro = "Senha incorreta.";
        }
    } else {
        // Se o e-mail não for encontrado
        $erro = "Usuário não encontrado.";
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Academia+ | Login e Cadastro</title>
    <link rel="stylesheet" href="styles.css">
    <script>
        // Função para mostrar ou esconder os campos dinamicamente conforme o tipo de cadastro
        function atualizarCadastro() {
            var tipoCadastro = document.getElementById("cad-tipo").value;
            var divOrganizador = document.getElementById("organizador");
            var divParticipante = document.getElementById("participante");
            var divPortadorDeficiencia = document.getElementById("portadorDeficiencia");

            // Esconder todas as seções dinâmicas primeiro
            divOrganizador.style.display = 'none';
            divParticipante.style.display = 'none';
            divPortadorDeficiencia.style.display = 'none'; // Esconde a descrição da deficiência também

            if (tipoCadastro == 'Organizador') {
                // Se for organizador, mostrar o campo matrícula do funcionário
                divOrganizador.style.display = 'block';
            } else if (tipoCadastro == 'Participante') {
                // Se for participante, mostrar a seção de participante (que agora só tem a deficiência)
                divParticipante.style.display = 'block';
                // Verifica o estado inicial da deficiência ao mudar para participante
                atualizarDeficiencia();
            }
        }

        // Função para mostrar ou esconder o campo de portador de deficiência
        function atualizarDeficiencia() {
            var isDeficiencia = document.getElementById("cad-deficiencia").value;
            var divPortadorDeficiencia = document.getElementById("portadorDeficiencia");

            if (isDeficiencia == 'Sim') {
                // Se for portador de deficiência, mostrar o campo para descrever o caso
                divPortadorDeficiencia.style.display = 'block';
            } else {
                divPortadorDeficiencia.style.display = 'none';
            }
        }
    </script>
</head>
<body>
    <!-- NAVBAR FIXA EM TODAS AS PÁGINAS -->
    <header class="navbar">
        <div class="navbar__logo">
            <a href="index.php">
                <button type="button" class="btn btn-black"><img src="img/logo.png" abbr title="Página Inicial"></button>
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

    <main class="page-wrapper form-auth">
        <!-- Card com abas: 1) Login  2) Cadastro -->
        <section class="card">
            <h1 class="section-title">Acesso ao sistema</h1>

            <div class="tabs">
                <input type="radio" name="auth-tab" id="tab1" checked>
                <input type="radio" name="auth-tab" id="tab2">

                <div class="tabs__labels">
                    <label for="tab1">Login</label>
                    <label for="tab2">Cadastro</label>
                </div>

                <div class="tabs__content">
                    <!-- PAINEL ABA 1 - LOGIN -->
                    <div id="panel1" class="tab-panel">
                        <div class="login-container">
                            <h2>Login</h2>
                            <!-- Formulário que envia os dados para a própria página (login.php) -->
                            <form method="POST" action="login.php">

                                <!-- Campo para o e-mail -->
                                <label for="email">E-mail:</label>
                                <input type="email" id="email" name="email" placeholder="Digite seu e-mail" required>

                                <!-- Campo para a senha -->
                                <label for="senha">Senha:</label>
                                <input type="password" id="senha" name="senha" placeholder="Digite sua senha" required>

                                <!-- Exibe mensagem de erro se houver -->
                                <?php if (isset($erro)) { ?>
                                    <div style="color: red;"><?php echo $erro; ?></div>
                                <?php } ?>

                                <!-- Botão para submeter o formulário -->
                                <button type="submit" class="btn">Entrar</button>

                                <!-- Link explicativo para quem não possui cadastro -->
                                <p style="margin-top:0.8rem; font-size:0.9rem; text-align:center;">
                                    Não possui cadastro? Selecione a aba <strong>Cadastro</strong> acima.
                                </p>
                            </form>
                        </div>
                    </div>

                    <!-- PAINEL ABA 2 - CADASTRO -->
                    <div id="panel2" class="tab-panel">
                        <h2 class="section-title">Criar cadastro</h2>

                        <form method="POST" action="processar_cadastro.php">
                            <!-- Dados básicos -->
                            <label for="cad-nome">Nome completo</label>
                            <input type="text" id="cad-nome" name="nome" placeholder="Digite seu nome" required>

                            <label for="cad-email">E-mail</label>
                            <input type="email" id="cad-email" name="email" placeholder="seuemail@exemplo.com" required>

                            <label for="cad-senha">Senha</label>
                            <input type="password" id="cad-senha" name="senha" placeholder="Crie uma senha" required>

                            <label for="cad-confirma">Confirmação de senha</label>
                            <input type="password" id="cad-confirma" name="senha_confirma" placeholder="Repita a senha" required>

                            <label for="cad-tipo">Tipo de cadastro</label>
                            <select id="cad-tipo" name="tipo_cadastro" onchange="atualizarCadastro()" required>
                                <option value="Selecione...">Selecione...</option>
                                <option value="Organizador">Organizador</option>
                                <option value="Participante">Participante</option>
                            </select>

                            <!-- Se for organizador, mostrar campo para matrícula -->
                            <div id="organizador" style="display: none;">
                                <label for="cad-matricula">Matrícula do Funcionário</label>
                                <input type="text" id="cad-matricula" name="matricula_funcionario" placeholder="Digite o número da matrícula">
                            </div>

                            <!-- Se for participante, mostrar campos de participante -->
                            <div id="participante" style="display: none;">
                                <!-- Campos de curso e matrícula removidos conforme solicitação. -->

                                <!-- Campo de Portador de Deficiência -->
                                <label for="cad-deficiencia">Você é portador de deficiência?</label>
                                <select id="cad-deficiencia" name="deficiencia" onchange="atualizarDeficiencia()" required>
                                    <option value="Não">Não</option>
                                    <option value="Sim">Sim</option>
                                </select>

                                <!-- Se for portador de deficiência, mostrar caixa de texto -->
                                <div id="portadorDeficiencia" style="display: none;">
                                    <label for="cad-descricao-deficiencia">Descreva o tipo de deficiência</label>
                                    <textarea id="cad-descricao-deficiencia" name="descricao_deficiencia" placeholder="Descreva sua deficiência"></textarea>
                                </div>
                            </div>

                            <button type="submit" class="btn" style="width:100%; margin-top:0.7rem;">
                                Criar cadastro
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </section>
    </main>
</body>
</html>
