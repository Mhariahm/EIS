# Plan de dynamisation du site EIS

*Excellence International Schools, 29 novembre 2026*

## 1. Objectif

Permettre au personnel de l'école de modifier les contenus du site **sans toucher au code**, depuis un espace d'administration, en conservant le design, les contenus valides et le référencement.

**Inclus :** site public, espace d'administration, médias, messages de contact, newsletter (collecte des inscriptions), traductions, SEO.

**Exclu :** élèves, notes, paiements, portail des parents et emprunts de livres (`admin-platform-prompt.md`). C'est un autre produit, qui traite des données sensibles de mineurs. Il aura son propre projet, après celui-ci.

**Le projet est réussi si :**

- un membre du personnel publie une actualité avec photo en moins de 5 minutes, sans aide ;
- chaque contenu de la section 4 se modifie dans l'administration ;
- les pages gardent le même rendu sur mobile, tablette et ordinateur, hors corrections validées ;
- chaque ancienne adresse `.html` encore utile redirige (301) vers sa nouvelle page ;
- chaque message de contact envoyé par le formulaire est enregistré, même si l'e-mail de notification échoue.

## 2. État des lieux

Le site compte 6 pages HTML, un fichier `style.css` de 4 144 lignes et du JavaScript intégré à chaque page. L'en-tête, le pied de page et une bonne partie du JavaScript sont dupliqués. Il n'y a ni serveur applicatif ni base de données.

| Page | Accessible depuis le menu ou le pied de page des pages publiques | Contenu |
|---|---|---|
| `index.html` | Oui | Accueil, 3 programmes, présentation, citation du directeur, 2 actualités et 1 vidéo, contact, carte |
| `academic-calendar.html` | Oui | Année 2025-2026 : trimestres, jours fériés, vacances (onglet des examens masqué) |
| `admissions.html` | Oui | Étapes, classes, documents (frais et formulaire masqués) |
| `faculty-directory.html` | Non, mais présente dans le sitemap | 10 fiches avec **la même photo** |
| `partnerships.html` | Non, mais présente dans le sitemap | Al-Azhar, UNESCO, Microsoft, etc. |
| `library-catalog.html` | Non, mais présente dans le sitemap | Recherche simulée par une fenêtre `alert()` |

**Les problèmes T1, T7 et T8 sont corrigés, la note C4 et le texte masqué C9 sont retirés, et le sitemap ne contient plus les 3 pages hors menu (lot 0, 29/11/2026).** Cette section décrit la situation avant ces corrections.

### Problèmes techniques

| # | Constat | Conséquence | Lot |
|---|---|---|---|
| T1 | Les 5 pages internes chargent `Style.css` et pointent vers `Index.html`. Les fichiers s'appellent `style.css` et `index.html`. | Invisible sur ce Mac. **Sur un serveur Linux sensible à la casse, ces pages perdent leur style et leurs liens vers l'accueil sont cassés.** | 0 |
| T2 | La newsletter affiche une coche, mais n'enregistre rien. | Les inscriptions sont perdues. | 5 |
| T3 | Le contact ouvre WhatsApp ou la messagerie du visiteur (`mailto:`), sans rien enregistrer. | L'école n'a aucun suivi des demandes. | 5 |
| T4 | La traduction EN/FR n'existe que sur l'accueil, et seulement en partie. Elle se fait en JavaScript, sans adresse propre. | Le français n'est pas référencé correctement. L'arabe n'est pas traduit. | 6 |
| T5 | Il reste de 7 à 14 liens `href="#"` par page (réseaux sociaux, mentions légales, « View All Events »). Sur l'accueil, ils provoquent aussi une erreur dans le script de défilement. | Les liens ne mènent nulle part. | 1 à 5 |
| T6 | Des images sont en double sous plusieurs noms. Certaines extensions sont fausses (`Img_12.avif` est un JPEG, `logo_School.jpg` un PNG). `Logo-vert.png` pèse 1,7 Mo. | Les pages sont lourdes et les types de fichiers incorrects. | 1 à 3 |
| T7 | `README.md` est en UTF-16. | Git le traite comme un fichier binaire. | 0 |
| T8 | La nouvelle adresse e-mail, plus longue, dépasse du pied de page à 375 px. | La page s'élargit et le bouton du menu sort de l'écran. | 0 |

### Contenus à faire valider par l'école

Ces points ne doivent pas être importés en base sans validation.

| # | Constat | Question pour l'école |
|---|---|---|
| C1 | L'accueil annonce « Pre-K à 8th Grade ». Les admissions annoncent « Nursery à SSS 3 ». | Quels niveaux sont proposés, et sur quel campus ? |
| C2 | Le campus du Nigeria affiche l'adresse et le téléphone d'Abidjan. | Quelles sont ses vraies coordonnées ? |
| C3 | Le calendrier indique une fête nationale le 1er octobre (Nigeria) ; celle de la Côte d'Ivoire est le 7 août. Les admissions citent BECE, WAEC et NECO, des examens passés au Nigeria. | **Quels contenus concernent quel campus ?** |
| C4 | Les données SEO déclarent une note de **4,8/5 pour 150 avis**, alors qu'aucun avis n'est affiché. | Retirer cette note dès le lot 0, car elle est contraire aux règles de Google sur les avis. |
| C5 | Les coordonnées GPS du SEO (5,3600 ; −4,0083) ne correspondent pas à la carte (environ 5,44 ; −4,04). | Quelle est la position exacte ? |
| C6 | Les partenaires et les fiches du personnel semblent être des exemples. | Sont-ils réels, et les personnes et organismes cités ont-ils donné leur accord ? Sinon, ne pas les publier. |
| C7 | Le calendrier s'arrête à 2025-2026 et les actualités datent de 2024. | Fournir le calendrier 2026-2027 et des actualités récentes. |
| C8 | « 500+ élèves, 50+ enseignants, 15+ ans », « 100 % Graduation Rate » | Ces chiffres sont-ils exacts ? |
| C9 | L'accueil contient un bloc de texte masqué, destiné aux moteurs de recherche. | Le supprimer au lot 0 et reprendre les informations utiles dans du texte visible, une fois validées (lot 3). |
| C10 | Les adresses e-mail ont changé de domaine. | Les nouvelles adresses sont-elles actives ? |
| C11 | Les icônes des réseaux sociaux n'ont pas de lien. | Quels sont les liens officiels ? |
| C12 | Le calendrier 2025-2026 contient des dates contradictoires. | Quelles sont les bonnes dates ? (détail dans le [questionnaire](questions-ecole.md)) |
| C13 | Les admissions demandent de remplir un formulaire en ligne qui n'existe plus. | Comment les familles doivent-elles s'inscrire ? |

