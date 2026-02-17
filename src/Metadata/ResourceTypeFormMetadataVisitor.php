<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Metadata;

use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FieldMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadataVisitorInterface;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\ItemMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\OptionMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\SectionMetadata;
use Symfony\Contracts\Translation\TranslatorInterface;

class ResourceTypeFormMetadataVisitor implements FormMetadataVisitorInterface
{
    /**
     * @param string[] $resourceTypes
     */
    public function __construct(
        private array $resourceTypes,
        private TranslatorInterface $translator,
    ) {
    }

    public function visitFormMetadata(FormMetadata $formMetadata, string $locale, array $metadataOptions = []): void
    {
        if ('resource_details' !== $formMetadata->getKey()) {
            return;
        }

        $typeField = $this->findFieldByName($formMetadata->getItems(), 'type');
        if (!$typeField) {
            return;
        }

        $valuesOption = new OptionMetadata();
        $valuesOption->setName('values');
        $valuesOption->setType(OptionMetadata::TYPE_COLLECTION);

        $firstKey = null;
        foreach ($this->resourceTypes as $key) {
            if (null === $firstKey) {
                $firstKey = $key;
            }

            $translationKey = 'sulu_appointment.resource_type.' . $key;
            $label = $this->translator->trans($translationKey, [], 'admin', $locale);

            $valueOption = new OptionMetadata();
            $valueOption->setName($key);
            $valueOption->setTitle($label, $locale);
            $valuesOption->addValueOption($valueOption);
        }

        $typeField->addOption($valuesOption);

        if (null !== $firstKey) {
            $defaultValueOption = new OptionMetadata();
            $defaultValueOption->setName('default_value');
            $defaultValueOption->setValue($firstKey);
            $typeField->addOption($defaultValueOption);
        }
    }

    /**
     * @param ItemMetadata[] $items
     */
    private function findFieldByName(array $items, string $name): ?FieldMetadata
    {
        foreach ($items as $item) {
            if ($item instanceof FieldMetadata && $item->getName() === $name) {
                return $item;
            }

            if ($item instanceof SectionMetadata) {
                $found = $this->findFieldByName($item->getItems(), $name);
                if (null !== $found) {
                    return $found;
                }
            }
        }

        return null;
    }
}