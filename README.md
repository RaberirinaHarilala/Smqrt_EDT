# Smart EDT — LTA Ampefiloha

Application de gestion et de génération d’emplois du temps pour un centre de formation à Madagascar. Interface française, fuseau `Indian/Antananarivo`.

## Stack

Laravel **12**, PHP **8.3+**, MySQL **8+**, Filament **3**, Livewire **3**, Tailwind CSS **4**, Vite, Laravel Queue (base de données), `openai-php/laravel`, Laravel Excel et DomPDF.

## Installation

Prérequis : PHP 8.3 avec `pdo_mysql`, `pdo_sqlite` (tests), `mbstring`, `intl`, `bcmath`, `zip`, `gd`, `xml`, `dom`, `fileinfo`, `curl`, Composer 2, Node 22, MySQL 8. Créer une base **vide** `smart_edt` et un compte MySQL dédié.

```bash
cp .env.example .env
# Renseigner DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME et DB_PASSWORD.
# Renseigner OPENAI_API_KEY et éventuellement OPENAI_MODEL.
composer install
php artisan key:generate
php artisan migrate
php artisan smart-edt:admin
npm ci
npm run build
php artisan serve --host=0.0.0.0 --port=8000
```

Dans un **deuxième terminal** :

```bash
php artisan queue:work --tries=1 --timeout=180 --sleep=1
```

Ouvrir `/admin/login`, puis `/dashboard`. Aucune inscription publique ni compte avec un mot de passe par défaut. `smart-edt:admin` demande un mot de passe masqué. `make:filament-user` ne confère **pas** le rôle administrateur : utiliser la commande dédiée.

`DB_QUEUE_RETRY_AFTER=240` doit rester supérieur au délai du worker. `QUEUE_CONNECTION=database` est nécessaire pour ne pas bloquer l’interface. Un worker doit être supervisé et relancé avec `php artisan queue:restart` après déploiement. Les notifications sont également mises en file et envoyées après commit.

En production : `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://…`, HTTPS, `SESSION_SECURE_COOKIE=true`, serveur web pointant sur `public/`, puis `php artisan optimize`. Configurer correctement les proxys de confiance dans l’infrastructure de déploiement. Pour une prévisualisation distante, construire les assets avec `npm run build` et servir Laravel sur `0.0.0.0` : aucune URL API localhost n’est codée côté navigateur.

> **État des vérifications dans l’environnement de création** : `npm ci`/`npm run build` et analyse syntaxique statique PHP réussis. PHP et Composer ne sont pas disponibles dans cet environnement : les migrations, la résolution Composer, les vues Blade à l’exécution et les tests PHPUnit n’y ont pas été exécutés. Le dépôt ne contient donc pas de `composer.lock` validé. Exécuter les commandes ci-dessous avant une démonstration et versionner le lock obtenu dans votre environnement cible. Le workflow GitHub Actions fourni exécute l’installation et les tests ; aucun résultat de CI n’est présumé.

## Parcours de démonstration avec vos vraies données

1. Dans Filament (`/admin`), créer les **salles**, **formateurs**, **classes**, **matières**, puis les **créneaux** du lundi au samedi. Aucun horaire ni personne fictive n’est injecté dans l’application.
2. Renseigner les **besoins pédagogiques** : formateur, classe, matière, séances par semaine, durée et éventuellement type de salle. Une séance doit correspondre exactement à un créneau disponible de cette durée.
3. Ajouter les **contraintes** et choisir une semaine dans le tableau de bord.
4. Cliquer sur **Générer l’EDT** (moteur PHP, sans OpenAI). L’ancien planning reste intact si aucune solution complète n’est trouvée.
5. Consulter `/edt`, filtrer par classe/formateur, exporter en Excel ou PDF.
6. Essayer **Optimiser avec l’IA**, `/assistant` ou une génération IA dans `/edt`. Examiner le résultat, puis confirmer explicitement les modifications.
7. Importer un fichier dans `/imports`. Le nettoyage est asynchrone ; consulter les données corrigées et les erreurs avant de confirmer l’ajout.
8. Dans `/conflits`, expliquer un conflit existant via une modale présentant trois solutions. Un EDT correctement généré affiche naturellement zéro conflit : ne pas ajouter de faux conflits pour la démo.

## Fichiers dans l’ordre demandé

### 1. Migrations

- `database/migrations/0001_*` : utilisateurs, sessions, cache et queue.
- `database/migrations/2026_12_11_000001_create_smart_edt_tables.php` : les neuf tables métier demandées, ainsi que `besoins`, `ai_tasks` et `notifications`.
- `classes.salle_principale` est une FK nullable vers `salles.id` ; `contraintes.creneau` une FK nullable vers `creneaux.id`.
- `cours.semaine` est la **date du lundi** (pas un numéro de semaine ambigu entre années).
- FK restrictives sur les référentiels utilisés et index uniques sur semaine/créneau/ressource. Les index ne suffisent pas pour des créneaux qui se chevauchent : le service métier les contrôle séparément.

