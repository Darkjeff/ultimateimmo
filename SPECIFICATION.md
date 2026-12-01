# SPECIFICATION.md - ultimateimmo, fork mdeweerd

Document vivant : toute évolution de la branche `mdeweerd` (reprise
depuis l'amont, ajout ou correction de fonction, évolution de la CI,
découverte de défaut) se traduit ici par une mise à jour datée et
référencée au commit correspondant, au moment du commit. Ce fichier ne
décrit pas l'historique (c'est le rôle de git et de TODO.md), il
décrit l'état présent attendu du module.

## Objet et périmètre

Module Dolibarr de gestion locative immobilière, hérité de
Darkjeff/ultimateimmo. Entités gérées et familles de pages :

- Propriétaire (bailleur) : `ImmoOwner`, `owner/`, types
  `ImmoOwner_Type`.
- Bien : `ImmoProperty`, `property/`, types et dictionnaire
  `c_ultimateimmo_immoproperty_type`.
- Immeuble : `ImmoBuilding`, `building/` (rattaché à un bien).
- Locataire : `ImmoRenter`, `renter/`, types `ImmoRenter_Type`.
- Bail (loyer) : `ImmoRent`, `rent/`, types de location
  `c_ultimateimmo_immorent_type`.
- Quittance : `ImmoReceipt`, `receipt/`, statuts
  `c_ultimateimmo_immoreceipt_status`.
- Paiement : `ImmoPayment`, `payment/`, lien banque via
  `addPaymentToBank()`.
- Charges : `ImmoCost`, `ImmoCost_Detail`, `ImmoCost_Type`,
  `cost/`, `cost_detail/`, `cost_type/`.
- Compteurs et coûts associés : `ImmoCompteur`, `ImmoCompteur_Cost`,
  `compteur/`, `compteurcost/`.
- Indices (rente) : `Immoindice`, `indice/`.
- Tableaux de bord et statistiques : `dashboard.php`,
  `immorenterstats.class.php`, boxes.

