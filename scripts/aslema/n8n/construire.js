// node scripts/aslema/n8n/construire.js : assemble aslema-chat.json à partir des deux scripts, prêt à importer dans n8n.
const fs = require('fs');
const path = require('path');
const lire = f => fs.readFileSync(path.join(__dirname, f), 'utf8');
const SITE = process.argv[2] || 'http://127.0.0.1/Esprit-PW-2A6-2026-ETounsi/index.php';
const noeud = (name, type, typeVersion, x, y, parameters, plus = {}) =>
  ({ id: name.toLowerCase().normalize('NFD').replace(/[^a-z]+/g, '-'), name, type: 'n8n-nodes-base.' + type, typeVersion, position: [x, y], parameters, ...plus });
const vers = node => ({ node, type: 'main', index: 0 });

const workflow = {
  id: 'aslemaChatETounsi',
  name: 'E-Tounsi — Aslema (réponse vérifiée)',
  active: false,
  nodes: [
    noeud('Question du site', 'webhook', 2.1, 0, 0, { httpMethod: 'POST', path: 'aslema-chat', responseMode: 'responseNode', options: {} }, { webhookId: 'aslema-chat' }),
    noeud('Lire le contexte', 'httpRequest', 4.2, 220, 0, {
      url: SITE + '?page=aslema-contexte', sendHeaders: true,
      headerParameters: { parameters: [{ name: 'X-Aslema-Jeton', value: '={{ $json.body.jeton }}' }] },
      options: { timeout: 10000, response: { response: { neverError: true, responseFormat: 'json' } } },
    }),
    noeud('Jeton valide ?', 'if', 2.2, 440, 0, { conditions: {
      options: { caseSensitive: true, leftValue: '', typeValidation: 'loose', version: 2 }, combinator: 'and',
      conditions: [{ id: 'contexte', leftValue: '={{ $json.contexte }}', rightValue: '', operator: { type: 'string', operation: 'notEmpty', singleValue: true } }] }, options: {} }),
    noeud('Préparer la consigne', 'code', 2, 660, -100, { jsCode: lire('preparer.js') }),
    noeud('Ollama rédige', 'httpRequest', 4.2, 880, -100, {
      method: 'POST', url: 'http://127.0.0.1:11434/api/chat', sendBody: true, specifyBody: 'json', jsonBody: '={{ JSON.stringify($json) }}', options: { timeout: 110000 },
    }),
    noeud('Contrôler la réponse', 'code', 2, 1100, -100, { jsCode: lire('controler.js') }),
    noeud('Répondre au site', 'respondToWebhook', 1.4, 1320, -100, { respondWith: 'json', responseBody: '={{ JSON.stringify($json) }}', options: {} }),
    noeud('Refuser', 'respondToWebhook', 1.4, 660, 120, { respondWith: 'json', responseBody: '{"erreur":"Accès refusé."}', options: { responseCode: 403 } }),
  ],
  connections: {
    'Question du site': { main: [[vers('Lire le contexte')]] },
    'Lire le contexte': { main: [[vers('Jeton valide ?')]] },
    'Jeton valide ?': { main: [[vers('Préparer la consigne')], [vers('Refuser')]] },
    'Préparer la consigne': { main: [[vers('Ollama rédige')]] },
    'Ollama rédige': { main: [[vers('Contrôler la réponse')]] },
    'Contrôler la réponse': { main: [[vers('Répondre au site')]] },
  },
  // Les exécutions ne sont pas gardées : elles contiendraient les dossiers des citoyens.
  settings: { executionOrder: 'v1', saveDataSuccessExecution: 'none', saveDataErrorExecution: 'none', saveManualExecutions: false, saveExecutionProgress: false },
};
fs.writeFileSync(path.join(__dirname, 'aslema-chat.json'), JSON.stringify(workflow, null, 2) + '\n');
console.log(workflow.nodes.length + ' nœuds écrits dans aslema-chat.json');