### 2. Modèles et relations

`app/Models/{Formateur,Classe,Salle,Matiere,Creneau,Cours,Contrainte,Besoin,AiLog,Import,AiTask,User}.php` : relations Eloquent, casts, fillable explicites. L’accès métier et Filament est réservé à `users.is_admin` via une Gate et `FilamentUser`.

### 3. Service IA complet

`app/Services/AIService.php` :

| Méthode | Cas | Usage |
|---|---|---|
| `assistantChat` | assistant | Proposer des déplacements et contraintes |
| `expliquerConflit` | conflit | Explication, gravité, trois solutions et recommandation |
| `optimiserEDT` | optimiseur | Score, anomalies et suggestions |
| `nettoyerImport` | import | Nettoyage, anomalies et confiance |
| `genererEDTParIA` | generateur | Proposition de planning complet |
| `chatbotFAQ` | chatbot | Question sur l’EDT d’un formateur sélectionné |
| `genererNotification` | notification | Rédaction d’une notification à partir d’un avant/après |

`askAI($systemPrompt, $userPrompt, …)` centralise le prompt commun, le mode JSON, le décodage strict, la validation du schéma et **au maximum deux tentatives**. Chaque tentative, y compris une erreur réseau, laisse un `ai_logs`. Une réponse invalide n’est jamais enregistrée dans `reponse_ia` ; seuls le statut et le type d’erreur le sont. Les IDs structurés de l’assistant et du générateur sont vérifiés contre le contexte avant journalisation de succès. Une réponse `{possible:false, raison:…}` est acceptée sans tentative inutile.

**Contrat structuré volontairement renforcé** : les actions et propositions utilisent `formateur_id`, `classe_id`, `matiere_id`, `salle_id`, `creneau_id` plutôt que des noms ambigus. Le contexte fournit les noms et les créneaux correspondants. Les solutions textuelles et les suggestions IA restent consultatives : seul le moteur déterministe autorise une modification. Le texte libre d’un LLM ne peut pas être garanti exempt d’erreurs par un simple prompt.

`ContextService` fournit les données BDD et retire les coordonnées des formateurs du contexte général. La clé reste exclusivement côté serveur. Les tâches asynchrones reçoivent explicitement l’auteur pour journaliser `user_id` sans dépendre d’une session HTTP dans le worker.

### 4. Contrôleurs, requêtes et services

- `Http/Controllers/ExportController` : contrôleur fin pour Excel, PDF et données JSON.
- `Http/Requests/WeekRequest` : autorisation et validation du lundi demandé.
- `Http/Resources/CourseResource` : sérialisation des cours et relations.
- `Services/ScheduleService` : contrôles déterministes, détection, génération par retour arrière borné, déplacements et publication transactionnelle.
- `Services/AssistantActionService` : confirmation propriétaire, transaction, revalidation et protection contre une double application.
- `Services/ImportService`, `TrainerSheet`, `ScheduleExport` : parsing, confirmation transactionnelle et exports.
- `Jobs/RunAiTask`, `Jobs/CleanImport` : traitements longs avec états, erreurs et délais.
- `Observers/CoursObserver`, `Notifications/CourseChanged` : notifications internes pour les administrateurs et le compte utilisateur dont l’e-mail correspond au formateur concerné.

Les notifications de changement utilisent un texte déterministe pour fonctionner sans OpenAI et ne pas envoyer de données inutilement. `genererNotification()` est disponible pour enrichir ce texte, mais **n’est pas appelé automatiquement** lors de chaque changement.

### 5. Vues Filament / Livewire

- `app/Filament/Resources/*Resource.php` et leurs pages : CRUD formateurs, classes, salles, matières, créneaux, besoins et contraintes.
- `app/Providers/Filament/AdminPanelProvider.php` : connexion et panneau `/admin`.
- `app/Livewire/Workspace.php` : composant d’orchestration, actions protégées, validation, téléversement privé, suivi par polling et limitation des demandes IA.
- `resources/views/components/layout.blade.php` : navigation responsive et shell.
- `resources/views/livewire/*` : tableau de bord, grille, chat/historique, imports, conflits et modale.
- `resources/views/exports/schedule.blade.php` : document PDF.
- `resources/css/app.css` : Tailwind et interface responsive ; pas de CDN ni de dépendance réseau pour les polices.

### 6. Routes

`routes/web.php` : `/dashboard`, `/edt`, `/assistant`, `/imports`, `/conflits`, `/exports/excel`, `/exports/pdf`, `/donnees/cours`. Toutes les données métier exigent une session et le rôle administrateur. Exports et JSON attendent `?semaine=AAAA-MM-JJ`, un lundi valide. `/` redirige vers le tableau de bord, `/login` vers Filament.

