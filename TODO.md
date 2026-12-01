# TODO - étapes en cours uniquement (le reste vit dans l'historique git).

## CI - initialisation (lint / analyse / test + smoke par page)

- [x] Workflows GitHub Actions : `lint.yml` (php -l + pre-commit),
      `analyse.yml` (phpstan puis phan, baselines auto-générées et
      commises au premier run), `test.yml` (instance Dolibarr 24.0.4
      réelle, activation du module, smoke de chaque page).
- [x] Baselines phpstan (placeholder `PLACEHOLDER`) et phan (fichier
      absent : généré au premier run par le workflow, puis commis).
- [ ] Premier run : vérifier que les trois workflows passent et que les
      deux baselines atterrissent sur la branche.
- [ ] Pages du smoke en échec au premier run : corriger la page, ou
      ajouter le paramètre/le cas prévu, ou documenter l'exclusion dans
      `.ci/smoke-pages.txt` avec la raison (jamais de suppression
      silencieuse).

## Analyses statiques - nettoyage en batch

Rappel de la règle : chaque cas phpstan/phan qui correspond à un vrai
problème de fonctionnalité est ajouté ci-dessous ; à la résolution, les
exceptions similaires des baselines (`phpstan-baseline.neon`,
`.phan/baseline.txt`) sont retirées dans le même commit, et les cas
restants sont résolus en batch. Les baselines ne grandissent jamais
sans raison écrite ici.

(à remplir après le premier run d'analyse : cas à évaluer un par un,
fichier + symptôme + impact fonctionnel estimé.)
