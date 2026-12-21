<h2>1. Objet</h2>
<p>HammamLuxury (« la Plateforme ») met en relation des clients avec des hammams, spas et centres de bien-être indépendants (« les Établissements ») afin de réserver des soins, rituels et formules à un créneau donné. HammamLuxury n’est pas le prestataire des soins : la prestation est réalisée sous la seule responsabilité de l’Établissement choisi.</p>
<p>Les présentes conditions s’appliquent à toute utilisation du site et à toute réservation effectuée par son intermédiaire. Elles sont complétées, pour les Établissements partenaires, par le contrat de partenariat accepté lors de leur inscription. Les Établissements référencés sont publiés avec leur accord écrit, sans contrat commercial : leur fiche le mentionne et toute demande leur est transmise sous réserve de confirmation de disponibilité.</p>

<h2>2. Éditeur</h2>
<p>La Plateforme est @php($legal = \App\Support\LegalIdentity::values())éditée par {!! $legal['company_name'] !!}, {!! $legal['legal_form'] !!}, RC {!! $legal['rc_city'] !!} n° {!! $legal['rc_number'] !!}, ICE {!! $legal['ice'] !!}, siège : {!! $legal['address'] !!}, Maroc (voir les <a href="{{ route('page', 'mentions-legales') }}">mentions légales</a>). Contact : <a href="{{ route('contact') }}">formulaire de contact</a>.</p>

<h2>3. Réservation</h2>
<ul>
    <li>La réservation se fait sans création de compte, à partir de votre nom, e-mail et numéro de téléphone (WhatsApp).</li>
    <li>Les disponibilités affichées sont calculées en temps réel selon les cabines, bassins et praticiens déclarés par l’Établissement. Un créneau n’est définitivement réservé qu’à la <b>confirmation par l’Établissement</b>, que vous recevez par e-mail.</li>
    <li>Sans réponse de l’Établissement dans le délai indiqué lors de la demande, celle-ci expire automatiquement et vous en êtes informé. Aucun montant ne vous est alors dû.</li>
    <li>Un lien de suivi personnel vous permet de consulter votre réservation, d’échanger avec l’Établissement et, le cas échéant, de l’annuler. Ce lien est confidentiel : ne le partagez pas.</li>
</ul>

<h2>4. Prix et paiement</h2>
<ul>
    <li>Les prix sont affichés en dirhams marocains (MAD), toutes taxes comprises, par personne ou par formule selon l’indication portée sur la fiche. Les options (« extras ») sont facultatives et détaillées avant validation.</li>
    <li>Le prix indiqué au moment de la demande est celui qui figure sur votre confirmation ; il ne peut pas être modifié par l’Établissement après confirmation.</li>
    <li>Sauf mention contraire sur la fiche, <b>le règlement s’effectue directement auprès de l’Établissement</b>, le jour du rendez-vous. HammamLuxury n’encaisse aucun paiement pour le compte du client à ce stade.</li>
</ul>

<h2>5. Annulation et absence</h2>
<ul>
    <li>Vous pouvez annuler gratuitement depuis votre lien de suivi jusqu’au délai indiqué sur la fiche de l’Établissement (exprimé en heures avant le rendez-vous). Passé ce délai, l’annulation reste possible mais <b>100 % du montant de la réservation reste dû à l’Établissement</b>.@if (config('hl.features.non_refundable')) Avec le tarif « Non remboursable », 100 % du montant reste dû à l’Établissement quelle que soit la date d’annulation.@endif</li>
    <li>Aucun frais n’est dû tant que l’Établissement n’a pas confirmé votre demande : jusque-là, vous pouvez l’annuler librement. Les conditions d’annulation ne s’appliquent qu’à une réservation confirmée.</li>
    <li>Les frais d’annulation sont dus <b>directement à l’Établissement</b>, qui en assure seul le recouvrement et peut y renoncer. HammamLuxury n’encaisse aucun montant auprès du client. Les conditions affichées et acceptées au moment de votre demande (délai, tarif, montant) restent attachées à votre réservation.</li>
    <li>Lorsque la fiche indique « Conditions d’annulation à confirmer », l’Établissement n’a pas encore renseigné son délai sur HammamLuxury : ses conditions vous sont précisées sur demande, HammamLuxury n’applique aucuns frais d’annulation et vous pouvez annuler à tout moment depuis votre lien de suivi.</li>
    <li>Un Établissement ne peut pas annuler seul une réservation confirmée : il doit en faire la demande motivée, vous en êtes informé et pouvez donner votre avis, puis HammamLuxury tranche. En cas d’annulation à l’initiative de l’Établissement, aucun frais ne vous est demandé.</li>
    <li>En cas d’absence sans annulation (« no-show »), l’Établissement peut le signaler ; des absences répétées peuvent entraîner la limitation de vos futures demandes.</li>
</ul>

<h2>6. Avis</h2>
<p>Seuls les clients dont la prestation a effectivement eu lieu peuvent être invités à déposer un avis. Les avis sont relus avant publication ; sont refusés les contenus injurieux, hors sujet, mensongers ou contenant des données personnelles. Les Établissements ne peuvent ni modifier ni supprimer un avis.</p>

<h2>7. Obligations du client</h2>
<p>Vous vous engagez à fournir des coordonnées exactes, à respecter le règlement intérieur de l’Établissement (horaires, tenue, hygiène, contre-indications médicales) et à prévenir l’Établissement de toute situation particulière (grossesse, allergie, mobilité réduite) avant le soin. L’Établissement peut refuser une prestation pour des raisons de sécurité ou de santé.</p>

<h2>8. Responsabilité</h2>
<p>HammamLuxury s’efforce d’assurer l’exactitude des informations publiées, qui sont fournies par les Établissements et vérifiées lors de leur validation. HammamLuxury ne saurait être tenue responsable de l’exécution des soins, des dommages survenus dans l’Établissement ni d’une indisponibilité temporaire du site. La responsabilité de HammamLuxury, si elle était engagée, serait limitée au montant de la prestation concernée.</p>

<h2>9. Propriété intellectuelle</h2>
<p>La marque HammamLuxury, le site, ses textes et sa charte graphique sont protégés. Les photos et descriptions des Établissements restent la propriété de leurs titulaires. Pour les Établissements partenaires, leur diffusion est autorisée par le contrat de partenariat ; pour les Établissements référencés, elle est autorisée par leur accord écrit, après vérification des droits d’utilisation des photographies, dans le seul but de présenter l’Établissement, qui peut en demander la modification ou le retrait à tout moment (traitement sous 48 heures ouvrées).</p>

<h2>10. Données personnelles</h2>
<p>Le traitement de vos données est décrit dans la <a href="{{ route('page', 'confidentialite') }}">politique de confidentialité</a>.</p>

<h2>11. Modification et droit applicable</h2>
<p>HammamLuxury peut faire évoluer ces conditions ; la version applicable est celle en ligne au moment de la réservation. Les présentes sont soumises au droit marocain. En cas de litige, une solution amiable sera recherchée avant toute action devant les tribunaux compétents de {!! $legal['court_city'] !!}.</p>
