# TODO - étapes en cours uniquement (le reste vit dans l'historique git).

## CI - initialisation (lint / analyse / test + smoke par page)

- [x] Workflows GitHub Actions : `lint.yml` (php -l + pre-commit),
      `analyse.yml` (phpstan puis phan, baselines auto-générées et
      commises au premier run), `test.yml` (matrice d'instances
      Dolibarr 20.0.4 et 24.0.4, activation du module, smoke de
      chaque page).
- [x] Baselines phpstan (placeholder `PLACEHOLDER`) et phan (fichier
      absent : généré au premier run par le workflow, puis commis).
- [x] Premier run : les baselines phpstan et phan atterrissent sur la
      branche (commits du bot) ; l'instance se monte, le module
      s'active, 109 pages sur 111 passent le smoke.
- [ ] lint : restreindre les hooks de remise en forme aux fichiers CI
      (les fichiers racine hérités du module -- `ci.sh`, `.gitlab-ci.yml`,
      `README.md`, `.gitattributes`, `modulebuilder.txt`,
      `phpdoc.dist.xml` -- portent des espaces de fin ou n'ont pas de
      saut de final ; nettoyage du module suivi en batch ci-dessous).
- [x] Pages du smoke en échec au premier run : 2 exclusions documentées
      dans `.ci/smoke-pages.txt` (défauts réels, cas 6 et 7
      ci-dessous), jamais de suppression silencieuse.
- [x] Matrice 20.0.4/24.0.4 : chaque page inclut maintenant
      l'environnement Dolibarr via `core/bootstrap.php` (pages
      converties, garde file_exists retirée) ; les échecs résiduels
      du smoke sont les défauts préexistants du module, masqués
      jusqu'ici par le plafond de 10 annotations par job :
      `receipt/payment/card.php` (include de main) corrigée par le
      bootstrap, `indice/immoindice_list.php` (require d'une classe
      inexistante) et les signatures `RenterStats` corrigées ; la
      famille agenda passe à 10 exclusions documentées (cas 7),
      `cost_supplier.php` corrigée (cas 10) et `bilan_contrat.php`
      exclue (cas 11).
- [x] Test fonctionnel de gestion locative
      (`.ci/scripts/functional-rental-test.php`, étape du workflow
      `test.yml`) : chaque opération habituelle au moins une fois
      (création propriétaire, bien, immeuble, locataire, bail,
      quittance, paiement, charge, mise à jour du bail, suppression
      de tout), rejouable via le marqueur `UITEST`. Découvre et
      corrige au passage le cas 12 (`ImmoPayment::create()`).
- [x] Évaluation de l'amont : `main` Darkjeff/ultimateimmo n'a pas
      bougé depuis la base du fork (`10d8f6c83a8`) ; `main_php8`
      (44 commits WIP PHP 8, 108 fichiers) évalué, aucune reprise
      nécessaire (ne corrige aucun défaut recensé ici, notre branche
      est déjà verte sous PHP 8.3, et la fusion entrerait en conflit
      avec la conversion au bootstrap). Décision détaillée dans
      SPECIFICATION.md.

## Analyses statiques - nettoyage en batch

Rappel de la règle : chaque cas phpstan/phan qui correspond à un vrai
problème de fonctionnalité est cité ci-dessous ; à la résolution, les
exceptions similaires des baselines (`phpstan-baseline.neon`,
`.phan/baseline.txt`) sont retirées dans le même commit, et les cas
restants sont résolus en batch. Les baselines ne grandiront
jamais sans raison écrite ici.

Cas confirmés au premier run (phpstan niveau 10, phan, cœur Dolibarr
24.0.4) :

1. `renter/location_card.php:80` : `access_forbidden()` n'existe pas
   dans Dolibarr 24.0.4 (la fonction du cœur est `accessforbidden()`,
   core/lib/security.lib.php) → erreur fatale dès qu'un utilisateur
   externe atteint la page.
