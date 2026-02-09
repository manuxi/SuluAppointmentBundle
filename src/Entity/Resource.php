<?php

namespace Manuxi\SuluAppointmentBundle\Entity;

class Resource
{
    public const RESOURCE_KEY = 'appointment_resources';
    public const LIST_KEY = 'resources';
    public const FORM_KEY = 'resource_details';

    private ?int $id = null;

    private string $title = '';

    private string $type = 'doctor'; // doctor, room, device

    private string $color = '#3788d8';

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): self
    {
        $this->title = $title;
        return $this;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): self
    {
        $this->type = $type;
        return $this;
    }

    public function getColor(): string
    {
        return $this->color;
    }

    public function setColor(string $color): self
    {
        $this->color = $color;
        return $this;
    }
}
