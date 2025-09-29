<?php
// Conecta ao banco de dados
$mysqli = new mysqli("localhost", "root", "", "eventos");
if ($mysqli->connect_error) {
    die("Erro na conexão: " . $mysqli->connect_error);
}

// CADASTROS: Participante, Evento, Inscrição
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['tipo'] === 'participante') {
        $nome = $_POST['nome'];
        $email = $_POST['email'];
        $mysqli->query("INSERT INTO participantes (nome, email) VALUES ('$nome', '$email')");
    }
    if ($_POST['tipo'] === 'evento') {
        $nome = $_POST['nome'];
        $data = $_POST['data'];
        $local = $_POST['local'];
        $mysqli->query("INSERT INTO eventos (nome, data, local) VALUES ('$nome', '$data', '$local')");
    }
    if ($_POST['tipo'] === 'inscricao') {
        $p = $_POST['participante'];
        $e = $_POST['evento'];
        $mysqli->query("INSERT INTO inscricoes (id_participante, id_evento) VALUES ($p, $e)");
    }
}

// EXCLUSÃO: Apaga inscrições relacionadas antes de excluir participante ou evento
if (isset($_GET['excluir']) && isset($_GET['tabela'])) {
    $id = intval($_GET['excluir']);
    $tabela = $_GET['tabela'];

    // Remove primeiro da tabela de relacionamento (inscricoes)
    if ($tabela === 'participantes') {
        $mysqli->query("DELETE FROM inscricoes WHERE id_participante = $id");
    }
    if ($tabela === 'eventos') {
        $mysqli->query("DELETE FROM inscricoes WHERE id_evento = $id");
    }

    // Agora pode apagar da tabela principal
    $mysqli->query("DELETE FROM $tabela WHERE id = $id");
}