2. `ajax/ajax_get_vis_link_datas.php:57` :
   `getNodesAndEdgesFromEquipment()` définie nulle part → erreur fatale
   sur ce point d'entrée ajax.
3. `ajax/box.php:84` : `UltimateImmoInfoBox::InfoBox::saveboxorder(...)` ;
   la méthode est `UltimateImmoInfoBox::saveboxorder()` (le `::InfoBox::`
   intermédiaire est invalide) → erreur fatale sur l'ajax de tri des
   boîtes.
4. `cost/cost_supplier.php:72` : `chargefourn_pdf_create()` n'existe
   plus dans Dolibarr 24.0.4 → erreur fatale sur l'action builddoc.
5. `renter/immorenter_stats.php:97` :
   `new RenterStats($db, $socid, $mode, $userid, $morefilter)` alors que
   le constructeur est `($db, $socid, $userid)` → `$mode` arrive dans
   `$userid`, statistiques fausses.
6. `ajax/publiccounter.php` : `$renterId` utilisé non défini quand
   l'utilisateur n'a pas de lien socpeople, et les tests d'erreur
   `if ($resql < 0)` ne se déclenchent jamais (`query()` du cœur
   renvoie false sur erreur, pas un négatif) → erreurs SQL non
   détectées ; la page répond 500 sur un appel sans lien locataire
   (exclue du smoke, voir `.ci/smoke-pages.txt`).
7. Famille des onglets agenda (10 pages exclues du smoke, voir
   `.ci/smoke-pages.txt`) : `llxHeader`/`llxFooter` ne sont appelés que
   si `$object->id > 0` → sans id, la page répond 200 vide, sans message
   d'erreur. `rent/immorent_agenda.php` et `renter/immorenter_agenda.php`
   suivent le même schéma et sont exclues avec la famille ; les runs
   précédents les croyaient couvertes par la page `accessforbidden`
   complète, lecture faussée par le plafond de 10 annotations par job
   GitHub Actions.
8. `scripts/immocost.php:101` et les 9 autres `scripts/*.php` : le bloc
   `if ($result < 0) { $error; dol_print_error($db, ...); }` --
   l'instruction `$error;` est sans effet (`$error++` attendu), le
   compteur d'erreur ne s'incrémente jamais sur ce chemin.
9. `core/modules/ultimateimmo/doc/` et `core/modules/ultimateimmo/pdf/` :
   `pdf_bail_vide.modules.php` et `pdf_quittance.modules.php` existent
   en deux copies divergentes (PhanRedefineClass) → la classe chargée
   dépend de l'ordre d'inclusion, une des deux copies est morte.
10. `cost/cost_supplier.php` : `if ($year == 0)` est faux sur PHP 8
   quand `year` est absent (depuis PHP 8, `'' == 0` vaut false), la
   branche else laisse `$year_current` vide et `($year_current - 1)`
   lève `TypeError: Unsupported operand types: string - int` (erreur
   fatale dans le log du serveur, page 200 tronquée). Corrigé en
   `if (empty($year))` ; le `strftime()` déprécié de la même ligne
   reste fonctionnel en PHP 8.3.
11. `rent/bilan_contrat.php` (exclue du smoke, voir
   `.ci/smoke-pages.txt`) : le require de la page vise
   `../core/lib/ultimateimmo.lib.php`, fichier absent du module
   (la lib réelle est `lib/ultimateimmo.lib.php`) → erreur fatale
   avant tout rendu ; et `rent_prepare_head()` n'est définie nulle
   part (la fonction réelle est `immorentPrepareHead()` de
   `lib/immorent.lib.php`). Page morte, à reconstruire.
