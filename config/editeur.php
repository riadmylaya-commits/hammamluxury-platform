<?php

// Source de référence unique des informations communes de l'éditeur (JAUNE ET VERT SARL AU), lue par la plateforme
// (config hl.legal, valeurs par défaut) et par la vitrine (docs/ancien-site/refonte/refonte.php).
// N'y inscrire que des valeurs confirmées par écrit ; une valeur non confirmée reste null et s'affiche « à compléter ».
// Ce qui dépend du site (hébergeur, adresse de contact, responsable de la publication, CNDP) n'a pas sa place ici.
return [
    'company_name' => 'JAUNE ET VERT',
    'legal_form' => 'SARL à associé unique',
    'rc_city' => 'Marrakech',
    'rc_number' => '96347',
    'ice' => '002256350000079',
    'tax_id' => '37507257',
    'trade_name' => 'HammamLuxury',
    // Siège confirmé par écrit le 17/12/2026 (fiche de la société). Le code postal n'est pas confirmé : il n'est pas affiché.
    // Sans le pays : chaque page l'ajoute dans sa langue (Maroc, Morocco, Marruecos).
    'address' => '117, Derb Jdid, Bab Doukkala, Marrakech-Médina',
    'postal_code' => null, // à confirmer (document officiel)
    'email_public' => 'contact@hammamluxury.com',
    'email_admin' => 'admin@hammamluxury.com', // administrative et technique, non affichée au public
    'capital' => null, // à confirmer (statuts ou modèle J)
    'patente' => null, // taxe professionnelle, à confirmer (avis de taxe)
];
