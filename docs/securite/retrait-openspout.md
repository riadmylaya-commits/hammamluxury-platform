# Retrait d'OpenSpout (avis GHSA-84qc-g7hh-cwgg)

## Ce qui a été fait

Le composant `openspout/openspout` n'est plus installé. Il était tiré par `filament/actions`
(`^4.23`) pour une seule fonction : écrire les fichiers XLSX des exports de tableaux Filament.
La plateforme n'utilise ni export ni import Filament.

L'avis touche les lecteurs XLSX et ODS jusqu'à la version 5.16.0. La série 4 n'a pas de version
corrigée, et les versions corrigées (5.16.1 et suivantes) exigent PHP 8.4 alors que toutes les
séries de Filament exigent encore `^4.23`.

Le retrait passe par la section `replace` de `composer.json` :

```json
"replace": {
    "openspout/openspout": "*"
}
```

Composer considère alors la dépendance comme fournie par le projet et ne télécharge plus le
composant. Ce n'est pas un masquage de l'avis (aucune entrée `audit.ignore`) : le code n'est plus
présent, ni dans `composer.lock`, ni dans `vendor/`. Le test
`tests/Feature/OpenSpoutRemovedTest.php` échoue si le composant revient ou si un export ou un
import Filament est ajouté à l'application.

## Limitation

Les exports et imports de tableaux Filament (`ExportAction`, `ExportBulkAction`, `ImportAction`
et leurs classes `Exporter` / `Importer`) ne doivent pas être utilisés tant que le composant est
retiré : un export XLSX échouerait avec une erreur « classe introuvable ». Les factures PDF (mPDF)
et les sauvegardes ne dépendent pas d'OpenSpout.

## Réintroduire une version sécurisée

À faire seulement quand une version corrigée est installable avec la version de PHP et de Filament
en service (aujourd'hui : il faut PHP 8.4 et une version de `filament/actions` qui accepte
OpenSpout 5.16.1 ou plus).

1. Retirer la section `replace` de `composer.json`.
2. Lancer `composer update openspout/openspout --with-all-dependencies`.
3. Vérifier que la version installée est corrigée : `composer show openspout/openspout` puis
   `composer audit` (aucun avis).
4. Adapter ou retirer `tests/Feature/OpenSpoutRemovedTest.php`.
5. Lancer toute la suite de tests, puis déployer sur la staging avant la production.

Si `composer audit` signale encore un avis à l'étape 3, remettre la section `replace`.