## 3. Architecture retenue

**Une seule application Laravel : Blade pour le site public, Filament pour l'administration.**

```
Visiteur ───► Pages Blade (HTML/CSS actuels) ──┐
                                               ├──► Modèles Eloquent ──► Base de données
Personnel ──► /admin (Filament, connexion) ────┘                    └──► Médias (disque)
```

Les prompts du dépôt proposent une API Laravel et un tableau de bord React ou Vue séparé. Je ne retiens pas cette option :

| Critère | Laravel + Blade + Filament (retenu) | API + React/Vue |
|---|---|---|
| Applications à maintenir | 1 | 2, plus l'intégration du site public |
| Écrans d'administration | Formulaires, tableaux et envoi de fichiers fournis par Filament | À développer |
| SEO | HTML complet généré par le serveur | Rendu serveur à prévoir pour le site public |
| Design actuel | Le HTML et le CSS sont repris tels quels | Dépend de l'intégration choisie |
| Authentification | Session Laravel | Sanctum, CORS et sous-domaines à configurer |

Si une application mobile devient nécessaire, une API pourra s'appuyer sur les mêmes modèles. Les prompts restent utiles comme **inventaire des besoins**, mais leur architecture et leur schéma sont remplacés par ce plan.

### Outils

Dernières versions relevées sur Packagist le 29/11/2026. Les contraintes déclarées sont compatibles sur le papier ; l'installation du lot 1 le confirmera. `composer.lock` fixera ensuite les versions.

| Besoin | Choix |
|---|---|
| Langage et framework | **PHP 8.4 minimum** (requis par plusieurs paquets Spatie ; 8.5 sur ce poste), **Laravel 13** |
| Administration | **Filament 5** |
| Base de données | **MySQL 8.4** en production et dans l'intégration continue ; **MySQL 8.0.33 (DBngin)** en local (choix confirmé le 30/11/2026). |
| Traductions | `spatie/laravel-translatable` 6 et `lara-zeus/spatie-translatable` 2 |
| Images | `spatie/laravel-medialibrary` 11 et son plugin Filament (WebP, plusieurs tailles) |
| Rôles | `spatie/laravel-permission` 8 et des policies Laravel |
| Historique | `spatie/laravel-activitylog` 5 |
| Sitemap et sauvegardes | `spatie/laravel-sitemap` 8, `spatie/laravel-backup` 10 |
| CSS et JavaScript | `style.css` conservé, JavaScript regroupé, fichiers compilés par Vite. Pas de refonte graphique. |

Redis n'est pas nécessaire au départ : le cache et la file d'attente utiliseront la base de données.

### Hébergement mutualisé

Choix confirmé le 30/11/2026, avec MySQL 8.4. L'offre reste à préciser. L'architecture ne change pas, mais l'exploitation s'adapte :

| Sujet | Solution |
|---|---|
| Base de données | MySQL 8.4 en production et dans l'intégration continue, MySQL 8.0.33 en local. **L'intégration continue doit passer avec MySQL 8.4 avant chaque mise en ligne**, car les deux versions peuvent se comporter différemment. MySQL 8.0 n'est plus maintenu par Oracle depuis avril 2026. |
| File d'attente | Pas de worker permanent. Une tâche cron lance le planificateur, qui traite la file avec `queue:work --stop-when-empty` et une durée limitée, sans exécutions simultanées. Les e-mails partent donc avec un léger délai. |
| Compilation | Vite et Composer s'exécutent dans l'intégration continue. Le serveur reçoit `vendor/` (sans les paquets de développement) et `public/build/` : Node.js n'y est pas nécessaire. |
| Dossier public | Le domaine doit pointer vers `public/`. **Ne jamais placer tout le projet dans un dossier accessible par le web** : `.env` et le code pourraient être exposés. |
| Images | Les versions WebP sont créées par la file d'attente, avec des limites de taille adaptées à la mémoire disponible. |
| Sauvegardes | Copie quotidienne de la base et des médias vers un stockage externe. La solution dépend des outils autorisés, comme `mysqldump`. |
| Déploiement | Par SSH, avec plusieurs versions et un retour en arrière si l'offre le permet. |

**À vérifier auprès de l'hébergeur**

Indispensable :

