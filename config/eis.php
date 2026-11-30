<?php

return [

    // Autorise les moteurs de recherche. Jamais en local ni en préproduction.
    'indexable' => (bool) env('SITE_INDEXABLE', env('APP_ENV') === 'production'),

    // Durée de conservation des messages de contact, affichée sous le formulaire.
    // À confirmer selon les règles applicables dans chaque pays.
    'message_retention_months' => max(1, (int) env('MESSAGE_RETENTION_MONTHS', 12)),

    // Durée de validité du lien de confirmation de la newsletter. Les inscriptions
    // non confirmées sont ensuite supprimées.
    'newsletter_confirmation_days' => 7,

];
