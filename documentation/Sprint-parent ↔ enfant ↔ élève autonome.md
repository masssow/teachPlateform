Phase 0 — Préparation & branchement

But : minimiser le risque de déploiement.

Crée une branche : feat/family-accounts-foundation.

Ajoute un feature flag (param Symfony) : PARENT_CHILD_ENABLED=false.

Mets un alias d’accès temporaire: garde ET ^/eleve ET ^/student, idem pour ^/professeur/^/teacher (évite les 404 le temps de nettoyer).

AC

L’app démarre; routes historiques inchangées.

Jira : SEC-1/2/3

Phase 1 — Unifier les rôles & accès (sans casser l’existant)

Actions

Harmonise role_hierarchy + access_control (anglais ou français, mais cohérent partout).

Ajoute les préfixes /parent, /student, /teacher en plus des anciens (si existants) le temps du cutover.

AC

ROLE_PARENT → /parent OK ; ROLE_STUDENT → /student OK ; invités → /login OK.

Aucune régression sur pages publiques/admin.

Jira : SEC-1/2/3

Phase 2 — Modèle de données (additif, safe)

Actions

Créer tables :

ParentProfile (1–1 User)

GuardianStudent (lien Parent↔StudentProfile + permissions JSON + status)

Étendre StudentProfile (optionnel mais conseillé) : firstName, lastName (NULLables).

Booking : ajouter colonnes student_id (NULLable) et booked_by_id (si pas déjà).

Indexes & contraintes : uniq_guardian_student(parent,student), indexes sur GuardianStudent(status).

⚠️ Rien d’obligatoire à ce stade : pas de NOT NULL sur booking.student_id.

AC

Migrations passent; appli démarre.

Back-office lit/écrit StudentProfile comme avant.

Jira : DATA-1/2/3/5

Phase 3 — Voter & Repos (sécurité avant UI)

Actions

Implémente StudentProfileVoter (student.view, student.manage).

Repositories utiles (GuardianStudentRepository::findActiveByParent, helpers StudentProfile::isAutonomous()…).

AC

Tests unitaires voter (parent lié/non lié, élève autonome, cas mixte) OK.

Contrôleurs sensibles : ajout denyAccessUnlessGranted('student.view', $student) (lecture) et manage (édition enfant).

Jira : AUTH-1/2/4, DATA-4

Phase 4 — API Enfants (lecture) + Dashboards en “read-only”

Actions

Endpoints JSON côté parent : /api/parent/children (liste des StudentProfile liés actifs).

Pages : /parent (liste enfants + placeholders “prochains cours/rapports”), /parent/children, /parent/children/{id} (protégées par le Voter).

Page /student (dashboard basique autonome).

AC

Parent voit uniquement ses enfants; 403 sinon.

Élève autonome voit son dashboard; autre élève = 403.

Jira : PARENT-1/2/4/5, STUD-1

Phase 5 — Création enfant (sans compte) par le parent

Actions

Form /parent/children/new : crée StudentProfile (first/last/age/level) + lien GuardianStudent (permissions par défaut : view/book/pay/manage).

Aucune création de User ici.

AC

Parent ajoute un enfant; il apparaît en liste; voter OK.

Aucune dépendance à Stripe/booking.

Jira : PARENT-3

Phase 6 — Booking : accepter studentId (compat descendante)

Actions

Étendre POST /api/slots/{id}/book : body { studentId? }.

Règles :

Parent : studentId obligatoire + lien GuardianStudent.canBook=true.

Élève autonome : studentId absent → réserver pour soi.

Persister : Booking.student (l’élève ciblé) + Booking.bookedBy (qui a cliqué).

Concurrence : lock/contrainte unique existants.

AC

Parent lié peut réserver pour l’enfant → 200 + slot BOOKED.

Parent non lié → 403.

Élève autonome → 200 sans studentId.

Ancien front (élève) continue de marcher (compat).

Tests unitaires & E2E cas mixte (parent + élève) OK.

Jira : BOOK-1/2/4, BOOK-5

Phase 7 — UI de réservation : sélecteur “Réserver pour”

Actions

Sur la fiche professeur, si ROLE_PARENT, charger /api/parent/children et afficher un select “Réserver pour : [enfant]”.

Envoyer { studentId } dans POST /api/slots/{id}/book.

Garder le comportement existant pour ROLE_STUDENT (pas de select, pas de studentId).

AC

Parent voit le select + réservation réussie.

Élève autonome inchangé.

Feature flag ON : PARENT_CHILD_ENABLED=true après validation en staging.

Jira : BOOK-3, UI-1/2

Phase 8 — Rapports de séance (suivi)

Actions

Entité LessonReport + endpoint prof POST /api/bookings/{id}/report.

Affichage read-only dans /parent/children/{id} et /student.

AC

Prof lié au booking peut créer un rapport; parent & élève concernés le voient.

Voter/ACL respectés.

Jira : REP-1/2/3/4

Phase 9 — Durcissement & nettoyage (optionnel, après stabilisation)

Actions

(Option) rendre Booking.student_id NOT NULL pour les nouvelles réservations (laisser historique NULL si nécessaire).

Nettoyage routes alias (^/eleve, ^/professeur) si tu standardises en anglais.

Documentation SECURITY.md, README.

AC

Aucune régression sur historiques; nouveaux bookings ont bien student_id.

Jira : QA-1/2/3, SEC-cleanup

Stratégie de déploiement (safe)

Staging : Phases 1→6 sans activer l’UI parent (flag OFF). Valider API + ACL + tests E2E.

Activer flag pour Phase 7 sur staging → valider.

Prod : déployer Phases 1→6 (API prête) → activer flag → monitorer → Phase 8 (rapports) → Phase 9 (durcissement).