Implémenter les endpoints :

GET /teacher/kpis (requêtes agrégées SQL).

GET /teacher/upcoming-sessions (join Booking/Slot, conversion TZ pour l’affichage).

GET/POST/PATCH/DELETE /teacher/availability :

- Conversion TZ→UTC à la création/édition.

- Détection chevauchements en base.

- Brancher le JS (Ajax) sur les hooks du dashboard :

- Remplir KPIs/listes/formulaires.

- Ajouter un Voter d’ownership et tests manuels.