2) Contrôleur Dashboard (vue HTML)
3) Endpoints JSON (exemples) avec filtre sur le prof courant
3.1 KPIs du prof connecté
3.2 Prochains RDV (CONFIRMED)
4) Repositories — signatures utiles (à implémenter comme tu veux)
Exemple de DTO très simple :
5) Ajouter le fuseau horaire au profil prof
6) Gérer le tarif en centimes (sans casser l’existant)
7) Unifier la relation AvailabilitySlot


ACTIONS REALISEES 

===========AvailabiltySlot===============================================

Nettoyage des relations Booking / TeacherProfile / AvailabilitySlot.

Ajout du bon onDelete: CASCADE sur les FK.

Recréation de l’index composite teacher_id, start_at, end_at.

Alignement des colonnes start_at et end_at avec le type datetime_immutable via commentaire (DC2Type:datetime_immutable).

Validation finale doctrine:schema:validate OK ✅
- Le contrôleur reste responsable de “qui est le prof courant”, le repo fait la requête.
- disponibiltés chargés depuis availabilty repository dashboardcontroller
- suppresion dublon getter/Setter teacherPRofile/AvailabilitysSlot
- suppresion relation booking- TeacherProfile
- Création de sous-dossiers dans controller 
    - Organisation de controller Teacher pour séparer la partie accès libre recherche de prof de la partie dashboard du prof

-Ajout de la propiété timezone dans l'entité prof ainsi que modification de la propiété pricePerHour float vers Int
- Suppresion de la relation availabilitySlots-User

===========Fin AvailabiltySlot===============================================

===========Teacher Profile Dashboard===============================================
- Voici le **récap’ doc** (prêt à déposer dans tes docs internes) de ce qu’on a fait et corrigé.

# Récapitulatif — Profil Professeur (PATCH + listes Langues & Fuseaux)

## 1) Portée

* Rendre éditable le **profil professeur** via un **PATCH JSON partiel**.
* Alimenter les champs **Langues** et **Fuseau horaire** avec des **listes contrôlées** côté serveur.
* Solidifier DI/DDD (port domaine + adapter infra), et nettoyer les erreurs (routes, namespaces, dépendances).

---

## 2) Backend — `ProfileController::patch()`

* Route fixée : `methods: ['PATCH']` (au lieu de `['G']`).
* Récup du prof courant : `CurrentTeacherProvider::requireTeacherProfile()` (plus de `get()`).
* Parsing du corps **JSON** avec `json_decode(..., JSON_THROW_ON_ERROR)` → fini les lectures via `InputBag`.
* **PATCH partiel** : on n’applique que les clés présentes (`bio`, `languages`, `subjects`, `pricePerHour`, `timezone`).
* **Validations** dans l’action :

  * `pricePerHour` doit être **int ≥ 0** (centimes) → sinon **422**.
  * `timezone` : si **non vide**, doit appartenir à `DateTimeZone::listIdentifiers()` → sinon **422**.
    (Vide = ignoré, on ne l’écrase pas.)
* `meetingUrl` : laissé en **TODO** (guard `method_exists` prévu pour éviter les erreurs si tu l’actives plus tard).
* Réponses explicites : `new JsonResponse([...], 200/400/422)` (plus d’appel à `fail()/ok()`).

---

## 3) Domaine & Infrastructure — Listes Langues / Fuseaux

* **Port (Domain)** `App\Domain\Profile\AllowedProfileCatalogInterface`

  * `languages(): array{code,label}[]`
  * `timezones(): array{id,label,offsetMinutes}[]`
* **Adapter (Infra)** `App\Infrastructure\Profile\SymfonyIntlAllowedProfileCatalog`

  * Utilise `symfony/intl` (`Languages`, `Timezones`), offset courant par TZ.
  * Triage par offset puis alpha.
* **DI (services.yaml)** :

  * Alias : `AllowedProfileCatalogInterface: '@App\Infrastructure\Profile\SymfonyIntlAllowedProfileCatalog'`
  * `$uiLocale: '%kernel.default_locale%'` (ou fallback interne).
* **Corrections** :

  * Typos de namespace/dossier : `Infrastucture` → **`Infrastructure`**.
  * Param `%locale%` → **`%kernel.default_locale%`**.
  * Installation `symfony/intl` + (reco) extension PHP `intl`.

---

## 4) Nouvel endpoint META (datasource des listes)

* **`GET /teacher/profile/meta`** (protégé `ROLE_TEACHER`).
* Retourne :

  ```json
  { "languages":[{"code":"fr","label":"français"},...],
    "timezones":[{"id":"Europe/Paris","label":"(UTC+02:00) Europe/Paris — …","offsetMinutes":120}, ...] }
  ```
* Réponse **cachable** : `Cache-Control: public, max-age=3600`.

---

## 5) Front — Twig & JS

