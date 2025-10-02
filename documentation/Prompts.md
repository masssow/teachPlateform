Mise à jour le 24/09/25

Contexte projet (à lire avant de répondre)
Je construis une plateforme de mise en relation professeurs/élèves pour des cours de Coran.

Stack & contraintes

Backend : Symfony 6, Doctrine ORM, MySQL

Front : Twig + JS natif/jQuery (OK pour fetch/Ajax), pas de Stimulus

UI : template real-estate-html-template adapté (cartes, fiches, listes)

Auth Symfony : en place avec rôles (élève, parent, professeur). Admin réservé au back-office.

Dates/Heures : stockage UTC, conversion selon timezone du prof.

État actuel (fait ✅)

Entités principales corrigées :

User (email, rôles, type via enum, profils liés…)

TeacherProfile (OneToOne User, bio, langues, sujets, tarif horaire en centimes, timezone, photo, KYC, …)

StudentProfile (OneToOne User, level, age, notes, …)

AvailabilitySlot (startAt/endAt en immutable, isBooked, isRecurring, FK teacher_id vers TeacherProfile, index (teacher_id, start_at, end_at) corrigé)

Booking (élève User, slot, status, visio info ; teacher déduit via slot.teacher)

Relations bidirectionnelles et helpers synchronisés (setTeacherProfile(), setStudentProfile()).

RegistrationHandler : crée User + profil selon type ; cascades OK.

Inscription sécurisée : honeypot _hp, timer _t0, rate limiter login uniquement.

Form registration Twig corrigé (form_errors, POST, action explicite).

Teacher Dashboard : squelette en place (sidebar, onglets, contenu).

Onglets JS corrigés (Bootstrap bundle chargé via Webpack Encore).

Création de disponibilités (AvailabilityController) OK avec validations (15–480 min, max 6 mois, chevauchements repo).

Suppression dispo sécurisée (slot->isBooked() check, 404 si slot non appartenant au prof).

Profiler Symfony réactivé (serveur lancé avec --env=dev).

Migrations corrigées (suppression index foireux, colonnes datetimes avec (DC2Type:datetime_immutable), FK teacher_id clean).

Repositories dédiés pour tout SQL (slots, overlaps, upcoming).

MVP (cible immédiate)

Dashboard /teacher : profil + dispos + élèves

Profil enseignant : bio/langues/sujets/tarif (cts) + timezone + meeting_url (Zoom/Jitsi) + KYC léger + photo

Disponibilités (slots générés et gérés)

Génération 1–8 semaines

Suppression uniquement si non réservé

Bookings côté prof : liste des cours à venir/passés + élèves uniques

Emails transactionnels (création/annulation cours)

Tests automatiques (sécurité /teacher, slots, scoping repos, conversions €↔cts).

TODO Sécurité /teacher

Cloisonner /teacher/* → ROLE_TEACHER (security.yaml).

Centraliser accès prof courant via CurrentTeacherProvider.

Retirer tout teacherId du client (URLs, payloads).

Repos scopers :

findByTeacher(TeacherProfile $t)

findUpcomingByTeacher(TeacherProfile $t, DateTimeInterface $until)

findOneByIdForTeacher(int $id, TeacherProfile $t)

Lors création/màj : forcer ->setTeacherProfile($this->currentTeacher()).

Ajax sécurisés : CSRF via header X-CSRF-TOKEN, limiter POST/DELETE, RateLimiter léger.

Index SQL : (teacher_id, start_at) + unique (teacher_id, start_at, end_at).

Tests unitaires/func :

User sans ROLE_TEACHER → /teacher interdit

Teacher A accède aux ressources B → 404

Payload malveillant teacherId=B → ressource rattachée à A

Ce que j’attends de toi dans cette nouvelle discussion

Partir directement de ce contexte.

Être concret et incrémental : pas de dump massif, livrer par petites briques prêtes à coller.

Résumer en fin de chaque étape les corrections techniques apportées.