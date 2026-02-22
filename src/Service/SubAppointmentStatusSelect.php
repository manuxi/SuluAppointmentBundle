<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Service;

use Doctrine\ORM\EntityManagerInterface;
use Manuxi\SuluAppointmentBundle\Entity\AppointmentSettings;
use Symfony\Contracts\Translation\TranslatorInterface;

class SubAppointmentStatusSelect
{
    private const DEFAULT_COLORS = [
        'scheduled' => '#2196f3',
        'waiting' => '#90caf9',
        'in_treatment' => '#ff9800',
        'paused' => '#9c27b0',
        'completed' => '#4caf50',
        'cancelled' => '#f44336',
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
                    'sulu_appointment.sub_status.' . $key,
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

    /**
     * Extract status key from color_select format (key:color → key).
     * Also handles raw keys gracefully.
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
            'scheduled' => $settings->getSubStatusScheduledColor() ?? self::DEFAULT_COLORS['scheduled'],
            'waiting' => $settings->getSubStatusWaitingColor() ?? self::DEFAULT_COLORS['waiting'],
            'in_treatment' => $settings->getSubStatusInTreatmentColor() ?? self::DEFAULT_COLORS['in_treatment'],
            'paused' => $settings->getSubStatusPausedColor() ?? self::DEFAULT_COLORS['paused'],
            'completed' => $settings->getSubStatusCompletedColor() ?? self::DEFAULT_COLORS['completed'],
            'cancelled' => $settings->getSubStatusCancelledColor() ?? self::DEFAULT_COLORS['cancelled'],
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
