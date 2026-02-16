<?php
/**
 * Adds "Date d'expiration" to the product form (PS 8).
 *
 * @author    NutriSport
 * @copyright 2025
 * @license   AFL-3.0
 */

declare(strict_types=1);

namespace PrestaShop\Module\ExpiryDate\Form;

use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\FormBuilderInterface;

final class ProductFormModifier
{
    public function modify(FormBuilderInterface $formBuilder, ?string $expiryDate = null): void
    {
        $data = null;
        if ($expiryDate !== null && $expiryDate !== '') {
            try {
                $data = new \DateTimeImmutable($expiryDate);
            } catch (\Exception $e) {
                $data = null;
            }
        }

        $formBuilder->add('expirydate_expiry_date', DateType::class, [
            'label' => "Date d'expiration",
            'required' => false,
            'widget' => 'single_text',
            'data' => $data,
            'empty_data' => null,
        ]);
    }
}