## Règles du moteur

- Chevauchements réels des intervalles horaires, même si les deux IDs de créneau sont différents ; deux cours adjacents sont autorisés.
- Pas de double réservation d’un formateur, d’une salle **ni d’une classe**.
- Au plus 8 heures par jour, respect du plafond hebdomadaire, formateur actif, salle assez grande, durée positive et fin au plus tard à 18h.
- `interdire` et `obliger` sont bloquantes. `obliger` restreint les cours du périmètre au jour/créneau sélectionné ; ce n’est pas la création d’une nouvelle séance. Plusieurs contraintes bloquantes s’appliquent conjointement.
- `preferer` et `eviter` guident l’ordre de recherche selon la priorité ; elles ne rendent pas un EDT impossible.
- Une contrainte sans formateur/classe s’applique globalement ; sans jour/créneau, elle s’applique à tous les horaires. Utiliser prudemment « interdire » sans périmètre temporel.
- Recherche limitée à 50 000 nœuds : un échec ne prouve pas mathématiquement l’impossibilité d’un grand problème. Les préférences ne bénéficient pas d’une garantie d’optimum global.
- Génération atomique : aucune publication partielle. Les besoins doivent être intégralement couverts, sans séance supplémentaire, pour une publication IA.
- Verrouillage transactionnel des formateurs commun aux écrivains métier et index uniques en dernier rempart. Les modifications directes en SQL contournent ces garanties ; après des changements de référentiel (capacité, horaires, etc.), relancer la détection/génération.
- La grille affiche les intervalles configurés ; un créneau long constitue une ligne et non un bloc fusionné sur plusieurs lignes horaires.

## Import Excel / CSV

L’import opérationnel de cette version concerne les **formateurs**, pas l’ensemble des référentiels ni les cours. Une feuille, **200 lignes maximum**, **8 colonnes**, **2 Mo**. Les fichiers restent dans le disque privé `local`, jamais sous `public/`.

En-têtes :

```text
nom,prenom,matricule,email,telephone,specialite,max_heures_semaine,actif
```

Les corrections doivent être relues ; les e-mails proposés doivent exister dans le fichier source (aucune identité inventée par l’IA). Une ligne sans identité exploitable doit être signalée. Les doublons e-mail/matricule en BDD ou dans le fichier bloquent **toute la confirmation** ; pas d’écrasement silencieux. Les lignes rejetées ne sont pas importées. Modifier le fichier source et le réimporter si nécessaire. L’export Excel force toutes les cellules en texte contre l’injection de formules.

Le prompt du nettoyeur prend également en compte les variantes de jours/heures si présentes, mais la persistance d’un import de cours n’est pas implémentée : les créneaux et besoins se gèrent dans Filament.

## Sécurité et confidentialité

- CSRF, sessions Laravel, accès administrateur, validation serveur, confirmation propriétaire des imports/propositions, contrôles référentiels et transactions.
- Les sorties IA sont affichées avec l’échappement Blade (pas de HTML/Markdown non fiable interprété).
- Les prompts et réponses valides sont journalisés comme demandé : ils peuvent contenir des données personnelles. Avant d’activer OpenAI, obtenir l’accord approprié du centre, définir une durée de conservation, limiter l’accès BDD, sécuriser les sauvegardes et purger les fichiers d’import/logs selon votre politique.
- Les imports transmettent les données du fichier à OpenAI. Ne pas fournir de données sensibles inutiles. Les secrets ne doivent jamais être versionnés.
- L’IA ne garantit ni disponibilité ni exactitude ; une clé manquante ne bloque pas les CRUD, le moteur PHP ou les exports. Les traitements IA échouent proprement, avec message utilisateur et log.

## Tests et vérifications

```bash
composer validate --no-check-lock
npm ci && npm run build
php artisan test
php artisan route:list
php artisan view:cache
# À exécuter également sur une base MySQL de test dédiée, jamais celle de production :
DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_DATABASE=smart_edt_test DB_USERNAME=... DB_PASSWORD=... php artisan test
```

Les tests utilisent par défaut SQLite en mémoire et un client OpenAI simulé : aucun appel facturé. Couverture écrite : accès invité/non-admin, rendu des pages vides, semaines invalides, génération, chevauchements réels, conservation de l’ancien planning en cas d’échec, capacités, besoins manquants, fin après 18h, plafond quotidien, déplacement atomique, reprise JSON, validation de schéma, références inventées, journalisation des erreurs, file d’attente, import atomique/propriétaire et double application. Les scénarios concurrentiels sous MySQL et la revue visuelle en navigateur restent à vérifier dans l’environnement cible.
