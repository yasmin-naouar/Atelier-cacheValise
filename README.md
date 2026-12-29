# Valise Atelier

Application de gestion des cache-valises : production par lots, charges, ventes, caisse et rentabilité.
Le projet consiste à développer une application web permettant de gérer l’activité de fabrication et de 
commercialisation de cache-valises. L’application couvre le cycle allant de l’enregistrement des charges de 
fabrication jusqu’à la vente des produits, au suivi des règlements et au contrôle de la trésorerie. 
Objectifs 
• Centraliser les achats de tissu, les frais de couture, d’impression et les autres charges. 
• Organiser la fabrication par lots et calculer le coût de revient de chaque lot et de chaque unité. 
• Enregistrer les ventes, les factures, les paiements partiels et les montants restant dus. 
• Suivre les alimentations, entrées et sorties de l’unique caisse. 
• Calculer le chiffre d’affaires, le coût des produits vendus et la marge réalisée. 
• Produire des états consultables et exportables en PDF ou Excel. 

Couche 	                  Technologie / responsabilité 
Backend 	        Laravel 12-13, PHP, validation serveur et logique métier. 
Frontend 	        Blade et Bootstrap 5, interface responsive. 
Base de données 	MySQL, clés étrangères, index et contraintes d’unicité. 
Authentification 	Laravel Breeze, un seul compte administrateur. 
Services métier 	ProductionCostService, SalesService, CashService. 
PDF 	            Laravel DomPDF ou solution compatible. 
Excel 	            Laravel Excel ou export CSV selon les besoins. 
Graphiques          Chart.js pour les indicateurs du tableau de bord. 