12. `class/immopayment.class.php` (`ImmoPayment::create()`, découvert
   par le test fonctionnel, pas par les baselines) : l'INSERT
   n'écrivait pas `ref`, `status` ni `fk_payment`, colonnes NOT NULL
   sans défaut de `llx_ultimateimmo_immopayment` → rejet de
   l'INSERT en sql_mode strict (défaut de MariaDB 11.4), donc
   enregistrement d'un paiement impossible ; en sql_mode permissif
   la ligne naissait avec `ref` vide. Corrigé : `ref` insérée à
   `'(PROV)'` puis passée à `'(PROV<id>)'` (motif de
   `CommonObject::createCommon()`), `status` à 1, `fk_payment` à 0.
   Même famille, non corrigé (hors périmètre du test) : l'action
   `add` de `payment/immopayment_card.php` ne remplit jamais
   `$payment->amounts`, donc `create()` y échoue sur « TotalAmount=0
   do nothing » ; seule l'action `addall` crée un paiement.
13. `class/immobuilding.class.php` (`ImmoBuilding::create()`, découvert
   par le test fonctionnel) : `sql/update.sql` ajoute `date_creation`,
   `fk_user_creat` et `tms` NOT NULL sans défaut à
   `llx_ultimateimmo_building`, mais `$fields` ne liste pas les deux
   premières et l'ALTER de `tms` oublie `default CURRENT_TIMESTAMP`
   (contrairement à toutes les autres tables du module) → rejet de
   l'INSERT en sql_mode strict ; la création d'un immeuble depuis la
   fiche bien (`property/immoproperty_card.php`) échoue donc sur toute
   base stricte. Corrigé : les deux colonnes ajoutées à `$fields`
   (avec déclaration des propriétés, `createCommon()` les remplit,
   `date_creation` automatique et `fk_user_creat` = utilisateur), et
   l'ALTER de `tms` porte maintenant `default CURRENT_TIMESTAMP on
   update CURRENT_TIMESTAMP`.
14. `class/immorenter.class.php` (`ImmoRenter::create()`, dont le
   `createCommon()` surchargé est une copie vieillie du core,
   découvert par le test fonctionnel) : après l'INSERT,
   `$this->birth = $this->db->jdate($res->birth)` lit une propriété
   du résultat de la requête (booléen/objet résultat, pas une ligne
   de donnée) → warning PHP « Attempt to read property "birth" on
   true » et écrasement de `$this->birth` par null juste après la
   création. Ligne supprimée : la valeur déjà convertie par
   `setSaveQuery()` reste intouchée.
15. `sql/llx_ultimateimmo_immopayment.sql` et
   `sql/llx_ultimateimmo_immocost.sql` (découvert par le test
   fonctionnel) : `tms timestamp NOT NULL` sans `default
   CURRENT_TIMESTAMP`, contrairement à toutes les autres tables du
   module (owner, property, renter, rent, receipt) → avec
   `explicit_defaults_for_timestamp` = ON (défaut MariaDB 11.4),
   tout INSERT qui n'écrit pas `tms` est rejeté en sql_mode strict ;
   `ImmoPayment::create()` (SQL à la main) et `ImmoCost::create()`
   (`createCommon()`, qui exclut les champs timestamp vides de
   l'INSERT) n'écrivent jamais `tms`. Corrigé : `default
   CURRENT_TIMESTAMP` ajouté dans les deux CREATE, et deux
   `MODIFY COLUMN` correspondants dans `sql/update.sql` pour les
   installations existantes.
16. `sql/llx_ultimateimmo_building_extrafields.sql` manquant
   (découvert par le test fonctionnel) : `ImmoBuilding` déclare
   `isextrafieldmanaged = 1` mais le module ne livre pas la table
   `llx_ultimateimmo_building_extrafields`, seule classe du module
   dans ce cas. `CommonObject::deleteExtraFields()` fait un DELETE
   inconditionnel sur `{table_element}_extrafields` (pas de
   court-circuit si `array_options` est vide, vérifié dans le core
   20.0.4) → toute suppression d'un immeuble échoue sur « Table
   ... doesn't exist ». Corrigé : table ajoutée au schéma du module
   (copie du modèle de `llx_ultimateimmo_immoproperty_extrafields`).

À la résolution de chaque cas : retirer les exceptions correspondantes
des deux baselines dans le même commit (sinon elles se régénèrent au
run suivant), puis résoudre les cas restants en batch.

## PR à proposer en amont (Darkjeff/ultimateimmo)

À préparer quand la branche `mdeweerd` est verte ; ne rien
implémenter avant. Base : la branche par défaut de l'amont (pas
`main_php8`, qui ne corrige aucun de ces défauts). Trois correctifs
de défauts réels du module, indépendants de la CI :

1. `fa5e109` — signatures `RenterStats::getNbByMonth()` /
   `getAmountByMonth()` : ajout du paramètre `$format` attendu par les
   parents `Stats` (identiques en Dolibarr 20.0.4 et 24.0.4) ;
   corrige deux erreurs phpstan non ignorables.
2. `ccf0b43` — `indice/immoindice_list.php` : require de la classe à
   un chemin inexistant → erreur fatale ; remplacé par
   `dol_include_once('/ultimateimmo/class/immoindice.class.php')`.
3. `33ee1e7` — `cost/cost_supplier.php` : `if ($year == 0)` faux sur
   PHP 8 quand `year` est absent (`'' == 0` vaut false depuis PHP 8) →
   `TypeError` fatale sur la navigation par année ; remplacé par
   `if (empty($year))`.
4. Correctif `ImmoPayment::create()` (cas 12 ci-dessus) : colonnes
   NOT NULL `ref`, `status`, `fk_payment` absentes de l'INSERT →
   rejet en sql_mode strict (par défaut sur MariaDB 11.4 et MySQL
   5.7+), enregistrement d'un paiement impossible.
5. Correctif `ImmoBuilding` (cas 13 ci-dessus) : `$fields` ne couvre
   pas les colonnes `date_creation` et `fk_user_creat` NOT NULL que
   `sql/update.sql` ajoute à `llx_ultimateimmo_building` → la création
   d'un immeuble échoue sur toute base en sql_mode strict.
6. Correctif `ImmoRenter::create()` (cas 14 ci-dessus) :
   `$this->birth = $this->db->jdate($res->birth)` lit une propriété
   du résultat de l'INSERT au lieu d'une ligne de donnée → warning
   PHP et `birth` écrasé à null juste après la création.
7. Correctif schéma `tms` (cas 15 ci-dessus) :
   `llx_ultimateimmo_immopayment` et `llx_ultimateimmo_immocost`
   déclarent `tms timestamp NOT NULL` sans `default
   CURRENT_TIMESTAMP`, contrairement à toutes les autres tables du
   module → tout INSERT sans `tms` est rejeté en sql_mode strict
   (défaut MariaDB 11.4 et MySQL 5.7+), donc création impossible
   d'un paiement ou d'une charge.
8. Correctif table `llx_ultimateimmo_building_extrafields` manquante
   (cas 16 ci-dessus) : `ImmoBuilding` déclare `isextrafieldmanaged =
   1` mais la table extrafields n'est pas livrée → toute suppression
   d'un immeuble échoue sur « Table ... doesn't exist ».

Un second PR, de remise en forme cette fois, à proposer seulement
après discussion (changement large, 111 pages) : la conversion au
bootstrap `core/bootstrap.php` (`c21a815` + fixups `01bc213` et
`112c544`, retrait du `main.inc.php` racine `0bb6b63`), qui rend le
chargement de `main.inc.php` indépendant du répertoire de travail du
serveur et du raccord de déploiement (`htdocs/custom/ultimateimmo`
ou `htdocs/ultimateimmo`). Le nettoyage des `$i++` morts
(`result.php`, `result2.php`, `cost_renter.php`) voyage dans le même
PR.

La CI elle-même (workflows, baselines, smoke) reste propre au fork
tant que la matrice n'est pas verte de bout en bout ; les cas 1 à 11
ci-dessus, une fois corrigés, alimenteront les PR suivants.
