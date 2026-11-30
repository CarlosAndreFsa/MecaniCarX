<div style="font-family: Arial, sans-serif; color: #1f2937;">
    <h2>Olá, {{ $adminName }}</h2>
    <p>Seu acesso administrativo ao MecaniCarX foi criado.</p>
    <p><strong>E-mail:</strong> {{ $adminEmail }}</p>
    <p><strong>Senha temporária:</strong> {{ $temporaryPassword }}</p>
    <p><a href="{{ $loginUrl }}" style="display: inline-block; background: #ea580c; color: #ffffff; padding: 10px 16px; border-radius: 8px; text-decoration: none; font-weight: bold;">Acessar o sistema</a></p>
    <p>O link expira em 24 horas. Por segurança, altere sua senha no primeiro acesso.</p>
</div>
