# Audit des avis de sécurité des composants (02/01/2027)

Source : `composer audit --locked` sur la version installée en staging (`b6cc35d`). **30 avis sur 5 composants**, publiés du 26 au 30/12/2026 : 6 de gravité haute, 13 moyenne, 11 faible. Après mise à jour, `composer audit` ne signale plus aucun avis.

| Composant | Avant | Après | Avis (haute / moyenne / faible) | Utilisation réelle | Exposition de HammamLuxury |
|---|---|---|---|---|---|
| `mpdf/mpdf` | 8.3.1 | 8.4.0 | 23 (3 / 10 / 10) | `App\Domain\Billing\RtlPdf` seulement : relevés et factures composés de droite à gauche, lorsque la langue est l'arabe | Très faible : l'arabe n'est pas proposé (`hl.offered_locales`), la facturation est désactivée, et le HTML vient de nos modèles Blade, valeurs échappées ; `autoLangToFont` et `useActiveForms` ne sont pas activés ; aucun fichier ni image fournis par un visiteur n'entre dans ces PDF |
| `egulias/email-validator` | 4.0.5 | 4.0.7 | 2 (2 / 0 / 0) | Règle `email` de tous les formulaires, dont les formulaires publics (réservation, contact, « Retrouver ma réservation ») ; adresses des e-mails envoyés (symfony/mime) | Réelle en principe : c'est le seul des cinq atteint par une saisie publique. Deux adresses d'essai contenant un retour à la ligne dans une partie entre guillemets sont refusées avant comme après la mise à jour ; l'attaque décrite par l'avis n'a pas été reproduite |
| `masterminds/html5` | 2.13.0 | 2.15.1 | 3 (1 / 2 / 0) | Lecture du HTML de nos propres modèles par dompdf (PDF de factures) ; demandé aussi par `symfony/html-sanitizer`, que notre code n'emploie pas | Faible : aucun HTML du public n'est analysé |
| `league/commonmark` | 2.11.1 | 2.13.2 | 1 (0 / 1 / 0) | Mise en page des e-mails à partir de modèles écrits par nous | Nulle : l'extension Embed visée par l'avis n'est pas utilisée |
| `nette/utils` | 4.1.6 | 4.1.7 | 1 (0 / 0 / 1) | Dépendance de `nette/schema` (configuration de commonmark) | Nulle : `Strings::toAscii()` et `webalize()` ne sont pas appelées par notre code |

## Changements

- `composer.json` : `mpdf/mpdf` reste fixé à une version exacte, 8.3.1 devient 8.4.0 (version mineure de la même branche 8).
- `composer.lock` : ces cinq composants seulement ; aucune autre version ne change.
- `tests/Engine/DependencySecurityFloorTest.php` : planchers ajoutés ou relevés pour les cinq.

## Réserves

- Les cinq versions corrigées ont été publiées entre le 26 et le 31/12/2026 : elles sont très récentes.
- `league/commonmark` passe de 2.11 à 2.13 et `masterminds/html5` de 2.13 à 2.15 (versions mineures) : les rendus des e-mails et des PDF sont couverts par la suite de tests, pas par un contrôle visuel.
- Suite complète après mise à jour : 642 tests réussis.
