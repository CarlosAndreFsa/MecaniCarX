<div style="font-family: Arial, sans-serif; color: #1f2937;">
    <h2>Nova mensagem recebida pelo site MecaniCarX</h2>
    <p><strong>Nome:</strong> {{ $senderName }}</p>
    <p><strong>E-mail:</strong> {{ $senderEmail }}</p>
    <p><strong>Telefone:</strong> {{ $senderPhone ?: 'Não informado' }}</p>
    <p><strong>Assunto:</strong> {{ $topic }}</p>
    <p><strong>Mensagem:</strong></p>
    <p style="white-space: pre-line;">{{ $messageBody }}</p>
</div>
