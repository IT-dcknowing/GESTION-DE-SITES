# Le connecteur MCP — brancher Claude sur GESTION-DE-SITES

*Écrit le 30/11/2026, branche `mcp-connecteur` (point 16 du plan général).*

## 1. Ce que c'est

Un **serveur MCP** (Model Context Protocol) dans l'application. Claude — Claude Code dans un
terminal, Claude Desktop, ou claude.ai dans le navigateur — s'y branche et peut alors **lire** les
données de l'application pour répondre : « quel est le CA de la semaine par ville ? », « qui nous
doit le plus ? », « quelles charges ont monté ce mois-ci ? ».

- **Lecture seule.** Aucun outil ne crée, ne modifie ni ne supprime quoi que ce soit.
- **Avec le compte de la personne.** Chaque appel porte un jeton qui désigne un compte ; Claude lit
  exactement ce que ce compte lit à l'écran : son entreprise, son périmètre (villes, ateliers, y
  compris ceux qu'il a quittés), ses habilitations. Une ville hors périmètre est **refusée**, jamais
  élargie.
- **Les montants sont exacts** (règle du 13/10) : ils partent tels que l'application les compte.

### Les outils

| Outil | Ce qu'il lit | Habilitation demandée (en plus de `mcp.utiliser`) |
|---|---|---|
| `perimetre` | le compte, ses rôles, ses villes et ateliers (avec identifiants), ce qui lui est ouvert | aucune |
| `synthese_du_rapport` | CA, encaissé, charges, résultat, impayés, fournisseurs, impôts/CNPS, trésorerie | `rapport.voir` |
| `chiffre_d_affaires` | CA total, par ville, activité, mois, semaine, matrice, plus gros clients | `rapport.voir` |
| `impayes_et_recouvrement` | reste dû, ancienneté, dix plus gros débiteurs, factures impayées une à une | `rapport.voir` |
| `charges` | charges sans doublon (caisse, saisies, suivi, FNE), classement, fournisseurs, lignes | `rapport.voir` |
| `devis_et_prospections` | devis émis, transformés, taux, par activité ; prospections | rôles des pages Devis / Prospects |
| `ecritures_comptables` | opérations et lignes du journal comptable, totaux | `comptabilite.voir` |