- [ ] PHP 8.4 ou plus, **pour le web, SSH et cron**
- [ ] MySQL 8.4 (version annoncée) : à vérifier sur le serveur avec `SELECT VERSION();`. Le résultat doit commencer par `8.4` et ne pas contenir « MariaDB ».
- [ ] Extensions PHP : celles requises par Laravel, et `curl`, `exif`, `gd` (avec WebP), `intl`, `zip` et `pdo_mysql`
- [ ] Domaine dirigé vers le dossier `public/`
- [ ] Tâches cron : idéalement toutes les minutes, toutes les 5 minutes au maximum
- [ ] Accès SSH (pour les migrations et le déploiement)
- [ ] HTTPS, et envoi d'e-mails par SMTP authentifié avec SPF, DKIM et DMARC

À préciser :

- [ ] `memory_limit` : **256 Mo au minimum, y compris pour cron**. Durée d'exécution maximale. Taille d'envoi : 8 Mo par fichier et 16 Mo par requête au minimum.
- [ ] Espace disque, limite du nombre de fichiers (inodes) et quota d'e-mails
- [ ] Liens symboliques, fonction `proc_open` et outils de sauvegarde de la base
- [ ] Sous-domaine et base séparés pour la préproduction
- [ ] Pays d'hébergement des données

Sans PHP 8.4, cron ou dossier `public/` configurable, il faut **choisir une autre offre**. Sans SSH, il faut d'abord prévoir une autre méthode sûre pour les migrations.

### Organisation du dépôt

Laravel s'installe à la racine et son dossier public est `public/`. Les pages actuelles vont dans `legacy/` pour servir de **référence visuelle**. Ce dossier n'est pas public et sera supprimé après la mise en ligne.

```
app/Models/  app/Filament/  app/Http/Controllers/
resources/views/{layouts,components,pages}/   resources/{css,js}/
database/{migrations,factories,seeders}/      lang/{en,fr}/
tests/Feature/   docs/   legacy/   public/
```

Le dossier contient déjà des fichiers. Laravel sera donc créé dans un dossier temporaire, puis intégré sur une branche dédiée. `README.md` et les autres fichiers existants ne seront pas écrasés.

## 4. Modèle de données

Les champs marqués 🌐 sont traduisibles (JSON par langue) **dès la première migration**, pour éviter une reprise des données au lot 6.

| Table | Champs principaux | Utilisation |
|---|---|---|
| `campuses` | name 🌐, slug, country, address 🌐, phones, email, admissions_email, whatsapp, hours 🌐, latitude, longitude, map_url, is_primary, is_published | Contact, pied de page, SEO |
| `settings` | key (unique), value (JSON) | Nom, devise 🌐, textes du pied de page 🌐, réseaux sociaux, e-mail de notification |
| `pages` | key (unique), content 🌐 (JSON : titres, textes et référencement), is_published | Textes propres à chaque page : accueil, présentation, introductions, pages légales |
| `programs` | slug, title 🌐, excerpt 🌐, description 🌐, features 🌐, image_alt 🌐, icon, position, is_published | Programmes et fenêtres de détail |
| `stats` | label 🌐, value, position, is_published | Chiffres clés |
| `testimonials` | quote 🌐, author_name, author_role 🌐, position, is_published | Témoignages |
| `news_categories` | name 🌐, slug | Filtre des actualités |
| `posts` | category_id, author_id, type (`news`, `event`, `video`), slug, title 🌐, excerpt 🌐, body 🌐, image_alt 🌐, event_starts_at, event_ends_at, event_location 🌐, youtube_id, is_featured, status, published_at | Actualités, événements et vidéos |
| `gallery_albums` | slug, title 🌐, position, is_published | Albums de la galerie |
| `gallery_photos` | album_id, alt 🌐, caption 🌐, position | Photos de la galerie ; fichiers dans `media` |
| `academic_years` | campus_id, label, starts_on, ends_on, is_confirmed, is_current, is_published | Calendrier par campus |
| `academic_terms` | academic_year_id, name 🌐, starts_on, ends_on, is_confirmed | Trimestres |
| `calendar_events` | academic_year_id, academic_term_id (facultatif), type (`key_date`, `period`, `activity`, `holiday`, `break`, `exam`), category (facultatif), title 🌐, description 🌐, starts_on, ends_on, is_tentative, is_confirmed | Dates clés, périodes, activités, jours fériés, vacances, examens |
| `grade_levels` | name 🌐, subtitle 🌐, description 🌐, icon, position, is_published | Classes |
| `campus_grade_level` | campus_id, grade_level_id | Classes proposées par campus |
| `admission_items` | campus_id (vide = tous), type (`step`, `document`, `next_step`), title 🌐, description 🌐, items 🌐, position, is_published | Étapes, documents et suite de l'admission |
| `contact_messages` | campus_id (facultatif), name, email, phone, category, subject, message, channel, status, handled_by, handled_at, notified_at, notification_failed_at | Messages reçus |
| `newsletter_subscribers` | email (unique), locale, token_hash, token_created_at, confirmed_at, unsubscribed_at | Newsletter, avec confirmation par e-mail |

S'y ajoutent les tables de Laravel et des paquets : `users`, `media`, rôles et permissions, `activity_log`, tâches et cache.

**Règles à respecter**

- **Publication :** un article est public si `status = published` **et** si `published_at` est passé. Cette règle est écrite une seule fois, dans un scope. La publication programmée ne dépend donc pas d'une tâche planifiée.
- **Année en cours :** une seule année par campus. Le changement se fait dans une transaction et une contrainte en base l'impose. Avec MySQL, il s'agit d'une colonne générée avec un index unique.
- **Dates :** elles sont stockées comme de vraies dates et mises en forme selon la langue. Deux jours fériés non consécutifs, comme « 20 & 23 mars », donnent deux enregistrements.
- **Contenu structuré :** `pages.content` suit une structure fixe par page. Ce n'est pas un constructeur de pages libre, qui risquerait de casser le design.
- **Images :** les images informatives ont un texte alternatif obligatoire ; les images décoratives ont un texte alternatif vide.
- **Affichage :** une section sans contenu publié ne s'affiche pas.

