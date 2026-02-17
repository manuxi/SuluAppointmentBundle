<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Service;

use Doctrine\ORM\EntityManagerInterface;
use Manuxi\SuluAppointmentBundle\Entity\AppointmentSettings;
use Symfony\Contracts\Translation\TranslatorInterface;

class AppointmentStatusSelect
{
    private const DEFAULT_COLORS = [
        'scheduled' => '#2196f3',
        'confirmed' => '#4caf50',
        'arrived' => '#ff9800',
        'cancelled' => '#f44336',
        'completed' => '#9e9e9e',
        'did_not_show' => '#795548',
    ];

    private const DEFAULT_VALUE = 'scheduled';

    private ?AppointmentSettings $cachedSettings = null;

    public function __construct(
        private EntityManagerInterface $em,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * Returns values for color_select form field.
     * Format: [{name, value, title}, ...]
     */
    public function getValues(?string $locale = null): array
    {
        $colors = $this->getStatusColors();
        $values = [];

        foreach ($colors as $key => $color) {
            $values[] = [
                'name' => $key,
                'value' => sprintf('%s:%s', $key, $color),
                'title' => $this->translator->trans(
                    'sulu_appointment.status.' . $key,
                    [],
                    'admin',
                    $locale
                ),
            ];
        }

        return $values;
    }

    public function getDefaultValue(): string
    {
        return self::DEFAULT_VALUE;
    }

    public function getColor(string $statusKey): string
    {
        $colors = $this->getStatusColors();

        return $colors[$statusKey] ?? '#cccccc';
    }

    public function getStatusName(string $statusKey, ?string $locale = null): string
    {
        return $this->translator->trans(
            'sulu_appointment.status.' . $statusKey,
            [],
            'admin',
            $locale
        );
    }

    /**
     * Convert stored key to color_select format (key:color).
     */
    public function toFormValue(?string $statusKey): ?string
    {
        if (null === $statusKey || '' === $statusKey) {
            return null;
        }

        return sprintf('%s:%s', $statusKey, $this->getColor($statusKey));
    }

    /**
     * Extract status key from color_select format (key:color → key).
     */
    public static function fromFormValue(?string $formValue): ?string
    {
        if (null === $formValue || '' === $formValue) {
            return null;
        }

        if (str_contains($formValue, ':')) {
            return explode(':', $formValue, 2)[0];
        }

        return $formValue;
    }

    private function getStatusColors(): array
    {
        $settings = $this->getSettings();

        return [
            'scheduled' => $settings->getStatusScheduledColor() ?? self::DEFAULT_COLORS['scheduled'],
            'confirmed' => $settings->getStatusConfirmedColor() ?? self::DEFAULT_COLORS['confirmed'],
            'arrived' => $settings->getStatusArrivedColor() ?? self::DEFAULT_COLORS['arrived'],
            'cancelled' => $settings->getStatusCancelledColor() ?? self::DEFAULT_COLORS['cancelled'],
            'completed' => $settings->getStatusCompletedColor() ?? self::DEFAULT_COLORS['completed'],
            'did_not_show' => $settings->getStatusDidNotShowColor() ?? self::DEFAULT_COLORS['did_not_show'],
        ];
    }

    private function getSettings(): AppointmentSettings
    {
        if (null === $this->cachedSettings) {
            $this->cachedSettings = $this->em
                ->getRepository(AppointmentSettings::class)
                ->findOneBy([]);

            if (null === $this->cachedSettings) {
                $this->cachedSettings = new AppointmentSettings();
            }
        }

        return $this->cachedSettings;
    }
}