* **Twig `_profile.html.twig`** :

  * Inputs :

    * `bio` (textarea).
    * `languages[]` (select **multiple**) — **options injectées par JS** ; valeur actuelle via `data-current-langs`.
    * `subjects[]` (select multiple) — encore **servi côté serveur** (liste fournie par `subjects_choices`).
    * `pricePerHourEuro` (number, step 0.01) — conversion JS **EUR → centimes**.
    * `timezone` (select) — **options injectées par JS** ; courant via `data-current-tz` (fallback au TZ navigateur).
  * Meta CSRF : `<meta name="csrf-token-teacher-profile" content="{{ csrf_token('teacher_profile_patch') }}">`
* **JS** :

  * Fetch `GET /teacher/profile/meta` → **peuple Langues & Fuseaux**.
  * Pré-sélection (profil ou `Intl.DateTimeFormat().resolvedOptions().timeZone`).
  * `PATCH /teacher/profile` (JSON) avec header `X-CSRF-TOKEN`.
  * Conversion **prix** : `Math.round(parseFloat(euros) * 100)` (gestion des “,” → “.”).
  * Petit **status** utilisateur + helper d’affichage d’erreurs (optionnel).

---

## 6) Entité `TeacherProfile` — Normalisation & mapping

* `languages` (JSON array) : setters normalisent **lowercase + trim + unique + tri**.
* `subjects` (JSON array) : idem.
* `timezone` (string) : contrainte `Assert\Timezone` possible (ou validation actuelle dans le contrôleur).
* **TODO** : ajouter `meetingUrl` (string nullable + `Assert\Url`) + migration.

---

## 7) Sécurité

* Rappel : `/teacher/*` protégé `ROLE_TEACHER` (règle `access_control`).
* **CSRF** pour le PATCH via header `X-CSRF-TOKEN` (token Twig + vérification possible côté contrôleur si tu ajoutes le check).

---

## 8) Bugs/erreurs corrigés pendant l’intégration

* Route invalide `methods: ['G']` → **`['PATCH']`**.
* `Undefined method get` sur le provider → usage de **`requireTeacherProfile()`**.
* Lecture de `$request->request` avec JSON → remplacé par **`json_decode()`**.
* 400 “Expected a scalar…” (InputBag défaut array) → évité en ne passant plus par InputBag.
* `%locale%` **inexistant** → **`%kernel.default_locale%`**.
* Namespace/dossier **`Infrastucture`** → **`Infrastructure`**.
* Interface **non aliasée** → alias DI ajouté.
* `symfony/intl` manquant → installé ; **Intelephense** recalé (clear cache).
* `setMeetingUrl` non défini → **TODO** + `method_exists` guard (pas d’erreur).
* `subjects()` non présent sur l’interface → filtrage **optionnel** via `method_exists/call_user_func`.

---

## 9) Tests rapides (à garder en doc)

* **DI** :

  * `composer dump-autoload` ; `php bin/console cache:clear`
  * `php bin/console debug:container AllowedProfileCatalogInterface`
* **Endpoint META** :

  * `GET /teacher/profile/meta` → 200 + `languages[]`, `timezones[]`.
* **PATCH OK** :

  * Body : `{ "languages":["fr","ar"], "timezone":"Europe/Paris", "pricePerHour":1500 }` → 200, valeurs persistées.
* **PATCH KO** :

  * TZ invalide → 422 ; `pricePerHour` string/negatif → 422.
  * `timezone` omis/"" → **ignore** (conserve l’ancienne valeur).

---

## 10) TODO / Next

* Implémenter **`meetingUrl`** (colonne, getter/setter, contrainte URL, migration) + activer le bloc correspondant.
* (DDD propre) Étendre le port pour **`subjects()`** et fournir l’implémentation (ou conserver le filtrage optionnel).
* (Option) Valider via **Validator** au lieu du contrôleur (retour 422 → map `errors` par champ).
* (Option) Rate limiter léger sur PATCH, + tests fonctionnels.

---

### Résumé des corrections techniques apportées

* **PATCH JSON partiel** fiable (parse, validations, réponses 400/422/200).
* **DDD** : port `AllowedProfileCatalogInterface` + **adapter** `SymfonyIntlAllowedProfileCatalog`, alias DI OK.
* **META endpoint** `/teacher/profile/meta` pour alimenter UI (listes **langues/fuseaux** localisées).
* **Twig/JS** mis à jour (peuplement dynamique, pré-sélection, CSRF, conversion prix).
* **Entité** : normalisation `languages/subjects`.
* Corrections de **routes**, **namespaces**, **paramètres**, **dépendances** et guards (`method_exists`) pour éviter les erreurs IDE/runtime.



===========FIN Teacher Profile Dashboard===============================================





- Hooks/IDs prévus pour la dynamisation (Ajax) :

KPIs : #kpi-total-revenue, #kpi-total-hours, #kpi-active-students, #kpi-avg-hourly

Listes : #list-upcoming-sessions, #list-pending-requests, #availability-list

Form créneau : #new-slot-form (name="date"|"start"|"end"|"notes")

Profil : #profile-form (name="displayName"|"bio"|"languages"|"subjects"|"hourlyRateEuros"|"timezone")

Infos tz : #tz-display, #tz-short, #availability-range-label