### Rôles

| Rôle | Droits |
|---|---|
| Administrateur | Tout : utilisateurs, réglages, campus, historique, export des abonnés |
| Éditeur | Contenus, publication et médias |
| Secrétariat | Messages de contact, calendrier et admissions (dont les textes de ces deux pages) |

Il n'y a pas d'inscription publique : l'administrateur crée les comptes. La double authentification est obligatoire pour les administrateurs. Les policies contrôlent chaque action côté serveur ; masquer un bouton ne suffit pas.

## 5. Adresses et référencement

| Ancienne adresse | Anglais | Français |
|---|---|---|
| `/`, `/index.html`, `/Index.html` | `/` | `/fr` |
| `/academic-calendar.html` | `/academic-calendar` | `/fr/academic-calendar` |
| `/admissions.html` | `/admissions` | `/fr/admissions` |
| *(nouveau)* | `/news`, `/news/{slug}` | `/fr/news`, `/fr/news/{slug}` |
| *(nouveau)* | `/gallery` | `/fr/gallery` |
| *(nouveau)* | `/privacy`, `/terms`, `/legal-notice` | `/fr/privacy`, `/fr/terms`, `/fr/legal-notice` |
| Personnel, partenaires, bibliothèque | Retirées du sitemap. Réponse 410 à la mise en ligne, sauf si la page est validée (lot 8). | Même règle |

- L'anglais reste la langue par défaut, sans préfixe. Les slugs sont communs à toutes les langues dans la première version.
- L'arabe (`/ar`) n'ouvrira qu'avec des traductions relues et un affichage de droite à gauche testé.
- Une page ou un article n'est accessible et indexable dans une langue que si sa traduction est complète. Le site n'affiche pas d'anglais sous une adresse française. Sinon, l'adresse française répond 404 et n'apparaît ni dans les menus, ni dans `hreflang`, ni dans le sitemap.
- Les balises canonical, `hreflang` et Open Graph, les données structurées et le sitemap sont générés à partir des contenus publiés.

## 6. Plan de réalisation

Les durées sont indicatives, pour **un développeur Laravel expérimenté à temps plein**. Elles ne comptent pas l'attente des contenus et des validations. Chaque lot correspond à une pull request qui peut être testée.

| Lot | Contenu | Durée | Dépend de |
|---|---|---|---|
| 0 | Corrections urgentes et cadrage | 1,5 j | – |
| 1 | Socle Laravel et pages Blade | 4 j | 0 |
| 2 | Administration et actualités | 5 j | 1 |
| 3 | Accueil, programmes, campus et galerie | 5 j | 2 |
| 4 | Calendrier et admissions | 4 j | 3 |
| 5 | Contact et newsletter | 3 j | 3 |
| 6 | Français et SEO | 4 j | 3, 4, 5 |
| 7 | Recette, mise en ligne et formation | 4 j | 6 |
| | **Total** | **30,5 j, soit environ 6 semaines** | |
| 8 | Pages facultatives | À estimer | 7 et validation C6 |

### Lot 0 : corrections urgentes et cadrage

- [x] Relire puis committer à part les modifications en cours (changement de domaine, commit `bf5954e`), et ignorer `.DS_Store`.
- [x] Corriger la casse de `Style.css` et `Index.html` (T1), et convertir le README en UTF-8 (T7).
- [x] Corriger le débordement de l'adresse e-mail sur mobile (T8, ajouté pendant le lot).
- [x] Supprimer la fausse note (C4) et le texte masqué (C9).
- [x] Retirer du sitemap les 3 pages non validées (C6).
- [x] Faire des captures de référence de l'accueil, du calendrier et des admissions à 375, 768 et 1440 px : [`docs/captures-reference/`](captures-reference/). Seul le premier onglet du calendrier est capturé.
- [x] Préparer le questionnaire : [`docs/questions-ecole.md`](questions-ecole.md).
- [ ] Nommer un responsable, envoyer le questionnaire à l'école et valider les choix de la section 8.

**Terminé quand :** tous les liens vers des fichiers locaux respectent la casse exacte, les captures sont archivées et les questions ont un responsable.

### Lot 1 : socle Laravel et pages Blade

- [x] Déplacer le site dans `legacy/`, installer Laravel 13 et vérifier `http://eis.test`.
- [x] Configurer MySQL dans `.env.example`, les tests et l'intégration continue (8.4).
- [x] Créer les bases `eis` et `eis_test` dans le MySQL 8.0.33 de DBngin (port 3308), puis lancer les 3 migrations et les 18 tests. `root` sert uniquement en local.
- [x] Créer le layout et les composants communs : en-tête, pied de page, SEO, cartes, fenêtres modales.
- [x] Convertir l'accueil, le calendrier et les admissions en Blade, sans changer leur contenu.
- [x] Regrouper le JavaScript, corriger l'erreur due aux liens `#` (T5) et celle du script des admissions. Compiler les fichiers avec Vite.
- [x] Ajouter les routes du site et les redirections 301 des pages converties.
- [x] Écrire l'intégration continue : Pint, tests et compilation Vite, avec MySQL.
- [ ] Vérifier sa première exécution sur GitHub. Toutes ses étapes réussissent en local (code de sortie 0) avec PHP 8.4 et MySQL 8.4.13, depuis la correction décrite au lot 6.

