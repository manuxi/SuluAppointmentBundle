<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Tests\Unit\Controller\Admin;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Manuxi\SuluAppointmentBundle\Controller\Admin\ResourceController;
use Manuxi\SuluAppointmentBundle\Entity\Resource;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Sulu\Bundle\ActivityBundle\Application\Collector\DomainEventCollectorInterface;
use Sulu\Bundle\CategoryBundle\Entity\CategoryRepositoryInterface;
use Sulu\Bundle\MediaBundle\Media\Manager\MediaManagerInterface;
use Sulu\Bundle\TagBundle\Tag\TagManagerInterface;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * @covers \Manuxi\SuluAppointmentBundle\Controller\Admin\ResourceController
 */
class ResourceControllerTest extends TestCase
{
    private EntityManagerInterface&MockObject $em;
    private EntityRepository&MockObject $resourceRepository;

    /** @var list<string> */
    private array $deniedPermissions = [];

    /** @var list<string> */
    private array $checkedPermissions = [];

    private ResourceController $controller;

    protected function setUp(): void
    {
        $this->em = $this->createMock(EntityManagerInterface::class);
        $this->resourceRepository = $this->createMock(EntityRepository::class);
        $this->em->method('getRepository')->willReturn($this->resourceRepository);

        $securityChecker = $this->createMock(SecurityCheckerInterface::class);
        $securityChecker->method('checkPermission')->willReturnCallback(
            function ($subject, $permission): bool {
                $this->checkedPermissions[] = $subject . ':' . $permission;
                if (in_array($permission, $this->deniedPermissions, true)) {
                    throw new AccessDeniedException();
                }

                return true;
            }
        );

        $this->controller = new ResourceController(
            $this->em,
            $securityChecker,
            $this->createMock(MediaManagerInterface::class),
            $this->createMock(DomainEventCollectorInterface::class),
            $this->createMock(CategoryRepositoryInterface::class),
            $this->createMock(TagManagerInterface::class),
        );
    }

    public function testCreateWithPublishRequiresLivePermission(): void
    {
        $this->deniedPermissions = ['live'];
        $this->em->expects($this->never())->method('persist');

        $this->expectException(AccessDeniedException::class);
        $this->controller->create($this->jsonRequest(['title' => 'Room 1'], ['action' => 'publish']));
    }

    public function testCreateWithoutPublishDoesNotRequireLivePermission(): void
    {
        $this->deniedPermissions = ['live'];

        $response = $this->controller->create($this->jsonRequest(['title' => 'Room 1']));

        $this->assertSame(201, $response->getStatusCode());
        $this->assertNotContains(Resource::SECURITY_CONTEXT . ':live', $this->checkedPermissions);
    }

    public function testUpdateWithPublishRequiresLivePermission(): void
    {
        $this->deniedPermissions = ['live'];
        $this->em->expects($this->never())->method('flush');

        $this->expectException(AccessDeniedException::class);
        $this->controller->update('res-1', $this->jsonRequest(['title' => 'Room 1'], ['action' => 'publish']));
    }

    public function testPostTriggerPublishRequiresLivePermission(): void
    {
        $this->deniedPermissions = ['live'];
        $this->resourceRepository->expects($this->never())->method('find');

        $this->expectException(AccessDeniedException::class);
        $this->controller->postTriggerAction('res-1', new Request(['action' => 'publish']));
    }

    public function testPostTriggerUnpublishRequiresLivePermission(): void
    {
        $this->deniedPermissions = ['live'];
        $this->resourceRepository->expects($this->never())->method('find');

        $this->expectException(AccessDeniedException::class);
        $this->controller->postTriggerAction('res-1', new Request(['action' => 'unpublish']));
    }

    public function testCreateRejectsInvalidJson(): void
    {
        $this->em->expects($this->never())->method('persist');

        $this->expectException(BadRequestHttpException::class);
        $this->controller->create(new Request([], [], [], [], [], [], '{broken'));
    }

    public function testUpdateRejectsEmptyBody(): void
    {
        $this->resourceRepository->method('find')->willReturn(new Resource());

        $this->expectException(BadRequestHttpException::class);
        $this->controller->update('res-1', new Request([], [], [], [], [], [], ''));
    }

    /**
     * @param array<string, mixed> $body
     * @param array<string, string> $query
     */
    private function jsonRequest(array $body, array $query = []): Request
    {
        return new Request($query, [], [], [], [], [], json_encode($body, \JSON_THROW_ON_ERROR));
    }
}
