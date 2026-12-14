# Score de santé des équipements

Le score est calculé à la demande à partir des équipements et de leurs maintenances. Il n'est pas enregistré en base : toute modification d'état ou de maintenance est donc reflétée au prochain affichage. C'est un indicateur pédagogique fondé sur des règles, pas un diagnostic mécanique ni une prédiction d'IA.

## Formule sur 100 points

`score = état (0–50) + âge (0–20) + historique (10–20) + coût (5–10)`, borné entre 0 et 100.

| Critère | Règle | Points |
|---|---|---:|
| État | Opérationnel | 50 |
| | Maintenance prévue | 30 |
| | Hors service ou état inconnu | 0 |
| Âge | Moins de 2 années complètes | 20 |
| | De 2 à moins de 5 années | 15 |
| | De 5 à 10 années incluses | 10 |
| | Plus de 10 années | 5 |
| | Date invalide ou dans le futur | 0 (donnée d'âge insuffisante) |
| Historique | Aucune maintenance enregistrée | 10 |
| | 1 à 2 opérations | 15 |
| | 3 opérations ou plus | 20 |
| Coût total enregistré | 0 DT | 5 (neutre, signal financier absent ou nul) |
| | Plus de 0 à 500 DT | 6 |
| | Plus de 500 à 2 000 DT | 8 |
| | Plus de 2 000 DT | 10 |

Le coût représente ici un **signal d'investissement de maintenance documenté**, pas une pénalité : une dépense élevée ne signifie pas automatiquement un équipement en mauvais état et ne fait jamais baisser les points. Sans maintenance, le compteur reste à 10 points comme demandé et le critère de coût reçoit 5 points neutres.

## Classes

| Score | Classe |
|---:|---|
| 80–100 | Excellent |
| 60–79 | Bon état |
| 40–59 | État moyen |
| 0–39 | État critique |

La liste et les agrégats sont limités au propriétaire connecté. Une requête groupée calcule le nombre et le coût des maintenances pour chaque équipement; la formule et la classification sont ensuite évaluées en PHP.
