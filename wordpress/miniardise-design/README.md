# MiniarDise — Design animé (extension WordPress du site)

Bandeau d'accueil (photo théière + verre de thé, animations calées dessus), écran de chargement entre
deux pages, barre de progression des chargements de données, apparitions au défilement, fondus entre sections.

- Sans bibliothèque externe ; respecte « réduire les animations » ; aucune image ou police supplémentaire
  hormis la photo du bandeau (WebP 480 / 720 px).
- **Cache LWS** : les fichiers statiques restent 30 jours en cache et le numéro de version de l'adresse est
  ignoré. À chaque modification, changer `MDS_VERSION` **et** le nom des fichiers `assets/mds-<version>.*`.
- Installation : zipper le dossier `miniardise-design/`, Extensions → Ajouter → Téléverser (recette d'abord).
- Retour arrière : désactiver l'extension (le thème n'est pas modifié).
