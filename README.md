# ps-module-expiry-date

Module PrestaShop : **Date d'expiration par produit**.

- **Stockage** : une date d'expiration par produit (nullable).
- **Back Office** : champ "Date d'expiration" sur la fiche produit ; colonne dans la liste produits.
- **Front Office** : affiche "Expire le : JJ/MM/AAAA" sur la fiche produit si la date est renseignée ; sinon rien.

## Prérequis / Compatibility

- PrestaShop 8.0 – 9.x (tested on 8.x and 9.x)

## Installation

1. (Recommandé) Dans le dossier du module : `composer install` (pour l’autoload PSR-4).
2. Cloner le module dans `modules/` de votre installation PrestaShop :
   ```bash
   cd /chemin/vers/presta-site
   git clone https://github.com/TogashiCoder/ps-module-expiry-date.git modules/expirydate
   ```
   Le dossier du module doit s’appeler `expirydate` (nom technique du module).

3. Dans le Back Office : **Modules > Module Manager**, rechercher **"Date d'expiration produit"**, puis **Installer**.

4. Vider le cache si besoin. Aucun secret ni clé requise ; le module ne stocke que la date d’expiration par produit.

## Utilisation

- **BO – Fiche produit** : éditer un produit, renseigner le champ "Date d'expiration" (optionnel), enregistrer.
- **BO – Liste produits** : la colonne "Date d'expiration" affiche la date ou est vide.
- **FO – Fiche produit** : si une date est renseignée, le bloc "Expire le : JJ/MM/AAAA" s’affiche ; sinon rien.

## Structure

- `expirydate.php` : classe principale, hooks, install/uninstall, get/set expiry.
- `config.xml` : métadonnées du module.
- Table en BDD : `ps_product_expiry` (`id_product`, `expiry_date`, `date_add`, `date_upd`).
- `views/templates/hook/` : template FO pour l’affichage sur la fiche produit.

## Licence

AFL-3.0