Les 5 images utilisées sont dans `public/images/`, sans doublon. Les sessions sont en fichiers : les pages publiques fonctionnent donc sans base de données. Ce choix sera revu au lot 2.

**Terminé quand :** les 3 pages correspondent aux captures aux 3 largeurs, les redirections sont testées et l'intégration continue passe.

### Lot 2 : administration et actualités

Ce premier module va de la base de données à l'affichage public. Il sert à valider l'architecture avant d'étendre le travail aux autres contenus.

- [x] Installer Filament et ajouter les comptes, les 3 rôles, les policies et la double authentification (obligatoire pour les administrateurs, y compris pour l'aperçu).
- [x] Configurer l'image principale des articles : JPEG, PNG ou WebP (pas de SVG), 5 Mo et 5000 × 5000 pixels au maximum, versions WebP créées par la file d'attente.
- [x] Créer les catégories et les articles : brouillon, publication programmée, mise à la une, historique dans toutes les langues.
- [x] Nettoyer le HTML de l'éditeur à l'affichage. Pour les vidéos, n'enregistrer que l'identifiant YouTube, après validation.
- [x] Afficher les dernières actualités sur l'accueil, et créer la liste paginée et la page de détail.
- [x] Ajouter un aperçu des brouillons réservé aux utilisateurs autorisés.
- [ ] Faire publier un article par un membre de l'équipe, sans aide.
- [ ] Vérifier l'intégration continue sur GitHub. Toutes ses étapes réussissent en local (code de sortie 0) avec PHP 8.4 et MySQL 8.4.13, depuis la correction décrite au lot 6.

**Choix faits pendant le lot**

- La description de l'image est dans un champ traduisible de `posts` (`image_alt`).
- Les 3 actualités de 2024 sont des données de démonstration, créées uniquement en local (`DemoNewsSeeder`), car l'école ne les a pas validées (C7).
- Une page d'article remplace la fenêtre modale des actualités. Sans article publié, la section de l'accueil ne s'affiche pas.
- L'historique couvre les champs des articles, pas encore les changements d'image ni de compte. Si un article est supprimé, son historique reste en base mais n'est plus visible dans l'administration.

**À traiter avant la mise en ligne**

- ~~Rendre privées les photos d'origine, qui peuvent contenir une position GPS.~~ Fait au lot 3.
- Configurer l'envoi d'e-mails pour que « Mot de passe oublié » fonctionne (lot 7). En local, les e-mails sont écrits dans le journal.
- Définir une procédure pour un administrateur qui perd son téléphone et ses codes de récupération.

**Terminé quand :** un éditeur publie un article sans aide, les brouillons et articles programmés sont invisibles du public, et les droits de chaque rôle sont testés.

### Lot 3 : accueil, programmes, campus et galerie

- [x] Garder les photos d'origine privées et ne publier que des copies WebP sans données cachées (dont la position GPS).
- [x] Créer les campus et les réglages : logo, coordonnées, réseaux sociaux, textes du pied de page.
- [x] Rendre modifiables le haut de page et son image, la présentation, les chiffres clés et les pages légales.
- [x] Créer les programmes, les témoignages et les albums, avec tri par glisser-déposer.
- [x] Faire pointer « Gallery » vers la vraie galerie.
- [x] Créer des seeders que l'on peut relancer sans doublon ni perte : structure vide partout, contenus actuels en local uniquement.
- [ ] Faire valider les contenus par l'école, puis les saisir ou les importer en production.
- [ ] Vérifier l'intégration continue sur GitHub. Toutes ses étapes réussissent en local (code de sortie 0) avec PHP 8.4 et MySQL 8.4.13, depuis la correction décrite au lot 6.

**Choix faits pendant le lot**

- L'accueil, les pages légales et les réglages ont une structure fixe. Leurs textes sont rangés par langue (`pages.content`, `settings.value`), titres et référencement compris.
- Les photos de la galerie ont leur propre table (`gallery_photos`). Une photo reste masquée sans description en anglais ou tant que ses copies ne sont pas prêtes. Avant l'envoi, il faut confirmer l'autorisation de publication. **Cette confirmation n'est pas enregistrée** : l'école doit conserver les autorisations.
- Un contenu est créé en anglais, puis traduit. Le français peut être complété petit à petit ; l'anglais reste obligatoire.
- La base de données garantit qu'il n'y a qu'un seul campus principal. Ses coordonnées sont utilisées sur tout le site. `admissions_email` a été ajouté aux campus.
- Le campus du Nigeria est masqué et sans coordonnées (C2). Les données pour Google ne contiennent plus les niveaux, l'année de création ni les coordonnées GPS, qui ne sont pas confirmés (C1, C5, C8).
- Les liens sans destination ont disparu. Les réseaux sociaux, les pages légales et le contact n'apparaissent que s'ils sont renseignés. Le lien « Download Forms » reviendra quand les documents seront disponibles.
- Jusqu'au lot 6, le sélecteur de l'accueil ne traduit pas la présentation ni les points forts. La fenêtre des programmes reste aussi en anglais.

**À traiter avant la mise en ligne**

- L'hébergeur doit fournir **256 Mo de mémoire PHP au minimum, y compris pour cron**. Convertir une image de 5000 × 5000 pixels en utilise jusqu'à 120 Mo, sans compter Laravel.
- L'image par défaut du haut des pages et celle des admissions (`public/images/students-college.jpg`) montrent des élèves. **Faire confirmer les autorisations ou les remplacer.** Elles ne contiennent pas de position GPS. L'image des admissions deviendra modifiable au lot 4.
- Supprimer régulièrement les fichiers anciens de `storage/media-library/temp`. Si une conversion est interrompue, par exemple par manque de mémoire, une copie de l'original peut y rester. Ce dossier n'est pas public et Git l'ignore, mais il doit aussi être exclu des sauvegardes.
- Prévoir une procédure pour retirer rapidement une photo à la demande d'une famille, y compris des sauvegardes.

**Terminé quand :** chaque texte et image de l'accueil se modifie dans l'administration (sauf les libellés d'interface), les coordonnées ne sont saisies qu'à un seul endroit et les liens sans destination ont disparu.

### Lot 4 : calendrier et admissions

- [x] Créer les années, les trimestres et les dates par campus, avec contrôle de leur cohérence.
- [x] Ajouter l'action « Préparer l'année suivante » : elle copie la structure **en brouillon**, et toutes les dates restent à vérifier (les fêtes islamiques changent chaque année).
- [x] Afficher le calendrier avec un choix de campus si plusieurs calendriers sont publiés.
- [x] Créer les classes, les étapes et les documents d'admission par campus, et rendre modifiables les textes et l'image des deux pages.
- [ ] Saisir le calendrier 2026-2027 fourni par l'école (C7). **Il n'a pas encore été reçu.**
- [ ] Faire préparer et publier une année par le secrétariat, sans aide.
- [ ] Vérifier l'intégration continue sur GitHub. Toutes ses étapes réussissent en local (code de sortie 0) avec PHP 8.4 et MySQL 8.4.13, depuis la correction décrite au lot 6.

**Choix faits pendant le lot**

- Une année se publie avec un bouton, et non avec un interrupteur. La publication est refusée si :
  - il n'y a aucun trimestre ;
  - une date n'est pas vérifiée ou sort de l'année ;
  - deux trimestres ou deux années se chevauchent ;
  - un texte anglais manque ou un texte mentionne une autre année.
- Une fois publiée, l'année remplace l'ancienne sur son campus. L'ancienne reste archivée. La base de données garantit qu'il n'y a qu'une année en cours par campus.
- `is_confirmed` (« Dates et textes vérifiés ») a été ajouté aux années, trimestres et dates. Deux types de dates ont été ajoutés : période de cours et activité. Les trimestres sont classés par date, sans champ `position`.
- L'année doit inclure les vacances de fin d'année. Une fois créée, elle ne peut plus changer de campus.
- Sur la page d'un autre campus, ses coordonnées remplacent celles du campus principal, et le bouton de contact utilise son e-mail.
- Une classe doit être rattachée à au moins un campus pour apparaître. Une information d'admission sans campus apparaît sur **tous les campus**.
- Le secrétariat gère le calendrier, les classes et les admissions, ainsi que les textes de ces deux pages uniquement. L'éditeur peut aussi modifier ces textes, mais pas les dates, les classes ni les informations d'admission.
- Le « 100 % Graduation Rate » a été retiré. La page des admissions utilise les mêmes chiffres clés que l'accueil (C8). Les frais et le formulaire d'inscription restent désactivés.
- En local, le calendrier 2025-2026 et les admissions sont rattachés à Abidjan **seulement pour la démonstration**. L'école doit confirmer le campus (C3). L'Eid-ul-Maulud du 5 septembre 2025 n'est pas repris, car il précède l'année scolaire (C12).

**Terminé quand :** le secrétariat prépare et publie une année sans développeur, et aucun contenu d'un campus n'apparaît sur un autre.

Les frais et le formulaire d'inscription en ligne **restent désactivés**. Le formulaire recueillerait des données de mineurs, dont des données médicales : il faudra d'abord une étude juridique et de sécurité.

### Lot 5 : contact et newsletter

- [x] Valider et **enregistrer chaque message avant** d'envoyer l'e-mail par la file d'attente. Cinq essais en un peu plus de 2 h 30 ; en cas d'échec, la boîte de réception le signale et permet de renvoyer l'alerte.
- [x] Si le visiteur choisit WhatsApp, enregistrer sa demande puis lui proposer un lien prérempli. L'ouverture du lien ne prouve pas que le message a été envoyé.
- [x] Protéger les formulaires : CSRF, champ piège et limite de fréquence. Pas de CAPTCHA pour l'instant.
- [x] Créer la boîte de réception : statut, personne responsable, recherche, export CSV protégé contre l'injection de formules.
- [x] Gérer l'inscription à la newsletter : confirmation par e-mail, désinscription, export. L'envoi des campagnes se fera avec un service externe.
- [x] Afficher l'information sur les données personnelles et supprimer automatiquement les anciens messages.
- [ ] Choisir et configurer le service d'e-mail, puis vérifier la réception avec `php artisan eis:test-mail ADRESSE`.
- [ ] Indiquer l'adresse de réception dans les réglages, et vérifier que quelqu'un la consulte.
- [ ] **Faire confirmer la durée de conservation** (12 mois par défaut, `MESSAGE_RETENTION_MONTHS`) et les textes sur les données personnelles, puis publier la politique de confidentialité (décision 6).
- [ ] Vérifier l'intégration continue sur GitHub. Toutes ses étapes réussissent en local (code de sortie 0) avec PHP 8.4 et MySQL 8.4.13, depuis la correction décrite au lot 6.

**Choix faits pendant le lot**

- Les formulaires s'envoient sans JavaScript, mais jusqu'au lot 6 l'écran de chargement les cachait dans ce cas. S'il y a plusieurs campus, le visiteur choisit le sien.
- Les alertes vont à l'adresse des réglages, sinon à celle du campus choisi, sinon à celle du campus principal. Les e-mails sont en texte simple.
- Limites par adresse IP : 5 messages en 10 minutes et 30 par jour, et 5 inscriptions en 10 minutes. La newsletter est aussi limitée à 3 demandes par heure pour une même adresse e-mail. Les adresses IP ne sont pas enregistrées avec les messages.
- Le texte d'un message ne peut pas être modifié. L'historique enregistre seulement le statut et la personne responsable, sans texte ni coordonnées.
- Les messages sont réservés à l'administrateur et au secrétariat, les abonnés à l'administrateur. Chaque export est enregistré en base (auteur, date et nombre de lignes), mais cette liste n'est pas encore visible dans l'administration.
- La confirmation et la désinscription demandent un clic sur un bouton, car des antivirus ouvrent automatiquement les liens. Le lien de confirmation est valable 7 jours et ne sert qu'une fois. La réponse du site ne révèle pas si une adresse est déjà inscrite.
- L'export des abonnés contient un lien de désinscription personnel, à ajouter à chaque campagne. **Changer `APP_KEY` sans précaution rend ces liens invalides.** Elle protège aussi la double authentification.
- `notified_at`, `notification_failed_at` et `token_created_at` ont été ajoutés. Les inscriptions non confirmées sont supprimées après 7 jours. Les désinscriptions sont supprimées après la même durée que les messages.

**À traiter avant la mise en ligne**

- La suppression automatique concerne la base du site. Prévoir aussi celle des **copies dans la messagerie de l'école, les exports et les sauvegardes**.
- Vérifier que cron fonctionne : il envoie les e-mails et supprime les anciennes données.
- Ne pas utiliser `MAIL_MAILER=log` en production : aucun e-mail ne partirait, et les messages seraient copiés dans le journal.
- Si un proxy ou un CDN est placé devant le site, configurer les proxys de confiance. Sinon, tous les visiteurs pourraient partager la même limite.
- Expliquer à l'équipe que l'adresse d'un visiteur n'est pas vérifiée, et comment répondre à une demande d'accès ou de suppression.

**Terminé quand :** un message reste enregistré si le serveur d'e-mail est en panne, et les tests couvrent la limite de fréquence, la confirmation et la désinscription.

### Lot 6 : français et SEO

- [x] Reprendre les traductions existantes : les libellés d'interface dans `lang/`, les contenus en base.
- [x] Ajouter les adresses `/fr`, un sélecteur qui garde la page en cours et un indicateur des traductions manquantes dans l'administration (écran **Traductions**).
- [ ] Faire saisir et relire les textes français par l'école. **D'ici là, toutes les pages françaises répondent 404.**
- [ ] Faire relire par l'école les libellés de l'interface (`lang/fr.json`) : ils ont été écrits pendant le développement.
- [x] Générer les balises SEO, les données structurées de l'école, des articles et des événements, le sitemap et `robots.txt`.
- [x] Vérifier les titres, les contrastes, la navigation au clavier et le focus dans les fenêtres modales.
- [ ] Vérifier l'intégration continue sur GitHub. Toutes ses étapes réussissent en local (code de sortie 0) avec PHP 8.4 et MySQL 8.4.13.
- [x] **Corriger l'intégration continue des lots 1 à 5.** Les tests passaient, mais deux avertissements PHPUnit faisaient échouer la commande. La correction a été faite sur le lot 1, puis fusionnée de lot en lot jusqu'au lot 5. Les cinq branches ont été poussées.

**Choix faits pendant le lot**

- L'accueil et les textes communs (dont les campus et le pied de page) doivent être complets en français avant l'ouverture des autres pages. Ensuite, le calendrier, les admissions, chaque article, chaque album et chaque page légale s'ouvrent séparément. Un texte vide en anglais n'est pas exigé en français, sauf le titre de l'accueil.
- Dès qu'un texte exigé manque, la page concernée se ferme ; si c'est un texte de l'accueil ou un texte commun, tout le site français se ferme. **Ajouter un programme ou un campus publié sans sa traduction ferme donc le site français.** Les formulaires `/fr` restent utilisables pour ne perdre aucun message.
- Le contrôle repère les textes absents, pas les mauvaises traductions : la relecture reste nécessaire.
- Le choix de langue n'apparaît que si la page existe dans les deux langues. Il garde la page et le campus. Les e-mails de la newsletter utilisent la langue de l'inscription.
- L'administration reste en français et affiche le texte anglais quand la traduction manque.
- Un événement n'est signalé comme tel aux moteurs de recherche que si sa date **et son lieu** sont affichés. Le champ « Lieu » (`event_location`) a été ajouté. Seuls les jours sont transmis, car les heures ne sont pas affichées.
- Les listes filtrées et les pages vides ne sont pas indexées. Les pages 2 et suivantes n'ont pas de `hreflang`, car leur contenu peut différer d'une langue à l'autre.
- L'indexation n'est active qu'en production (`SITE_INDEXABLE` permet de la forcer ou de la bloquer). Bloquer les robots **ne protège pas** une préproduction : il faut aussi un mot de passe.
- En production, les liens utilisent toujours `APP_URL`, jamais l'adresse envoyée par le visiteur.
- Accessibilité : lien d'évitement, focus visible sur tous les fonds, menu et onglets utilisables au clavier, focus gardé puis rendu par la fenêtre des programmes, et animations réduites si le visiteur le demande. Les niveaux de titres se suivent.
- Le site est lisible sans JavaScript. Avant, l'écran de chargement recouvrait toute la page.
- **Couleurs modifiées pour atteindre un contraste de 4,5 :** boutons d'envoi, lien actif du menu, en-tête des pages intérieures, chiffres clés et textes semi-transparents. Les captures de référence du lot 0 ne sont pas remplacées.

**À traiter avant la mise en ligne**

- Vérifier que `APP_URL` est l'adresse publique exacte, en `https`, et que `/robots.txt` et `/sitemap.xml` arrivent bien à Laravel sur l'hébergement.
- Tester les pages avec l'outil de résultats enrichis de Google, puis envoyer le sitemap dans la Search Console. En local, seules la structure et la correspondance avec la page ont été vérifiées.
- Faire un essai avec un lecteur d'écran. Le contraste des textes placés sur des photos a été contrôlé à l'œil : le revérifier si l'école change ces photos.
- Faire valider par l'école les nouvelles couleurs et la page d'accueil en français.

**Terminé quand :** chaque page publiée en français est complète, les liens `hreflang` sont réciproques, et les données structurées sont valides et correspondent au contenu visible.

### Lot 7 : recette, mise en ligne et formation

- [ ] Préparer une préproduction protégée et non indexée, puis y faire la recette avec l'école.
- [ ] Optimiser les requêtes, les images et le cache. Vider le cache à chaque modification, sans jamais y mettre de brouillon ni de page d'administration.
- [ ] Créer un utilisateur MySQL de production limité à la base du site (jamais `root`).
- [ ] Configurer HTTPS, l'e-mail (SPF, DKIM, DMARC), le planificateur et la file d'attente par cron et le suivi des erreurs.
- [ ] Sauvegarder chaque jour la base **et** les médias hors du serveur, puis **tester une restauration**.
- [ ] Répéter le déploiement et le retour en arrière. Avant la bascule, sauvegarder le site actuel et noter sa configuration DNS.
- [ ] Former l'équipe (2 sessions) et remettre un guide illustré.
- [ ] Après la mise en ligne, suivre pendant 2 semaines les erreurs 404, les e-mails et la Search Console.

**Terminé quand :** l'école a signé la recette, la restauration et le retour en arrière ont été testés, et les pages principales obtiennent au moins 90 en accessibilité et SEO et 80 en performance mobile dans Lighthouse, en préproduction (hors contrôle d'indexation, volontairement bloquée).

### Lot 8 : pages facultatives

Chaque page demande des données réelles, l'accord des personnes ou organismes cités et une estimation.

- **Personnel :** départements, fiches, photos individuelles ; pas d'e-mail personnel affiché par défaut.
- **Partenaires :** uniquement ceux dont le partenariat et l'usage du logo sont confirmés.
- **Bibliothèque :** catalogue avec une vraie recherche, sans gestion des emprunts.
- **Arabe :** traduction relue et affichage de droite à gauche.

## 7. Tests et risques

**Tests automatisés :** affichage des pages, redirections, règles de publication, droits par rôle, calendrier par campus, formulaires, nettoyage du HTML, envoi de fichiers et langues. À la fin de chaque lot, on compare aussi les pages aux captures, sauf pour les changements validés.

| Risque | Mesure |
|---|---|
| **Contenus livrés en retard** (risque principal) | Un responsable unique côté école. Les sections non validées restent en brouillon ; seuls les contenus indispensables bloquent la mise en ligne. |
| Mélange des contenus des deux campus | Régler C1 à C3 avant l'import. Rattacher le calendrier et les admissions à un campus. |
| Design modifié pendant la migration | Convertir les pages sans changement au lot 1, puis les dynamiser. |
| Perte de référencement | Redirections testées, sitemap à jour, suivi dans la Search Console. |
| Hébergement incompatible | Vérifier la liste « Hébergement mutualisé » (section 3) **avant de choisir l'offre et de commencer le lot 2**. |
| Périmètre qui s'étend vers la gestion scolaire | Traiter ces demandes dans un projet séparé. |

## 8. Décisions à valider

Sans autre choix, la recommandation s'applique. **Les conditions de l'offre d'hébergement sont à vérifier avant le lot 2.**

| # | Décision | Recommandation |
|---|---|---|
| 1 | Architecture | **Laravel + Blade + Filament, dans une seule application (validé)** |
| 2 | Hébergement | **Mutualisé avec MySQL 8.4 (validé).** Les autres conditions de l'offre restent à vérifier (section 3). |
| 3 | Campus | Un seul site, avec des contenus par campus. Le Nigeria reste masqué tant que ses coordonnées ne sont pas validées. |
| 4 | Langues | Anglais et français au lancement, arabe ensuite |
| 5 | Pages personnel, partenaires et bibliothèque | Hors ligne au lancement |
| 6 | Durée de conservation des messages | 12 mois, à confirmer selon les règles applicables dans chaque pays |
| 7 | Responsable des contenus | Une personne désignée par la direction |

## 9. Prochaine étape

Le code des **lots 1 à 6** est prêt. Il faut maintenant :

- **faire passer l'intégration continue des six lots sur GitHub** ;
- choisir le service d'e-mail, l'adresse de réception et la durée de conservation, et préparer la politique de confidentialité ;
- obtenir le calendrier 2026-2027 de chaque campus et les réponses au [questionnaire](questions-ecole.md) ;
- faire saisir et relire les textes français, en suivant l'écran **Traductions**, et relire les libellés de l'interface ;
- faire valider les couleurs modifiées pour le contraste ;
- faire tester l'administration par l'équipe ;
- vérifier l'offre mutualisée et choisir les contenus de `main` à reprendre.

Le lot 7 demande une offre d'hébergement vérifiée. Les textes français peuvent arriver plus tard : le site peut ouvrir en anglais seulement, si l'école accepte de modifier la décision 4.
