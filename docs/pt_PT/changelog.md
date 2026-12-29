# Registo de alterações do plugin cubecoders

>**IMPORTANTE**
>
>Se não houver informações sobre a atualização, isso significa que esta diz respeito apenas à atualização da documentação, da tradução ou do texto.

# 08/12/2026 (beta)

>**IMPORTANTE**
>
>Cada instância do servidor de jogo torna-se um equipamento independente, criado através da sincronização do servidor AMP. A atualização elimina os antigos comandos de instância do equipamento do servidor (`start-<id>`, `status-<id>`...) : atualize os cenários que os utilizam com os comandos dos novos equipamentos de instância.

- dois tipos de equipamentos, seguindo o modelo do plugin Snapmaker: **servidor AMP** (adicionado a partir da página do plugin) e **instância** (criada pela sincronização)
- sincronização automática (opção do servidor) ou manual (botão na página do plugin, comando do servidor); as instâncias de um servidor eliminado são associadas ao servidor recriado
- Uma única chamada ao painel AMP atualiza o servidor e todas as suas instâncias; todos os alvos AMP são tidos em conta (e não apenas o primeiro)
- novos comandos de instância: estado em texto, instância ativa, carga da CPU, memória, jogadores
- um widget por tipo (servidor/instância) construído a partir de fragmentos comuns; comandos sugeridos consoante o estado da instância; confirmação antes do encerramento e encerramento forçado
- inicialização, pelo controlador, de uma instância paralisada no AMP
- A sessão AMP já não é registada na configuração do equipamento (já não é guardada a cada atualização)
- traduções: todos os textos passam pelo mecanismo do Jeedom, incluindo os nomes dos comandos e as mensagens
- eliminação dos comandos de pausa/retoma: o método Pause não existe na API AMP
- Jeedom 4.4, no mínimo

# 20/04/2024

- publicação do plugin
