<h2>1. Responsable du traitement</h2>
<p>@php($legal = \App\Support\LegalIdentity::values()){!! $legal['company_name'] !!} ({!! $legal['legal_form'] !!}, {!! $legal['address'] !!}, Maroc — nom commercial HammamLuxury ; contact : {!! $legal['email'] !!}) est responsable des traitements décrits ci-dessous, conformément à la loi marocaine n° 09-08 relative à la protection des personnes physiques à l’égard du traitement des données à caractère personnel et, pour les résidents de l’Union européenne, au RGPD.</p>

<h2>2. Données collectées</h2>
<ul>
    <li><b>Réservation</b> : nom, prénom, e-mail, numéro de téléphone (et indicatif), hôtel ou lieu de séjour facultatif, langue, remarques que vous choisissez de nous transmettre, détail de la prestation réservée.</li>
    <li><b>Messagerie</b> : contenu des messages échangés avec l’Établissement via la Plateforme.</li>
    <li><b>Contact</b> : nom, e-mail et contenu de votre demande.</li>
    <li><b>Données techniques</b> : adresse IP, horodatage et journaux de sécurité nécessaires au bon fonctionnement et à la lutte contre la fraude.</li>
    <li><b>Empreinte de connexion</b> : lorsque vous envoyez une demande de réservation, la Plateforme enregistre avec celle-ci une empreinte chiffrée et non réversible de votre adresse de connexion (adresse IP). L’adresse elle-même n’y figure pas et ne peut pas en être retrouvée.</li>
</ul>
<p>Aucune donnée bancaire n’est collectée par la Plateforme : le paiement s’effectue auprès de l’Établissement.</p>

<h2>3. Finalités et bases légales</h2>
<ul>
    <li>Traiter et suivre votre réservation, la transmettre à l’Établissement, vous adresser les e-mails de suivi de votre demande (réception, confirmation, refus, annulation, expiration) (exécution du contrat).</li>
    <li>Permettre les échanges avec l’Établissement et le traitement des annulations (exécution du contrat).</li>
    <li>Vous inviter à déposer un avis après une prestation réalisée (intérêt légitime ; vous pouvez l’ignorer).</li>
    <li>Prévenir les abus, sécuriser la Plateforme et respecter nos obligations légales (intérêt légitime, obligation légale).</li>
</ul>
<p>Nous n’envoyons pas de newsletter ni de publicité sans votre accord explicite.</p>

<h2>4. Destinataires</h2>
<ul>
    <li><b>L’Établissement réservé</b> reçoit les informations nécessaires à l’accueil : nom, prénom, téléphone, langue, hôtel, remarques et détail de la prestation. <b>Votre adresse e-mail personnelle ne lui est pas communiquée</b> : les échanges passent par la messagerie de la Plateforme. Pour un établissement référencé, ces informations lui sont transmises par téléphone ou WhatsApp par l’équipe HammamLuxury, uniquement pour vérifier et confirmer votre demande.</li>
    <li>Nos prestataires techniques (hébergement du serveur en Union européenne, envoi d’e-mails), qui agissent sur nos instructions.</li>
    <li>Les autorités, uniquement sur demande légale.</li>
</ul>
<p>Vos données ne sont ni vendues ni louées.</p>

<h2>5. Durée de conservation</h2>
<ul>
    <li>Données de réservation et de messagerie : durée nécessaire au suivi, puis archivage limité aux obligations comptables et de preuve ({!! $legal['retention'] !!}).</li>
    <li>Demandes de contact : 12 mois après la dernière réponse.</li>
    <li>Journaux techniques : 12 mois maximum.</li>
    <li>Empreinte de connexion : elle sert uniquement à limiter le nombre de demandes en attente d’un même client et à éviter l’envoi répété d’une demande identique, sans qu’un tiers puisse bloquer un client en saisissant son adresse e-mail. Elle n’est ni utilisée à des fins de suivi ou de publicité, ni communiquée à l’établissement ou à des tiers. Elle est effacée dès que la demande est refusée, annulée ou expirée et, pour une réservation confirmée, dès que celle-ci est terminée ou annulée.</li>
</ul>

<h2>6. Vos droits</h2>
<p>Vous disposez d’un droit d’accès, de rectification, d’effacement, d’opposition et de limitation, ainsi que du droit de retirer votre consentement lorsque celui-ci est la base du traitement. Pour l’exercer, utilisez le <a href="{{ route('contact') }}">formulaire de contact</a> en précisant l’e-mail utilisé lors de la réservation. Vous pouvez également saisir la CNDP (Maroc) ou l’autorité de contrôle de votre pays de résidence.</p>

<h2>7. Cookies</h2>
<p>La Plateforme n’utilise que des cookies strictement nécessaires : session, sécurité (jeton anti-CSRF) et mémorisation de la langue. Aucun cookie publicitaire ou de suivi tiers n’est déposé. La carte des Établissements est affichée à partir de tuiles OpenStreetMap ; votre adresse IP est alors transmise à ce service pour charger les images.</p>

<h2>8. Sécurité</h2>
<p>Les échanges sont chiffrés (HTTPS), l’accès au suivi de réservation se fait par un lien personnel non prédictible, les espaces Partenaire et Administration sont protégés par mot de passe, et les actions sensibles sont journalisées.</p>

<h2>9. Mise à jour</h2>
<p>Cette politique peut être modifiée ; la date de dernière mise à jour figure en haut de page.</p>