// BUSCAS para exibir listas
$participantes = $mysqli->query("SELECT * FROM participantes");
$eventos = $mysqli->query("SELECT * FROM eventos");
$relatorio = $mysqli->query("
    SELECT p.nome AS participante, p.email, e.nome AS evento, e.data, e.local, i.id AS inscricao_id
    FROM inscricoes i
    JOIN participantes p ON i.id_participante = p.id
    JOIN eventos e ON i.id_evento = e.id
");

// Função para gerar QR Code
function gerarQRCode($dados) {
    $url = "https://api.qrserver.com/v1/create-qr-code/";
    $params = http_build_query([
        'size' => '100x100',
        'data' => $dados,
        'format' => 'png'
    ]);
    return $url . '?' . $params;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Sistema de Gestão de Eventos</title>
    <style>
        body { font-family: Arial; background: #eef; margin: 30px; }
        nav a { margin: 10px; text-decoration: none; padding: 8px 16px; background: #007BFF; color: white; border-radius: 5px; }
        nav a:hover { background: #0056b3; }
        section { display: none; margin-top: 20px; }
        section.active { display: block; }
        input, select { margin: 5px; padding: 5px; }
        ul { list-style: none; padding: 0; }
        li { margin: 15px 0; padding: 10px; background: white; border-radius: 5px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .form-box { margin-bottom: 20px; padding: 10px; background: #fff; border-radius: 8px; box-shadow: 0 0 5px #ccc; }
        .qrcode-container { display: flex; align-items: center; gap: 15px; margin: 10px 0; }
        .qrcode { border: 2px solid #007BFF; padding: 5px; background: white; }
        .inscricao-info { flex: 1; }
        .print-btn { background: #28a745; color: white; border: none; padding: 5px 10px; border-radius: 3px; cursor: pointer; margin-left: 10px; }
        .print-btn:hover { background: #218838; }
        @media print {
            nav, .form-box { display: none; }
            li { break-inside: avoid; page-break-inside: avoid; }
        }
    </style>
    <script>
        // Mostra e oculta seções clicadas
        function mostrar(secao) {
            document.querySelectorAll('section').forEach(s => s.classList.remove('active'));
            document.getElementById(secao).classList.add('active');
        }
        window.onload = () => mostrar('participantes'); // carrega aba padrão

        // Função para imprimir certificado específico
        function imprimirCertificado(inscricaoId) {
            const elemento = document.getElementById('certificado-' + inscricaoId);
            const janelaImpressao = window.open('', '_blank');
            janelaImpressao.document.write(`
                <html>
                    <head>
                        <title>Certificado de Inscrição</title>
                        <style>
                            body { font-family: Arial; text-align: center; padding: 20px; }
                            .certificado { border: 3px solid #007BFF; padding: 30px; margin: 20px; }
                            .qrcode { margin: 20px auto; }
                            h1 { color: #007BFF; }
                        </style>
                    </head>
                    <body>
                        ${elemento.innerHTML}
                        <script>window.print();<\/script>
                    </body>
                </html>
            `);
            janelaImpressao.document.close();
        }

        // Função para imprimir todo o relatório
        function imprimirRelatorio() {
            window.print();
        }
    </script>
</head>
<body>

<h2>Sistema de Gestão de Eventos</h2>

<!-- Navegação entre abas -->
<nav>
    <a href="#" onclick="mostrar('participantes')">Participantes</a>
    <a href="#" onclick="mostrar('eventos')">Eventos</a>
    <a href="#" onclick="mostrar('inscricoes')">Inscrições</a>
    <a href="#" onclick="mostrar('relatorio')">Relatório</a>
</nav>

<!-- Participantes -->
<section id="participantes" class="active">
    <div class="form-box">
        <h3>Cadastro de Participantes</h3>
        <form method="post">
            <input type="hidden" name="tipo" value="participante">
            Nome: <input type="text" name="nome" required>
            Email: <input type="email" name="email" required>
            <input type="submit" value="Salvar">
        </form>
    </div>
    <ul>
        <?php foreach ($participantes as $p): ?>
            <li><?= $p['nome'] ?> - <?= $p['email'] ?>
                <a href="?excluir=<?= $p['id'] ?>&tabela=participantes">[excluir]</a>
            </li>
        <?php endforeach; ?>
    </ul>
</section>

<!-- Eventos -->
<section id="eventos">
    <div class="form-box">
        <h3>Cadastro de Eventos</h3>
        <form method="post">
            <input type="hidden" name="tipo" value="evento">
            Nome: <input type="text" name="nome" required>
            Data: <input type="date" name="data" required>
            Local: <input type="text" name="local" required>
            <input type="submit" value="Salvar">
        </form>
    </div>
    <ul>
        <?php foreach ($eventos as $e): ?>
            <li><?= $e['nome'] ?> - <?= $e['data'] ?> - <?= $e['local'] ?>
                <a href="?excluir=<?= $e['id'] ?>&tabela=eventos">[excluir]</a>
            </li>
        <?php endforeach; ?>
    </ul>
</section>

<!-- Inscrições -->
<section id="inscricoes">
    <div class="form-box">
        <h3>Inscrever Participante em Evento</h3>
        <form method="post">
            <input type="hidden" name="tipo" value="inscricao">
            Participante:
            <select name="participante">
                <?php $participantes->data_seek(0); while ($p = $participantes->fetch_assoc()): ?>
                    <option value="<?= $p['id'] ?>"><?= $p['nome'] ?></option>
                <?php endwhile; ?>
            </select>
            Evento:
            <select name="evento">
                <?php $eventos->data_seek(0); while ($e = $eventos->fetch_assoc()): ?>
                    <option value="<?= $e['id'] ?>"><?= $e['nome'] ?></option>
                <?php endwhile; ?>
            </select>
            <input type="submit" value="Inscrever">
        </form>
    </div>
</section>

<!-- Relatório com JOIN e QR Codes -->
<section id="relatorio">
    <div style="margin-bottom: 20px;">
        <button class="print-btn" onclick="imprimirRelatorio()">📄 Imprimir Relatório Completo</button>
    </div>
    
    <h3>Relatório de Inscrições</h3>
    <ul>
        <?php foreach ($relatorio as $linha): 
            $dadosQR = "Participante: {$linha['participante']}\nEvento: {$linha['evento']}\nData: {$linha['data']}\nLocal: {$linha['local']}\nEmail: {$linha['email']}";
            $qrCodeURL = gerarQRCode($dadosQR);
        ?>
            <li id="certificado-<?= $linha['inscricao_id'] ?>">
                <div class="qrcode-container">
                    <div class="qrcode">
                        <img src="<?= $qrCodeURL ?>" alt="QR Code da Inscrição" title="QR Code da Inscrição">
                    </div>
                    <div class="inscricao-info">
                        <strong><?= $linha['participante'] ?></strong> está inscrito em 
                        <strong><?= $linha['evento'] ?></strong><br>
                        <small>Data: <?= $linha['data'] ?> | Local: <?= $linha['local'] ?></small><br>
                        <small>Email: <?= $linha['email'] ?></small>
                    </div>
                    <button class="print-btn" onclick="imprimirCertificado(<?= $linha['inscricao_id'] ?>)">
                        🖨️ Imprimir
                    </button>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
</section>

</body>
</html>