Les outils du rapport prennent la même période que la page Rapport : `exercice`, `semaine` (du
jeudi au mercredi, désignée par n'importe quel jour), `mois` (AAAA-MM) ou `dates` (du … au …), et
facultativement une ville, un atelier (nom ou identifiant) et une activité (Mécanique, Sinistre).

Un outil dont le compte n'a pas l'habilitation **n'apparaît pas** dans la liste, et l'appeler
quand même est refusé au serveur.

## 2. L'adresse

```
<APP_URL>/mcp/gestion
```

Par exemple `https://gestion.example.ci/mcp/gestion`. La page **Liaison MCP** affiche l'adresse
exacte, calculée sur `APP_URL` : il faut donc que `APP_URL` soit l'adresse publique, en `https`.

## 3. Trois verrous

1. **Le connecteur est ouvert pour l'entreprise** — Super admin › Intelligence artificielle ›
   section 5 « MCP » › *Activer*. Fermé par défaut.
2. **Le compte a l'habilitation `mcp.utiliser`** — le gérant l'a au départ, et lui seul ; le Super
   admin l'accorde à un rôle ou à un compte, entreprise par entreprise (même section), ou dans
   Maintenance › Habilitations.
3. **Le compte et son entreprise sont actifs.**

Les trois se relisent **à chaque appel** : fermer le connecteur, retirer l'habilitation ou
désactiver le compte coupe aussitôt les jetons déjà donnés.

## 4. Côté serveur — mise en place

Depuis le dossier de l'application, après `git pull` de la branche fusionnée :

```bash
composer install --no-dev --optimize-autoloader   # ajoute laravel/mcp et laravel/passport
php artisan app:deployer                          # migre (2 migrations additives du 30/11) et vide les caches
```

Les deux migrations sont **additives** : la table `jetons_mcp`, la colonne nullable
`entreprises.connecteur_mcp_actif`, et les cinq tables `oauth_*` de Passport. Tant qu'elles ne sont
pas passées, la page Liaison MCP et la section du Super admin le disent, et le serveur refuse tout ;
rien d'autre ne change.

### Pour claude.ai (OAuth) — une commande de plus

claude.ai ne sait pas envoyer d'en-tête : son connecteur personnalisé passe par OAuth (Passport).
Il faut des clés de signature, une fois :

```bash
php artisan passport:keys
```

Elles sont écrites dans `storage/oauth-private.key` et `storage/oauth-public.key` (déjà ignorées
par git, `/storage/*.key`). Droits conseillés : `chmod 600 storage/oauth-*.key`, propriétaire
l'utilisateur du serveur web. Sur un hébergement où `storage/` n'est pas sûr, on peut les mettre
dans le `.env` à la place :

```
PASSPORT_PRIVATE_KEY="-----BEGIN PRIVATE KEY-----
…
-----END PRIVATE KEY-----"
PASSPORT_PUBLIC_KEY="-----BEGIN PUBLIC KEY-----
…
-----END PUBLIC KEY-----"
```

Puis `php artisan app:deployer` (ou `php artisan config:clear`). La page Liaison MCP indique alors
« OAuth servi » et montre les étapes claude.ai.

**Ne jamais régénérer les clés sans raison** (`passport:keys --force`) : toutes les connexions
claude.ai tomberaient, chacun devrait se reconnecter.

### Variables `.env` facultatives

| Variable | Défaut | Rôle |
|---|---|---|
| `MCP_REDIRECT_DOMAINS` | `https://claude.ai,https://claude.com,http://localhost,http://127.0.0.1` | adresses de retour qu'un client OAuth peut déclarer |
| `MCP_AUTHORIZATION_SERVER` | `APP_URL` | émetteur OAuth annoncé |
| `PASSPORT_PRIVATE_KEY` / `PASSPORT_PUBLIC_KEY` | — | clés OAuth, à la place des fichiers |

### Ce que le serveur expose

| Adresse | Rôle |
|---|---|
| `POST /mcp/gestion` | le serveur MCP (120 appels / minute / adresse IP) |
| `GET /.well-known/oauth-protected-resource/mcp/gestion` | découverte OAuth (RFC 9728) |
| `GET /.well-known/oauth-authorization-server` | métadonnées OAuth (RFC 8414) |
| `POST /oauth/register` | enregistrement dynamique du client (RFC 7591, 10 / minute) |
| `GET/POST/DELETE /oauth/authorize` | écran « Autoriser » (session de l'application, Fortify) |
| `POST /oauth/token` | échange du code (PKCE S256) et rafraîchissement |

La connexion à l'application reste celle de Fortify : Passport ne sert que `/oauth/*` et le garde
`mcp-oauth`, lu par le seul serveur MCP. Jeton d'accès : 1 jour ; jeton de rafraîchissement : 30 jours.

## 5. Côté utilisateur

Chaque personne habilitée ouvre **Liaison MCP** (menu, à côté de Rapport). Elle y trouve l'adresse,
crée son jeton, et suit le mode d'emploi. Les étapes, pour mémoire :

### Le jeton personnel

1. Liaison MCP › *Créer un jeton personnel* : un nom (« Claude Code — portable »), une validité
   (30 j, 90 j, un an, sans expiration) › **Générer le jeton**.
2. Le jeton (`gds_mcp_…`) s'affiche **une seule fois**, avec un bouton *Copier*. La base n'en garde
   que l'empreinte SHA-256 ; personne ne peut le relire, pas même le Super admin. Perdu, il se
   révoque et se refait.
3. Un jeton par poste ou par logiciel : on révoque l'un sans couper les autres.

### Claude Code

```bash
claude mcp add --transport http --scope user gestion-de-sites <APP_URL>/mcp/gestion \
  --header "Authorization: Bearer gds_mcp_VOTRE_JETON"
```

Puis, dans Claude Code, `/mcp` : « gestion-de-sites » doit être *connected*. Pour retirer :
`claude mcp remove gestion-de-sites`, puis révoquer le jeton dans Liaison MCP.

### Claude Desktop

**Avec OAuth servi** : Paramètres › Connecteurs › *Ajouter un connecteur personnalisé*, comme
claude.ai ci-dessous (un connecteur ajouté sur claude.ai paraît aussi dans Claude Desktop).

**Avec un jeton** : Paramètres › Développeur › *Modifier la configuration*, puis dans
`claude_desktop_config.json` (Node.js nécessaire sur le poste) :

```json
{
  "mcpServers": {
    "gestion-de-sites": {
      "command": "npx",
      "args": ["-y", "mcp-remote", "<APP_URL>/mcp/gestion", "--header", "Authorization:${AUTH_HEADER}"],
      "env": { "AUTH_HEADER": "Bearer gds_mcp_VOTRE_JETON" }
    }
  }
}
```

Quitter complètement Claude Desktop et le rouvrir ; « gestion-de-sites » paraît dans le menu des
outils. (L'en-tête passe par une variable : sous Windows, une espace dans les arguments casse la
commande.)

### claude.ai (navigateur) — OAuth servi

1. claude.ai › **Paramètres › Connecteurs › Ajouter un connecteur personnalisé**.
2. Nom : `GESTION-DE-SITES` ; URL : `<APP_URL>/mcp/gestion` ; rien dans les paramètres avancés
   (claude.ai s'enregistre seul). **Ajouter**.
3. **Se connecter** : la page de connexion de GESTION-DE-SITES s'ouvre ; se connecter avec *son*
   compte, puis **Autoriser**. L'écran dit d'avance si le compte pourra s'en servir (connecteur
   fermé, habilitation manquante) et ne propose alors que *Refuser*.
4. Dans une conversation, activer « GESTION-DE-SITES » dans le menu des outils.

Sur un abonnement Team ou Enterprise, c'est le propriétaire de l'organisation claude.ai qui ajoute
le connecteur dans les réglages d'administration ; chacun s'y connecte ensuite avec son compte.

Le serveur doit être joignable depuis Internet en `https` : claude.ai l'appelle depuis ses propres
serveurs. Un environnement protégé par `ProtegerLEnvironnementDeTest` ne laisse passer que
`/mcp/gestion` et `/.well-known/*` (hors groupe `web`) ; l'écran `/oauth/authorize`, lui, est
derrière ce mot de passe — à essayer en production ou depuis le réseau local.

## 6. Super admin — la section « 5. MCP »

Super admin › Intelligence artificielle, en bas de page :

- **Activer / Désactiver** le connecteur, entreprise par entreprise (désactiver garde les jetons,
  mais les refuse tant que c'est fermé) ;
- les **jetons actifs** de l'entreprise choisie : nom, début du jeton (`gds_mcp_abcd…`), compte,
  dates, dernier appel et son adresse IP — jamais le secret — et **Révoquer** ;
- les **connexions OAuth** (claude.ai) encore ouvertes, et **Révoquer** (jetons d'accès et de
  rafraîchissement) ;
- **qui peut s'en servir** : `mcp.utiliser`, accordé ou retiré à un rôle ou à un compte, pour cette
  entreprise.

Chaque geste est un vrai POST, revérifié côté serveur, et laisse une ligne au journal d'activité.

## 7. Le code

| Fichier | Rôle |
|---|---|
| `routes/ai.php` | la route `/mcp/gestion` et les routes OAuth de `laravel/mcp` |
| `app/Http/Middleware/AuthentifierLeConnecteurMcp.php` | jeton personnel ou OAuth → compte, entreprise, trois verrous |
| `Modules/Noyau/app/Mcp/ServeurGestion.php` | le serveur et ses instructions |
| `Modules/Noyau/app/Mcp/Outils/*` | les sept outils (base commune `OutilDeLecture`) |
| `Modules/Noyau/app/Mcp/Support/ConnecteurMcp.php` | verrous, création / révocation des jetons, OAuth |
| `Modules/Noyau/app/Mcp/Modeles/JetonMcp.php` | le jeton (empreinte seule) |
| `Modules/Superviseur/resources/views/pilotage/liaison-mcp.blade.php` | la page Liaison MCP |
| `Modules/SuperAdmin/app/Http/Controllers/ConnecteurMcpController.php` | activer, révoquer |
| `resources/views/mcp/autoriser.blade.php` | l'écran « Autoriser » d'OAuth |
| `config/mcp.php`, `config/auth.php` (garde `mcp-oauth`) | réglages |
| `tests/Feature/LeConnecteurMcpTest.php` | les épreuves, OAuth de bout en bout compris |

Pour ajouter un outil : une classe dans `Modules/Noyau/app/Mcp/Outils/` qui étend
`OutilDeLecture` (ou `LectureDuRapport`), avec `autorise()` et `lire()`, puis l'inscrire dans
`ServeurGestion::$tools`. Un outil qui **écrit** est une autre décision (point 17 du plan) : il
demandera sa propre habilitation et une confirmation.
