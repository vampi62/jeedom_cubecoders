# Plugin da Cubecoders

Este plugin liga o Jeedom ao painel **AMP** da CubeCoders (https://cubecoders.com/AMP) para monitorizar e controlar as instâncias dos servidores de jogos que gere.

O plugin utiliza dois tipos de equipamentos:

- **Servidor AMP**: o painel (controlador ADS). Este liga-se ao AMP, lista as instâncias e atualiza o seu estado. É o único equipamento que se deve criar por conta própria.
- **Instância**: um servidor de jogo gerido pelo AMP (Minecraft, Valheim...). É criada através da sincronização do servidor AMP.

## 1. Configuração do plugin

Na secção *Funcionalidades* da página de configuração do plugin, selecione a frequência de atualização: `cron` (a cada minuto) ou `cron5` (a cada 5 minutos). Apenas uma das duas pode estar ativa. Uma única chamada ao painel AMP atualiza o servidor e todas as suas instâncias.

## 2. Conta AMP

Crie na AMP uma conta dedicada ao Jeedom. Esta deve poder listar as instâncias, ligar-se a elas e iniciar ou parar a respetiva aplicação.

![Direitos AMP](capture/droitsAMP.PNG)

## 3. Adicionar um servidor AMP

Clique em **Adicionar um servidor AMP** e, em seguida, preencha:

- o endereço IP ou o nome de domínio do painel (sem `http://` nem `https://`) ;
- a porta, quer se trate da 80 ou da 443;
- o protocolo (http ou https);
- o nome de utilizador e a palavra-passe da conta AMP.

![Configuração do objeto](capture/configObjet.PNG)

A opção **Sincronização automática** (ativada por predefinição) cria o equipamento de cada nova instância a cada atualização. Se estiver desativada, crie as instâncias através do botão **Sincronizar instâncias** na página do plugin ou através do comando *Sincronizar instâncias* do servidor.

## 4. As instâncias

Cada instância torna-se um equipamento, colocado no mesmo objeto que o seu servidor. Pode renomeá-lo, movê-lo, ocultá-lo ou desativá-lo: a sincronização nunca recria um equipamento existente, mesmo que este esteja desativado.

- A remoção de um equipamento de uma instância não tem qualquer efeito no AMP. Se a sincronização automática estiver ativa, o equipamento será recriado na próxima atualização.
- Se o servidor AMP for eliminado e posteriormente recriado no Jeedom, as suas instâncias serão associadas ao novo servidor durante a sincronização (os históricos são mantidos).
- Uma instância que já não existe no AMP passa para o estado *Não encontrada no servidor AMP*.

### Comandos

| Equipamento | Comandos de informação | Comandos de ação |
| --- | --- | --- |
| Servidor AMP | Estado (OK / NOK), Mensagem, Número de instâncias, Instâncias em execução | Atualizar, Sincronizar instâncias |
| Instância | Estado (código AMP), Estado (texto), Instância ativa, Módulo, Carga da CPU, Memória utilizada / máxima, Jogadores ligados / máximo, Estado, Mensagem | Atualizar, Iniciar, Parar, Reiniciar, Encerrar |

Iniciar, Parar, Reiniciar e Encerrar atuam sobre a aplicação da instância (o servidor do jogo). Se a própria instância estiver parada no AMP, a opção **Iniciar** faz com que ela seja iniciada pelo controlador.

O comando *Estado* utiliza os códigos da AMP: 0 parado, 10 arranque, 20 em funcionamento, 30 reinício, 40 paragem em curso, 45 em modo de espera, 50 em modo de espera, 100 falha, -1 desconhecido.

A mensagem (resultado do último comando, erro de ligação...) permanece visível durante pelo menos um minuto, sendo depois apagada na atualização seguinte. O comando *Estado* mantém o resultado da última operação.

## 5. Widgets

- **Servidor AMP**: estado da ligação, número de instâncias iniciadas, botão de sincronização e tabela das instâncias com os respetivos comandos.
- **Instância**: estado, servidor, comandos disponíveis consoante o estado e os recursos (CPU, memória, jogadores) enquanto a instância está em funcionamento.

O encerramento e o encerramento forçado (Terminar) requerem uma confirmação.
