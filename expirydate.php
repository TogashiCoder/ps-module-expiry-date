<?php
/**
 * Date d'expiration produit – PrestaShop module
 * One expiry date per product; BO form/list, FO display.
 *
 * @author    NutriSport
 * @copyright 2025
 * @license   AFL-3.0
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class ExpiryDate extends Module
{
    const TABLE_NAME = 'product_expiry';

    public function __construct()
    {
        $this->name = 'expirydate';
        $this->tab = 'front_office_features';
        $this->version = '1.0.0';
        $this->author = 'NutriSport';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = [
            'min' => '8.0.0',
            'max' => '9.99.99',
        ];
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('Date d\'expiration produit');
        $this->description = $this->l('Ajoute une date d\'expiration par produit. Champ et colonne en BO, affichage sur la fiche produit FO.');
    }

    public function install()
    {
        return parent::install()
            && $this->installTable()
            && $this->registerHook('displayProductAdditionalInfo')
            && $this->registerHook('actionProductFormBuilderModifier')
            && $this->registerHook('actionAfterCreateProductFormHandler')
            && $this->registerHook('actionAfterUpdateProductFormHandler')
            && $this->registerHook('actionProductGridDefinitionModifier')
            && $this->registerHook('actionProductGridQueryBuilderModifier');
    }

    public function uninstall()
    {
        return $this->uninstallTable() && parent::uninstall();
    }

    protected function installTable()
    {
        $sql = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . self::TABLE_NAME . '` (
            `id_product` INT(10) UNSIGNED NOT NULL,
            `expiry_date` DATE NULL DEFAULT NULL,
            `date_add` DATETIME NOT NULL,
            `date_upd` DATETIME NOT NULL,
            PRIMARY KEY (`id_product`),
            KEY `idx_expiry_date` (`expiry_date`)
        ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4;';

        return Db::getInstance()->execute($sql);
    }

    protected function uninstallTable()
    {
        return Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . self::TABLE_NAME . '`');
    }

    /**
     * FO – display "Expire le : JJ/MM/AAAA" on product page if date set
     */
    public function hookDisplayProductAdditionalInfo(array $params)
    {
        $idProduct = (int) ($params['product']['id_product'] ?? 0);
        if (!$idProduct) {
            return '';
        }

        $date = $this->getExpiryDate($idProduct);
        if ($date === null) {
            return '';
        }

        $this->smarty->assign([
            'expiry_date_formatted' => date('d/m/Y', strtotime($date)),
        ]);

        return $this->fetch('module:expirydate/views/templates/hook/displayProductAdditionalInfo.tpl');
    }

    /**
     * BO – add "Date d'expiration" field to product form (PS 8)
     */
    public function hookActionProductFormBuilderModifier(array $params)
    {
        $formBuilder = $params['form_builder'];
        $idProduct = isset($params['id']) ? (int) $params['id'] : 0;
        $expiryDate = $idProduct ? $this->getExpiryDate($idProduct) : null;

        try {
            $modifier = \PrestaShop\PrestaShop\Adapter\SymfonyContainer::getInstance()
                ->get('expirydate.form.product_form_modifier');
            $modifier->modify($formBuilder, $expiryDate);
        } catch (\Exception $e) {
            // Fallback: add field directly if service not available
            $formBuilder->add('expirydate_expiry_date', \Symfony\Component\Form\Extension\Core\Type\DateType::class, [
                'label' => $this->l('Date d\'expiration'),
                'required' => false,
                'widget' => 'single_text',
                'data' => $expiryDate ? new \DateTime($expiryDate) : null,
                'empty_data' => null,
            ]);
        }
    }

    /**
     * BO – save expiry date after product create
     */
    public function hookActionAfterCreateProductFormHandler(array $params)
    {
        $this->saveExpiryFromForm($params);
    }

    /**
     * BO – save expiry date after product update
     */
    public function hookActionAfterUpdateProductFormHandler(array $params)
    {
        $this->saveExpiryFromForm($params);
    }

    protected function saveExpiryFromForm(array $params)
    {
        $idProduct = (int) ($params['id'] ?? $params['form_data']['id'] ?? 0);
        if (!$idProduct) {
            return;
        }
        $formData = $params['form_data'] ?? [];

        $value = $formData['expirydate_expiry_date'] ?? null;
        $date = null;
        if ($value instanceof \DateTimeInterface) {
            $date = $value->format('Y-m-d');
        } elseif (is_string($value) && $value !== '') {
            $date = date('Y-m-d', strtotime($value));
        }

        $this->setExpiryDate($idProduct, $date);
    }

    /**
     * BO – add "Date d'expiration" column to product grid (PS 8)
     */
    public function hookActionProductGridDefinitionModifier(array $params)
    {
        $definition = $params['definition'];
        $column = new \PrestaShop\PrestaShop\Core\Grid\Column\Type\DataColumn('expirydate_expiry_date');
        $column->setName($this->l('Date d\'expiration'));
        $column->setOptions(['field' => 'expirydate_expiry_date']);
        $definition->getColumns()->addAfter('price', $column);
    }

    /**
     * BO – provide expiry date data for product grid
     */
    public function hookActionProductGridQueryBuilderModifier(array $params)
    {
        $searchQueryBuilder = $params['search_query_builder'];
        $table = '`' . _DB_PREFIX_ . self::TABLE_NAME . '`';
        $searchQueryBuilder->addSelect('expiry.`expiry_date` AS `expirydate_expiry_date`');
        $searchQueryBuilder->leftJoin('p', $table, 'expiry', 'expiry.`id_product` = p.`id_product`');
    }

    public function getExpiryDate($idProduct)
    {
        $sql = 'SELECT `expiry_date` FROM `' . _DB_PREFIX_ . self::TABLE_NAME . '`
                WHERE `id_product` = ' . (int) $idProduct;
        $result = Db::getInstance()->getValue($sql);

        return $result ?: null;
    }

    public function setExpiryDate($idProduct, $date)
    {
        $idProduct = (int) $idProduct;
        $now = date('Y-m-d H:i:s');

        if ($date === null || $date === '') {
            return Db::getInstance()->delete(self::TABLE_NAME, 'id_product = ' . $idProduct);
        }

        $date = date('Y-m-d', strtotime($date));
        $exists = Db::getInstance()->getValue(
            'SELECT 1 FROM `' . _DB_PREFIX_ . self::TABLE_NAME . '` WHERE `id_product` = ' . $idProduct
        );

        if ($exists) {
            return Db::getInstance()->update(
                self::TABLE_NAME,
                [
                    'expiry_date' => pSQL($date),
                    'date_upd' => $now,
                ],
                'id_product = ' . $idProduct
            );
        }

        return Db::getInstance()->insert(
            self::TABLE_NAME,
            [
                'id_product' => $idProduct,
                'expiry_date' => pSQL($date),
                'date_add' => $now,
                'date_upd' => $now,
            ]
        );
    }
}
