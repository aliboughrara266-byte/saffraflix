# 🎬 SaffraFlix - Plateforme de Streaming Intelligente

Bienvenue sur **SaffraFlix**, une plateforme de streaming moderne intégrant des algorithmes de recommandation avancés et des fonctionnalités de gamification. Ce projet a été conçu pour offrir une expérience utilisateur immersive et personnalisée.

---

## 💡 Comprendre le Projet en 10 Points (Simple & Clair)

1.  **Le Concept** : SaffraFlix est un clone de plateforme de streaming (comme Netflix) qui permet de parcourir un catalogue de films et de séries.
2.  **Algorithme BFS** : Nous utilisons un algorithme de recherche en largeur (**Breadth-First Search**) pour recommander des films. Il crée un "graphe" où les films sont reliés s'ils partagent des genres communs.
3.  **Recommandation par Humeur** : L'utilisateur peut choisir son état émotionnel (Heureux, Stressé, etc.), et le système propose du contenu adapté grâce à un moteur de filtrage par genre.
4.  **Système de Points (Gamification)** : Chaque interaction (regarder un film, liker, commenter) rapporte des points à l'utilisateur, encourageant l'engagement sur la plateforme.
5.  **Historique de Visionnage** : Le système mémorise ce que vous regardez pour affiner ses suggestions "AI" basées sur vos genres préférés.
6.  **Espace Administrateur** : Une interface dédiée permet de gérer les utilisateurs, d'ajouter du contenu et de visualiser les statistiques de la plateforme.
7.  **Technologies Utilisées** : Développé en **PHP** (Back-end), **MySQL** (Base de données), et **JavaScript/AJAX** (Interface dynamique).
8.  **Sécurité** : Utilisation de **PDO** pour prévenir les injections SQL et de sessions sécurisées pour l'authentification.
9.  **Design Premium** : Une interface sombre et moderne, utilisant du CSS fluide et des icônes intuitives pour une navigation agréable.
10. **Architecture Propre** : Le code est organisé de manière modulaire (séparation entre la logique métier et l'affichage) pour faciliter la maintenance.

---

## 👨‍🏫 Questions Probables d'un Professeur

Voici les questions techniques que votre enseignant pourrait vous poser lors de la soutenance :

1.  **"Comment fonctionne concrètement votre algorithme BFS ?"**
    *   *Réponse* : On transforme la base de données en graphe. Chaque média est un nœud. Si deux médias partagent un genre, on crée une arête. Le BFS parcourt ce graphe niveau par niveau pour trouver les médias les plus proches du point de départ.

2.  **"Comment gérez-vous la sécurité des mots de passe ?"**
    *   *Réponse* : Nous utilisons le hachage (via `password_hash()` en PHP) pour ne jamais stocker les mots de passe en clair, et nous utilisons des requêtes préparées avec PDO pour bloquer les injections SQL.

3.  **"Pourquoi utiliser AJAX pour les recommandations ?"**
    *   *Réponse* : Pour permettre une mise à jour fluide de la page sans rechargement complet, offrant ainsi une expérience "Single Page Application" (SPA) plus moderne.

4.  **"Quelle est la structure de votre base de données ?"**
    *   *Réponse* : Elle est centrée sur la table `media` et `users`, avec des tables de liaison comme `likes`, `comments`, et `watch_history` pour gérer les interactions.

5.  **"Comment est calculé le score de recommandation AI ?"**
    *   *Réponse* : Le système analyse les genres les plus fréquents dans l'historique de l'utilisateur et sélectionne de nouveaux contenus qui correspondent à ces préférences dominantes.

6.  **"Comment fonctionne le système de points ?"**
    *   *Réponse* : À chaque action (clic sur un bouton like, envoi d'un commentaire), une requête AJAX met à jour la colonne `points` dans la table `users`.

7.  **"Comment avez-vous géré la responsivité du site ?"**
    *   *Réponse* : Grâce à l'utilisation de Flexbox et CSS Grid, permettant au catalogue de s'adapter automatiquement à la taille de l'écran (mobile/tablette/PC).

8.  **"Que se passe-t-il si un utilisateur n'a pas d'historique ?"**
    *   *Réponse* : Le système dispose d'un "fallback" qui propose les nouveautés ou les films les mieux notés de manière aléatoire pour éviter une page vide.

9.  **"Comment limitez-vous l'accès à l'administration ?"**
    *   *Réponse* : Par un middleware de session qui vérifie le rôle de l'utilisateur (`is_admin`) avant de charger les pages sensibles.

10. **"Quelles sont les limites de votre approche BFS actuelle ?"**
    *   *Réponse* : Elle ne prend en compte que les genres. Une amélioration serait d'ajouter des poids selon les acteurs, le réalisateur ou la note moyenne.

---

## 🛠️ Installation & Lancement

1. Copier le dossier dans `htdocs` (XAMPP).
2. Importer la base de données via `phpMyAdmin`.
3. Configurer les accès dans `config/db.php`.
4. Accéder à `localhost/SaffraFlix`.
