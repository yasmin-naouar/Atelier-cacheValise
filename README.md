# 🧳 Valise Atelier

### Application web de gestion de fabrication et de commercialisation de cache-valises

## 📌 Présentation du projet

**Valise Atelier** est une application web destinée à la gestion de l'activité de fabrication et de commercialisation de cache-valises.

Elle permet de centraliser et de gérer l'ensemble du processus, depuis l'enregistrement des charges de fabrication jusqu'à la commercialisation des produits, en passant par le suivi des paiements, la gestion de la caisse et l'analyse de la rentabilité.

L'application offre une interface intuitive et responsive permettant à l'administrateur de suivre les opérations et de consulter les indicateurs financiers de l'activité.

## 🎯 Objectifs du projet

- Centraliser les achats de tissu, les frais de couture, d'impression et les autres charges.
- Organiser la fabrication par lots.
- Calculer le coût de revient de chaque lot et de chaque unité produite.
- Gérer les ventes, les factures et les paiements partiels.
- Suivre les montants payés et les montants restant dus.
- Assurer le suivi des alimentations, des entrées et des sorties de l'unique caisse.
- Calculer le chiffre d'affaires, le coût des produits vendus et les marges réalisées.
- Générer des rapports et des états financiers exportables en PDF et Excel.

## ⚙️ Fonctionnalités principales

- **Gestion des modèles :** création et gestion des modèles de cache-valises.
- **Gestion des lots :** suivi de la production et calcul des coûts de fabrication.
- **Gestion des charges :** enregistrement et suivi des dépenses liées à la production.
- **Gestion des ventes :** enregistrement des ventes et génération des factures.
- **Gestion des paiements :** suivi des règlements complets et partiels.
- **Gestion de la caisse :** suivi des entrées, sorties et alimentations de trésorerie.
- **Tableau de bord :** visualisation des indicateurs clés et de la rentabilité.
- **Rapports et exports :** consultation et exportation des données en PDF et Excel.

## 🛠️ Technologies utilisées

| Couche | Technologies / Responsabilités |
|---|---|
| Backend | Laravel 12/13, PHP |
| Frontend | Blade, Bootstrap 5 |
| Base de données | MySQL |
| Authentification | Laravel Breeze |
| Services métier | ProductionCostService, SalesService, CashService |
| Génération PDF | Laravel DomPDF |
| Export Excel | Laravel Excel / CSV |
| Visualisation des données | Chart.js |

## 🏗️ Architecture technique

L'application repose sur une architecture MVC (Model-View-Controller) basée sur Laravel.

- **Models :** gestion des entités et des relations avec la base de données.
- **Views :** interfaces utilisateur développées avec Blade et Bootstrap.
- **Controllers :** gestion des requêtes et coordination des opérations.
- **Services :** centralisation de la logique métier liée à la production, aux ventes et à la caisse.
- **Database :** stockage des informations dans une base de données MySQL.

## 🔐 Gestion des accès

L'application dispose d'un seul profil utilisateur :

- **Administrateur :** accès à l'ensemble des fonctionnalités de gestion et de suivi de l'activité.

## 💻 Environnement de développement

- PHP
- Composer
- Laravel
- MySQL
- Node.js et NPM
- Visual Studio Code
- Laragon

## 🚀 Installation et lancement

1. Cloner le dépôt :

   ```bash
   git clone <URL_DU_DEPOT>
   ```

2. Accéder au projet :

   ```bash
   cd cache-valises
   ```

3. Installer les dépendances PHP :

   ```bash
   composer install
   ```

4. Créer le fichier d'environnement :

   ```bash
   cp .env.example .env
   ```

5. Générer la clé de l'application :

   ```bash
   php artisan key:generate
   ```

6. Configurer les informations de connexion MySQL dans le fichier `.env`.

7. Créer la base de données puis exécuter les migrations :

   ```bash
   php artisan migrate
   ```

8. Installer les dépendances frontend :

   ```bash
   npm install
   ```

9. Lancer le serveur Laravel :

   ```bash
   php artisan serve
   ```

10. Lancer le serveur frontend :

   ```bash
   npm run dev
   ```

L'application sera accessible à l'adresse :

`http://127.0.0.1:8000`

## 📊 Résultat attendu

Une solution web centralisée permettant de simplifier la gestion de l'atelier, d'améliorer le suivi financier, de maîtriser les coûts de production et de faciliter la prise de décision grâce à des indicateurs de rentabilité.

---

**Projet : Valise Atelier**  
**Type :** Application Web de gestion  
**Backend :** Laravel / PHP  
**Frontend :** Blade / Bootstrap  
**Base de données :** MySQL
