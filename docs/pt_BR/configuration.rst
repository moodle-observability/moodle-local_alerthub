Configuração
============

1. **Canais**: adicione um canal e use **Enviar teste** para conferir.

   * **Mensagem do Moodle**: escolha os destinatários pela permissão ou por uma lista de usuários.
   * **Slack**: cole a URL de um incoming webhook (app do Slack > *Incoming Webhooks* > *Add New Webhook*), que
     começa com ``https://hooks.slack.com/``. A URL é um segredo: fica guardada cifrada, não é mostrada de novo (o
     formulário mostra só ``https://hooks.slack.com/services/••••``) e é retirada das mensagens de erro. Ao editar o
     canal, deixe o campo vazio para mantê-la ou cole uma nova para trocar. Cada aviso vira uma mensagem, em mrkdwn,
     com um emoji da severidade, o título, a origem, o corpo, as repetições e o link; um resumo vira uma mensagem
     agrupada por origem e categoria, cortada no limite do Slack com "e mais N" e um link para o hub. HTTP 429 e 5xx
     têm nova tentativa (respeitando o ``Retry-After``, até uma hora); 400, 403, 404 e 410 indicam webhook errado ou
     revogado e falham na hora. A requisição passa pelo cliente HTTP do Moodle, com o proxy e os hosts bloqueados
     dele.
2. **Regras**: quais avisos (origem, categoria, severidade mínima) vão para qual canal, e quando (na hora, resumo
   diário ou semanal).
3. **Processadores de mensagem**: em *Administração do site > Mensagens > Configurações de notificação*, habilite e
   trave o Telegram ou outro processador só nos tipos de aviso do hub.
4. **Visão geral**: processadores por tipo de aviso, e-mail bloqueado (``$CFG->noemailever``), entregas e falhas
   recentes.
