<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8"/>
    <title>Redefinição de Senha</title>
    <style>
        body { font-family: 'Arial', sans-serif; background-color: #f4f6f8; color: #333; margin: 0; padding: 0; }
        .container { max-width: 600px; margin: 40px auto; background-color: #ffffff; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); padding: 30px; }
        h2 { color: #BC0764; }
        p { font-size: 16px; line-height: 1.5; }
        .button { display: inline-block; margin-top: 20px; padding: 12px 25px; background-color: #DD127B; color: #ffffff !important; text-decoration: none; border-radius: 5px; font-weight: bold; }
        footer { margin-top: 30px; font-size: 12px; color: #888; text-align: center; }
    </style>
</head>
<body>
<div class="container">
    <h2>Olá, {{ $nome }}!</h2>
    <p>Clique no botão abaixo para redefinir sua senha:</p>
    <a href="{{ $mensagem }}" class="button">Redefinir Senha</a>

    <footer>
        Se você não solicitou esta alteração, ignore este e-mail.
    </footer>
</div>
</body>
</html>