Tables du module : préfixe `llx_ultimateimmo_*`, dictionnaires
`llx_c_ultimateimmo_*` (données de référence chargées par
`sql/data.sql` à l'activation).

## Environnement technique

- PHP 8.x (CI sur 8.3, analyse statique calée 8.2+).
- Dolibarr : le descripteur déclare `need_dolibarr_version` 20.0 sans
  maximum ; la CI couvre 20.0.4 (dernier patch de la série minimum
  déclarée) et 24.0.4 (dernière stable).
- Base : MariaDB 11.4 en `sql_mode` strict par défaut (le module doit
  donc fournir toute colonne NOT NULL sans défaut lors des INSERT,
  voir le correctif ImmoPayment ci-dessous).
- Déploiement : copie réelle du dépôt dans
  `htdocs/custom/ultimateimmo` (jamais un lien symbolique, les pages
  résolvent leurs includes contre le répertoire réel du script).

## Chargement de l'environnement Dolibarr

Chaque page du module charge l'environnement Dolibarr par le bootstrap
du module, copié verbatim de
mdeweerd/dolibarr-eosvalidation (`core/bootstrap.php`) :

```php
if (!file_exists(__DIR__ . '<rel>/core/bootstrap.php')) {
	die('Module ultimateimmo is not installed or the bootstrap is missing.');
}
require_once __DIR__ . '<rel>/core/bootstrap.php';
```

avec `<rel>` = '' à la racine, '/..' à profondeur 1, '/../..' à
profondeur 2. Le bootstrap localise `main.inc.php` de l'instance quel
que soit le raccord de déploiement (`htdocs/custom/ultimateimmo` ou
`htdocs/ultimateimmo`). Le `main.inc.php` racine historique est
supprimé : aucune page ne doit plus l'inclure directement. Les
scripts CLI (`scripts/*.php`) utilisent `master.inc.php` et restent
hors de ce périmètre.

## CI (branche `mdeweerd`, workflows dans `.github/workflows/`)

- `lint.yml` : `php -l` sur tout le dépôt + hooks pre-commit.
- `analyse.yml` : phpstan niveau 10 puis phan, sur cœur Dolibarr
  24.0.4 uniquement ; findings existants figés dans
  `phpstan-baseline.neon` et `.phan/baseline.txt`
  (`reportUnmatchedIgnoredErrors: false`, donc un nettoyage de code
  n'exige pas de purge immédiate de la baseline). Règle : un cas de
  baseline qui correspond à un défaut réel est inscrit dans TODO.md,
  corrigé, et ses exceptions retirées de la baseline dans le même
  commit. La baseline ne grandit jamais sans raison écrite dans
  TODO.md.
- `test.yml` : matrice Dolibarr 20.0.4 / 24.0.4 (MariaDB 11.4,
  instance de démonstration retagée par `install/step5.php`,
  `conf.php` en authentification forcée), puis dans l'ordre :
  1. activation du module et octroi des droits
     (`.ci/scripts/activate-module.php`, ce qui rejoue le
     descripteur : SQL, constantes, menus, permissions, données de
     référence) ;
  2. fichiers PHPUnit de `test/phpunit`, un processus par fichier ;
  3. test fonctionnel de gestion locative
     (`.ci/scripts/functional-rental-test.php`) : chaque opération
     habituelle au moins une fois (création propriétaire, bien,
     immeuble, locataire, bail, quittance, paiement, charge, mise à
     jour du bail, suppression de tout), rejouable (marqueur
     `UITEST`, reste d'un run précédent purgé au départ) ;
  4. smoke par page (`.ci/scripts/smoke-pages.sh`,
     `.ci/smoke-pages.txt`) : 200, pas d'erreur PHP, marqueur de vue
     autorisée ; les exclusions y sont documentées, jamais
     silencieuses.

Annotations GitHub Actions plafonnées à 10 par job : une liste
d'échecs « complète » issue des annotations seule est toujours
suspecte ; croiser avec le log artifact.

## Défauts connus

Recensement et détail dans TODO.md (cas 1 à 16), alimentés par les
baselines, le smoke et le test fonctionnel. Les pages exclues du
smoke le sont dans `.ci/smoke-pages.txt` avec la raison en
commentaire.

## Correctifs portés par ce fork (candidats PR amont)

Liste détaillée dans TODO.md, section « PR à proposer en amont ».
Résumé : signatures `RenterStats`, require `immoindice_list.php`,
`cost_supplier.php` (`empty($year)`), `ImmoPayment::create()`
(colonnes NOT NULL `ref`, `status`, `fk_payment` absentes de l'INSERT,
rejetées en sql_mode strict), `ImmoBuilding` (colonnes
`date_creation`/`fk_user_creat` NOT NULL de `sql/update.sql` absentes
de `$fields`, et `tms` ajouté sans `default CURRENT_TIMESTAMP`),
`ImmoRenter::create()` (lecture d'une propriété du résultat de
l'INSERT et écrasement de `birth` à null juste après la création),
schéma `tms` sans `default CURRENT_TIMESTAMP` dans
`llx_ultimateimmo_immopayment` et `llx_ultimateimmo_immocost`
(corrigé dans les CREATE et via `MODIFY` dans `sql/update.sql`),
table `llx_ultimateimmo_building_extrafields` manquante
(`ImmoBuilding` déclare les extrafields mais le module ne livre pas
la table, toute suppression échoue),
puis, après discussion, la conversion
au bootstrap. La CI reste propre au fork tant que la matrice n'est
pas verte de bout en bout.

## État de l'amont et politique de reprise

Base du fork : `main` de Darkjeff/ultimateimmo, commit `10d8f6c83a8`
(20.04.2026).

Évaluations faites (voir aussi TODO.md) :

- `main` amont n'a pas bougé depuis la base du fork (aucun commit à
  rejouer).
- `main_php8` amont (44 commits « WIP for PHP 8 compatibility and
  warning », 108 fichiers, août 2025) : évalué, aucune reprise
  nécessaire. Il ne corrige aucun des défauts réels recensés ici
  (RenterStats, immoindice_list, agenda, ImmoPayment), et notre
  branche est déjà verte sous PHP 8.3 (lint, phpstan, phan, smoke,
  test fonctionnel). Une fusion en bloc entrerait en conflit avec la
  conversion au bootstrap (111 pages). Politique : reprise ciblée
  (cherry-pick de commits précis) seulement si un avertissement
  d'exécution PHP 8 se manifeste dans un log réel.

Règle : à chaque découverte d'une évolution amont (nouveau commit sur
une branche amont), évaluer les commits un à un contre les défauts
connus et l'état de notre CI, décider (reprendre ou non), et inscrire
la décision datée ici. Ne jamais fusionner une branche amont en bloc
sans évaluation écrite.

## Règle de maintien de ce document

Toute évolution de la branche `mdeweerd` met à jour ce fichier dans
le même commit :

- reprise depuis l'amont : décision d'évaluation inscrite dans la
  section précédente, périmètre mis à jour si l'amont ajoute une
  fonction ;
- ajout de fonction par nous : section Objet et périmètre et, si
  applicable, CI (test qui la couvre) mises à jour ;
- correction de défaut : inscrite dans les sections Défauts connus
  et/ou Correctifs portés, avec le renvoi TODO.md ;
- évolution de la CI : section CI mise à jour.

Historique des mises à jour :

- 01.12.2026 : création du document (CI matrice 20.0.4/24.0.4,
  bootstrap, smoke, test fonctionnel de gestion locative, évaluation
  amont initiale).
- 01.12.2026 : cas 13 (`ImmoBuilding`) découvert par le test
  fonctionnel, inscrit (défaults connus et candidats PR amont).
- 01.12.2026 : cas 14 (`ImmoRenter::create()`, lecture de
  `$res->birth` sur le résultat de l'INSERT) découvert par le test
  fonctionnel, inscrit (défaults connus et candidats PR amont) ;
  l'étape d'annotations du test fonctionnel cible maintenant les
  lignes FAIL/PHP de la log (le plafond d'annotations masquait la
  ligne d'échec réelle).
- 01.12.2026 : cas 15 (`tms` sans `default CURRENT_TIMESTAMP` dans
  les CREATE de `immopayment` et `immocost`) découvert par le test
  fonctionnel, inscrit (défauts connus et candidats PR amont).
- 01.12.2026 : cas 16 (table `llx_ultimateimmo_building_extrafields`
  manquante, suppression d'un immeuble impossible) découvert par le
  test fonctionnel, inscrit (défauts connus et candidats PR amont).
