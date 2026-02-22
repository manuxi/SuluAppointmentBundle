<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Metadata;

use Doctrine\ORM\EntityManagerInterface;
use Manuxi\SuluAppointmentBundle\Entity\Resource;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FieldMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadataVisitorInterface;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\ItemMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\OptionMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\SectionMetadata;

class SubAppointmentFormMetadataVisitor implements FormMetadataVisitorInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    public function visitFormMetadata(FormMetadata $formMetadata, string $locale, array $metadataOptions = []): void
    {
        if ('sub_appointment_details' !== $formMetadata->getKey()) {
            return;
        }

        $resourceField = $this->findFieldByName($formMetadata->getItems(), 'resource');
        if (!$resourceField) {
            return;
        }

        $defaultResource = $this->em->getRepository(Resource::class)
            ->findOneBy(['isDefault' => true, 'active' => true]);

        if ($defaultResource) {
            $defaultValueOption = new OptionMetadata();
            $defaultValueOption->setName('default_value');
            $defaultValueOption->setValue($defaultResource->getId());
            $resourceField->addOption($defaultValueOption);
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
