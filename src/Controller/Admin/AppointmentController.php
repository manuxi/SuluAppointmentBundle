<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Controller\Admin;

use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Manuxi\SuluAdminExtrasBundle\Api\CollisionCheckInterface;
use Manuxi\SuluAdminExtrasBundle\Service\ColorPaletteProvider;
use Manuxi\SuluAppointmentBundle\Domain\Event\AppointmentCreatedEvent;
use Manuxi\SuluAppointmentBundle\Domain\Event\AppointmentModifiedEvent;
use Manuxi\SuluAppointmentBundle\Domain\Event\AppointmentRemovedEvent;
use Manuxi\SuluAppointmentBundle\Entity\Appointment;
use Manuxi\SuluAppointmentBundle\Entity\AppointmentDimensionContent;
use Manuxi\SuluAppointmentBundle\Entity\AppointmentSettings;
use Manuxi\SuluAppointmentBundle\Entity\Resource;
use Manuxi\SuluAppointmentBundle\Exception\AppointmentCollisionException;
use Manuxi\SuluAppointmentBundle\Exception\StartAfterEndException;
use Manuxi\SuluAppointmentBundle\Repository\AppointmentRepository;
use Manuxi\SuluAppointmentBundle\Service\AppointmentStatusSelect;
use Manuxi\SuluAppointmentBundle\Service\AvailableTimeService;
use Sulu\Bundle\ActivityBundle\Application\Collector\DomainEventCollectorInterface;
use Sulu\Bundle\CategoryBundle\Entity\CategoryRepositoryInterface;
use Sulu\Bundle\ContactBundle\Entity\Contact;
use Sulu\Bundle\ContactBundle\Entity\Email;
use Sulu\Bundle\ContactBundle\Entity\EmailType;
use Sulu\Bundle\ContactBundle\Entity\Phone;
use Sulu\Bundle\ContactBundle\Entity\PhoneType;
use Sulu\Bundle\MediaBundle\Media\Manager\MediaManagerInterface;
use Sulu\Bundle\TagBundle\Tag\TagManagerInterface;
use Sulu\Bundle\TrashBundle\Application\TrashManager\TrashManagerInterface;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Sulu\Content\Domain\Model\DimensionContentInterface;
use Sulu\Content\Domain\Model\WorkflowInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/api')]
class AppointmentController implements CollisionCheckInterface
{
    use JsonRequestTrait;

    private const DATE_FIELDS = ['start', 'end', 'arrivedAt'];
    private const INACTIVE_STATUSES = ['cancelled', 'deleted'];

    public function __construct(
        private readonly AppointmentRepository $repository,
        private readonly SecurityCheckerInterface $securityChecker,
        private readonly EntityManagerInterface $em,
        private readonly AppointmentStatusSelect $statusSelect,
        private readonly DomainEventCollectorInterface $domainEventCollector,
        private readonly TrashManagerInterface $trashManager,
        private readonly AvailableTimeService $availableTimeService,
        private readonly MediaManagerInterface $mediaManager,
        private readonly CategoryRepositoryInterface $categoryRepository,
        private readonly TagManagerInterface $tagManager,
        private readonly ColorPaletteProvider $colorPaletteProvider
    ) {
    }

    #[Route('/appointments/next-slot', name: 'sulu_appointment.get_next_slot', methods: ['GET'], priority: 10)]
    public function getNextSlot(Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'view');

        $dateParam = $request->query->get('date');
        $locale = $request->query->get('locale', 'de');
        $slotDuration = (int) $request->query->get('duration', 15);

        if (!$dateParam) {
            $date = new DateTime();
        } else {
            $date = $this->hydrateDateTime($dateParam);
            if (!$date) {
                $date = new DateTime();
            }
        }

        $settings = $this->em->getRepository(AppointmentSettings::class)->findOneBy([]);

        $defaultResource = $this->em->getRepository(Resource::class)->findOneBy(['isDefault' => true, 'active' => true]);
        $defaultResourceId = $defaultResource ? $defaultResource->getId() : null;

        $nextSlot = $this->findNextFreeSlot($date, $settings, $locale, $slotDuration);

        return new JsonResponse([
            'start' => $nextSlot ? $nextSlot['start']->format('c') : null,
            'end' => $nextSlot ? $nextSlot['end']->format('c') : null,
            'defaultResource' => $defaultResourceId,
        ]);
    }

    private function hydrateDateTime($value): ?DateTime
    {
        if (empty($value) || $value === 'undefined' || $value === 'null') {
            return null;
        }

        if (is_array($value)) {
            if (isset($value['date'])) {
                $dateStr = $value['date'];
                if (isset($value['time'])) {
                    $dateStr = explode('T', $dateStr)[0] . ' ' . $value['time'];
                }
                $value = $dateStr;
            } else {
                return null;
            }
        }

        try {
            return new DateTime($value);
        } catch (Exception $e) {
            return null;
        }
    }



    private function findBestContent(Appointment $appointment, string $locale): ?AppointmentDimensionContent
    {
        $draft = $this->findContent($appointment, $locale, DimensionContentInterface::STAGE_DRAFT);
        if ($draft) {
            return $draft;
        }

        return $this->findContent($appointment, $locale, DimensionContentInterface::STAGE_LIVE);
    }

    private function findContent(Appointment $appointment, string $locale, string $stage): ?AppointmentDimensionContent
    {
        return $appointment->getDimensionContents()->filter(function (AppointmentDimensionContent $c) use ($locale, $stage) {
            return $c->getLocale() === $locale
                && $c->getStage() === $stage
                && $c->getVersion() === DimensionContentInterface::CURRENT_VERSION;
        })->first() ?: null;
    }

    private function findNextFreeSlot(DateTime $date, ?AppointmentSettings $settings, string $locale, int $durationMinutes, int $attempts = 0): ?array
    {
        // Prevent infinite loop if settings are utterly broken
        if ($attempts > 60) {
            return null; // Could not find a slot within 60 days
        }

        $businessHours = $this->availableTimeService->getAvailablePeriodsForDay($date, $settings);

        // If no business hours (e.g. weekend, holiday, disabled day), try next day
        if (empty($businessHours)) {
            $nextDay = (clone $date)->modify('+1 day')->setTime(0, 0, 0);
            return $this->findNextFreeSlot($nextDay, $settings, $locale, $durationMinutes, $attempts + 1);
        }

        $dayStart = (clone $date)->setTime(0, 0, 0);
        $dayEnd = (clone $date)->setTime(23, 59, 59);

        // Exclude cancelled and deleted appointments
        $existingAppointments = $this->repository->findForCalendar($locale, $dayStart, $dayEnd);
        $bookedSlots = [];

        foreach ($existingAppointments as $appointment) {
            $content = $this->findBestContent($appointment, $locale);
            if ($content && $content->getStart() && $content->getEnd()) {
                if (in_array($content->getStatus(), ['cancelled', 'deleted'])) {
                    continue; // Skip these, slot is free
                }
                $bookedSlots[] = [
                    'start' => $content->getStart(),
                    'end' => $content->getEnd(),
                ];
            }
        }

        $now = new DateTime();
        $isToday = $date->format('Y-m-d') === $now->format('Y-m-d');

        foreach ($businessHours as $period) {
            $periodStart = (clone $date)->setTime(
                (int) explode(':', $period['start'])[0],
                (int) explode(':', $period['start'])[1]
            );
            $periodEnd = (clone $date)->setTime(
                (int) explode(':', $period['end'])[0],
                (int) explode(':', $period['end'])[1]
            );

            $slotStart = clone $periodStart;

            if ($isToday && $slotStart < $now) {
                // Adjust start time to the next 15 min block past "now"
                $minutes = (int) $now->format('i');
                $roundedMinutes = (int) (ceil($minutes / 15) * 15);
                if ($roundedMinutes >= 60) {
                    $slotStart = (clone $now)->setTime((int) $now->format('H') + 1, 0, 0);
                } else {
                    $slotStart = (clone $now)->setTime((int) $now->format('H'), $roundedMinutes, 0);
                }

                if ($slotStart < $periodStart) {
                    $slotStart = clone $periodStart;
                }
            }

            while ($slotStart < $periodEnd) {
                $slotEnd = (clone $slotStart)->modify("+{$durationMinutes} minutes");

                if ($slotEnd > $periodEnd) {
                    break;
                }

                $hasConflict = false;
                foreach ($bookedSlots as $booked) {
                    if ($slotStart < $booked['end'] && $slotEnd > $booked['start']) {
                        $hasConflict = true;

                        // Push slotStart to the end of the booked appointment
                        $slotStart = new DateTime($booked['end']->format('Y-m-d H:i:s'));

                        // Round UP to the next 15-minute grid to maintain clean scheduling
                        $minutes = (int) $slotStart->format('i');
                        if ($minutes % 15 !== 0) {
                            $roundedMinutes = (int) (ceil($minutes / 15) * 15);
                            if ($roundedMinutes >= 60) {
                                $slotStart->setTime((int) $slotStart->format('H') + 1, 0, 0);
                            } else {
                                $slotStart->setTime((int) $slotStart->format('H'), $roundedMinutes, 0);
                            }
                        }
                        break;
                    }
                }

                if (!$hasConflict) {
                    return ['start' => $slotStart, 'end' => $slotEnd];
                }
            }
        }

        // If we reach here, the day is full. Jump to next day.
        $nextDay = (clone $date)->modify('+1 day')->setTime(0, 0, 0);
        return $this->findNextFreeSlot($nextDay, $settings, $locale, $durationMinutes, $attempts + 1);
    }

    #[Route('/appointments/defaults', name: 'sulu_appointment.get_defaults', methods: ['GET'], priority: 10)]
    public function getDefaults(Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'view');

        $dateParam = $request->query->get('date');
        $locale = $request->query->get('locale', 'de');
        $slotDuration = (int) $request->query->get('duration', 15);

        if (!$dateParam) {
            $date = new DateTime();
        } else {
            $date = $this->hydrateDateTime($dateParam);
            if (!$date) {
                $date = new DateTime();
            }
        }

        $settings = $this->em->getRepository(AppointmentSettings::class)->findOneBy([]);

        $defaultResource = $this->em->getRepository(Resource::class)->findOneBy(['isDefault' => true, 'active' => true]);
        $defaultResourceId = $defaultResource ? $defaultResource->getId() : null;

        $timeParam = $request->query->get('time');
        if ($timeParam) {
            try {
                $start = new DateTime($date->format('Y-m-d') . ' ' . $timeParam);
            } catch (Exception $e) {
                throw new BadRequestHttpException('Invalid value for "time".', $e);
            }
            $end = clone $start;
            $end->modify("+{$slotDuration} minutes");

            return new JsonResponse([
                'start' => $start->format('c'),
                'end' => $end->format('c'),
                'defaultResource' => $defaultResourceId,
            ]);
        }

        $nextSlot = $this->findNextFreeSlot($date, $settings, $locale, $slotDuration);

        return new JsonResponse([
            'start' => $nextSlot ? $nextSlot['start']->format('c') : null,
            'end' => $nextSlot ? $nextSlot['end']->format('c') : null,
            'defaultResource' => $defaultResourceId,
        ]);
    }

    #[Route('/appointments/available-slots', name: 'sulu_appointment.get_available_slots', methods: ['GET'], priority: 10)]
    public function getAvailableSlots(Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'view');

        $dateParam = $request->query->get('startDate');
        $locale = $request->query->get('locale', 'de');
        $durationMinutes = (int) $request->query->get('duration', 60);
        $daysParam = $request->query->get('days', '1,2,3,4,5');
        $activeDays = array_map('intval', explode(',', $daysParam));

        if (!$dateParam) {
            $baseDate = new DateTime();
        } else {
            $baseDate = $this->hydrateDateTime($dateParam);
            if (!$baseDate) {
                $baseDate = new DateTime();
            }
        }
        $baseDate->setTime(0, 0, 0);

        $settings = $this->em->getRepository(AppointmentSettings::class)->findOneBy([]);

        $results = [];
        $daysChecked = 0;

        $currentDate = clone $baseDate;

        while (count($results) < 5 && $daysChecked < 30) {
            $daysChecked++;

            $dayOfWeek = (int) $currentDate->format('N');
            if (!in_array($dayOfWeek, $activeDays)) {
                $currentDate->modify('+1 day');
                continue;
            }

            $businessHours = $this->availableTimeService->getAvailablePeriodsForDay($currentDate, $settings);
            if (empty($businessHours)) {
                $currentDate->modify('+1 day');
                continue;
            }

            $dayStart = (clone $currentDate)->setTime(0, 0, 0);
            $dayEnd = (clone $currentDate)->setTime(23, 59, 59);

            $existingAppointments = $this->repository->findForCalendar($locale, $dayStart, $dayEnd);
            $bookedSlots = [];

            foreach ($existingAppointments as $appointment) {
                $content = $this->findBestContent($appointment, $locale);
                if ($content && $content->getStart() && $content->getEnd()) {
                    if (in_array($content->getStatus(), ['cancelled', 'deleted'])) {
                        continue;
                    }
                    $bookedSlots[] = [
                        'start' => $content->getStart(),
                        'end' => $content->getEnd(),
                    ];
                }
            }

            $now = new DateTime();
            $isToday = $currentDate->format('Y-m-d') === $now->format('Y-m-d');

            $daySlots = [];

            foreach ($businessHours as $period) {
                $periodStart = (clone $currentDate)->setTime(
                    (int) explode(':', $period['start'])[0],
                    (int) explode(':', $period['start'])[1]
                );
                $periodEnd = (clone $currentDate)->setTime(
                    (int) explode(':', $period['end'])[0],
                    (int) explode(':', $period['end'])[1]
                );

                $slotStart = clone $periodStart;

                if ($isToday && $slotStart < $now) {
                    $minutes = (int) $now->format('i');
                    $roundedMinutes = (int) (ceil($minutes / 15) * 15);
                    if ($roundedMinutes >= 60) {
                        $slotStart = (clone $now)->setTime((int) $now->format('H') + 1, 0, 0);
                    } else {
                        $slotStart = (clone $now)->setTime((int) $now->format('H'), $roundedMinutes, 0);
                    }

                    if ($slotStart < $periodStart) {
                        $slotStart = clone $periodStart;
                    }
                }

                while ($slotStart < $periodEnd) {
                    $slotEnd = (clone $slotStart)->modify("+{$durationMinutes} minutes");

                    if ($slotEnd > $periodEnd) {
                        break;
                    }

                    $hasConflict = false;
                    foreach ($bookedSlots as $booked) {
                        if ($slotStart < $booked['end'] && $slotEnd > $booked['start']) {
                            $hasConflict = true;

                            $slotStart = new DateTime($booked['end']->format('Y-m-d H:i:s'));

                            $minutes = (int) $slotStart->format('i');
                            if ($minutes % 15 !== 0) {
                                $roundedMinutes = (int) (ceil($minutes / 15) * 15);
                                if ($roundedMinutes >= 60) {
                                    $slotStart->setTime((int) $slotStart->format('H') + 1, 0, 0);
                                } else {
                                    $slotStart->setTime((int) $slotStart->format('H'), $roundedMinutes, 0);
                                }
                            }
                            break;
                        }
                    }

                    if (!$hasConflict) {
                        $daySlots[] = $slotStart->format('H:i');
                        $slotStart->modify("+15 minutes"); // Step by 15 mins
                    }
                }
            }

            if (!empty($daySlots)) {
                $fmt = new \IntlDateFormatter(
                    $locale . '_' . strtoupper($locale),
                    \IntlDateFormatter::FULL,
                    \IntlDateFormatter::NONE,
                    'Europe/Berlin',
                    \IntlDateFormatter::GREGORIAN,
                    'EEEE, dd. MMM'
                );

                $results[] = [
                    'date' => $currentDate->format('Y-m-d'),
                    'displayDate' => $fmt->format($currentDate),
                    'slots' => $daySlots
                ];
            }

            $currentDate->modify('+1 day');
        }

        return new JsonResponse([
            'results' => $results
        ]);
    }

    #[Route('/appointments', name: 'sulu_appointment.get_appointments', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'view');

        $locale = $request->query->get('locale', 'de');
        $date = $request->query->get('date');

        if ($date && $startDate = $this->hydrateDateTime($date)) {
            $start = $startDate;
            $end = (clone $start)->modify('+1 day');
        } else {
            $start = ($request->query->has('start') && $s = $this->hydrateDateTime($request->query->get('start')))
                ? $s
                : new DateTime('first day of this month');
            $end = ($request->query->has('end') && $e = $this->hydrateDateTime($request->query->get('end')))
                ? $e
                : new DateTime('last day of this month');
        }

        $showCompleted = $request->query->getBoolean('showCompleted', false);
        $sortBy = $request->query->get('sortBy', 'start');
        $sortOrder = strtoupper($request->query->get('sortOrder', 'ASC'));

        $appointments = $this->repository->findForCalendar($locale, $start, $end, null, []);

        $data = [];
        foreach ($appointments as $appointment) {
            $content = $this->findBestContent($appointment, $locale);

            if (!$content) {
                continue;
            }

            if (!$showCompleted && $content->getStatus() === 'completed') {
                continue;
            }

            $data[] = $this->serializeContent($appointment, $content, false);
        }

        usort($data, function (array $a, array $b) use ($sortBy, $sortOrder): int {
            $valA = $a[$sortBy] ?? null;
            $valB = $b[$sortBy] ?? null;

            if ($valA === null && $valB === null) {
                return 0;
            }
            if ($valA === null) {
                return 1;
            }
            if ($valB === null) {
                return -1;
            }

            $cmp = $valA <=> $valB;

            return $sortOrder === 'DESC' ? -$cmp : $cmp;
        });

        return new JsonResponse([
            '_embedded' => ['appointments' => array_values($data)],
            'total' => count($data),
        ]);
    }

    private function serializeContent(
        Appointment $appointment,
        ?AppointmentDimensionContent $content,
        bool $forForm = false
    ): array {
        if (!$content) {
            return ['id' => $appointment->getId()];
        }

        $rawStatus = $content->getStatus() ?? $this->statusSelect->getDefaultValue();

        $isPublished = false;
        $publishedDate = null;

        $live = $this->findContent($appointment, $content->getLocale(), DimensionContentInterface::STAGE_LIVE);
        if ($live) {
            $isPublished = true;
            $publishedDate = method_exists($live, 'getWorkflowPublished') && $live->getWorkflowPublished() ? $live->getWorkflowPublished() : new \DateTime();
        }

        $resource = $content->getAppointmentResource();

        $resourceIcon = $resource ? $resource->getIcon() : null;
        $resourceDim = $resource ? $resource->getDimensionContents()->first() : null;
        $resourceName = $resourceDim ? $resourceDim->getTitle() : null;
        $resourceDisplay = null;
        if ($resourceName) {
            $resourceDisplay = $resourceIcon
                ? $resourceIcon . ' ' . $resourceName
                : $resourceName;
        }

        $contact = $content->getSuluContact();

        $cName = $content->getCustomerName();
        $cEmail = $content->getCustomerEmail();
        $cPhone = $content->getCustomerPhone();

        if ($contact) {
            $firstName = method_exists($contact, 'getFirstName') ? $contact->getFirstName() : '';
            $lastName = method_exists($contact, 'getLastName') ? $contact->getLastName() : '';
            $fullName = trim($firstName . ' ' . $lastName);
            $cName = $fullName ?: $cName;

            $emailObj = $contact->getEmails()->first();
            if ($emailObj) {
                $cEmail = $emailObj->getEmail();
            }

            $phoneObj = $contact->getPhones()->first();
            if ($phoneObj) {
                $cPhone = $phoneObj->getPhone();
            }
        }

        $creatorUser = $content->getCreator();
        $changerUser = $content->getChanger();
        $creatorName = '';
        if ($creatorUser && $creatorUser->getContact()) {
            $creatorName = trim($creatorUser->getContact()->getFirstName() . ' ' . $creatorUser->getContact()->getLastName());
        }
        $changerName = '';
        if ($changerUser && $changerUser->getContact()) {
            $changerName = trim($changerUser->getContact()->getFirstName() . ' ' . $changerUser->getContact()->getLastName());
        }

        // Extract the raw type key from "key:color" format if it contains a colon
        $rawType = method_exists($content, 'getType') ? $content->getType() : null;
        $typeId = $rawType ?: 'default';
        if (\str_contains($typeId, ':')) {
            $typeId = \explode(':', $typeId, 2)[0];
        }

        $typeName = current($this->colorPaletteProvider->getValues('appointment_types'))['title'] ?? $typeId;
        $typeColor = '#cccccc';
        foreach ($this->colorPaletteProvider->getValues('appointment_types') as $val) {
            if ($val['name'] === $typeId) {
                $typeName = $val['title'];
                $typeColor = explode(':', $val['value'])[1] ?? '#cccccc';
                break;
            }
        }

        return [
            'id' => $appointment->getId(),
            'title' => $content->getTitle(),
            'type' => $rawType,
            'titleWithDate' => $this->buildTitleWithDate($content),
            'description' => $content->getDescription(),
            'notes' => $content->getNotes(),
            'start' => $content->getStart() ? $content->getStart()->format(DATE_ATOM) : null,
            'end' => $content->getEnd() ? $content->getEnd()->format(DATE_ATOM) : null,
            'arrivedAt' => $content->getArrivedAt() ? $content->getArrivedAt()->format(DATE_ATOM) : null,
            'startTime' => $content->getStart() ? $content->getStart()->format('H:i') : null,
            'endTime' => $content->getEnd() ? $content->getEnd()->format('H:i') : null,
            'arrivedAtTime' => $content->getArrivedAt() ? $content->getArrivedAt()->format('H:i') : null,
            'waitingTime' => $this->computeWaitingTime($content),
            'status' => $rawStatus,
            'typeColor' => $this->statusSelect->getColor($rawStatus),
            'typeName' => $this->statusSelect->getStatusName($rawStatus),
            'typeRaw' => $rawStatus,
            'appointmentTypeColor' => $typeColor,
            'appointmentTypeName' => $typeName,
            'appointmentTypeRaw' => $typeId,
            'resource' => $content->getResourceId(),
            'resourceId' => $content->getResourceId(),
            'resourceType' => $resource ? $resource->getType() : null,
            'resourceName' => $resourceName,
            'resourceIcon' => $resourceIcon,
            'resourceDisplay' => $resourceDisplay,
            'resourceColor' => $resource ? $resource->getColor() : null,
            'thumbnails' => $this->getResourceThumbnails($resource),
            'publishedState' => method_exists($content, 'getWorkflowPlace') ? $content->getWorkflowPlace() === WorkflowInterface::WORKFLOW_PLACE_PUBLISHED : false,
            'published' => $publishedDate ? $publishedDate->format(DATE_ATOM) : null,
            'livePublished' => $publishedDate ? $publishedDate->format(DATE_ATOM) : null,
            'workflowPlace' => method_exists($content, 'getWorkflowPlace') ? $content->getWorkflowPlace() : 'published',
            'subCount' => $appointment->getSubAppointmentCount(),
            'subCompletedCount' => $appointment->getSubAppointmentCompletedCount(),
            'subProgress' => $appointment->getSubAppointmentProgress(),
            'suluContact' => $contact ? $contact->getId() : null,
            'customerName' => $cName,
            'customerEmail' => $cEmail,
            'customerPhone' => $cPhone,
            'excerpt' => $content->getExcerptData(),
            'excerptCategories' => $content->getExcerptCategoryIds(),
            'excerptTags' => $content->getExcerptTagNames(),
            'created' => $content->getCreated() ? $content->getCreated()->format(DATE_ATOM) : null,
            'creator' => $creatorUser ? $creatorUser->getId() : null,
            'creatorName' => $creatorName ?: null,
            'changed' => $content->getChanged() ? $content->getChanged()->format(DATE_ATOM) : null,
            'changer' => $changerUser ? $changerUser->getId() : null,
            'changerName' => $changerName ?: null,
        ];
    }

    private function getResourceThumbnails(?Resource $resource): ?array
    {
        if (!$resource) {
            return null;
        }

        $resourceDim = $resource->getDimensionContents()->first();
        if (!$resourceDim || !method_exists($resourceDim, 'getImage')) {
            return null;
        }

        $image = $resourceDim->getImage();
        if (!$image) {
            return null;
        }

        try {
            $thumbnails = $this->mediaManager->getById($image->getId(), 'en')->getThumbnails();
            return empty($thumbnails) ? null : $thumbnails;
        } catch (\Exception) {
            return null;
        }
    }

    private function computeWaitingTime(AppointmentDimensionContent $content): ?string
    {
        $arrivedAt = $content->getArrivedAt();
        if (!$arrivedAt) {
            return null;
        }

        $now = new DateTime();
        $diff = $arrivedAt->diff($now);

        $totalMinutes = ($diff->days * 24 * 60) + ($diff->h * 60) + $diff->i;

        if ($totalMinutes < 60) {
            return $totalMinutes . ' min';
        }

        return $diff->h . ' h ' . $diff->i . ' min';
    }

    #[Route('/appointments/{id}', name: 'sulu_appointment.delete', methods: ['DELETE'])]
    public function delete(string $id): JsonResponse
    {
        $this->securityChecker->checkPermission(Appointment::SECURITY_CONTEXT, 'delete');

        $appointment = $this->repository->findOneByUuid($id);
        if (!$appointment) {
            throw new NotFoundHttpException('Appointment not found.');
        }

        $this->trashManager->store(Appointment::RESOURCE_KEY, $appointment);
        $this->em->remove($appointment);

        $this->domainEventCollector->collect(new AppointmentRemovedEvent($appointment));
        $this->em->flush();

        return new JsonResponse(null, 204);
    }

    #[Route('/appointments/bulk-arrived', name: 'sulu_appointment.bulk_arrived', methods: ['POST'])]
    public function bulkArrived(Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission(Appointment::SECURITY_CONTEXT, 'edit');

        $data = $this->decodeJsonBody($request);
        $ids = is_array($data['ids'] ?? null) ? $data['ids'] : [];
        $locale = $request->query->get('locale', 'de');
        $updated = [];

        foreach ($ids as $id) {
            $appointment = $this->repository->findOneByUuid((string) $id);
            if (!$appointment) {
                continue;
            }

            $content = $this->findContent($appointment, $locale, DimensionContentInterface::STAGE_DRAFT);
            if (!$content) {
                continue;
            }

            $this->assertNoCollisionOnReactivation($appointment, $content, 'arrived');
            $content->setStatus('arrived');
            if ($content->getArrivedAt() === null) {
                $content->setArrivedAt(new DateTime());
            }
            $this->domainEventCollector->collect(new AppointmentModifiedEvent($appointment));
            $updated[] = $this->serializeContent($appointment, $content);
        }

        $this->em->flush();

        return new JsonResponse([
            '_embedded' => ['appointments' => $updated],
            'total' => count($updated),
        ]);
    }

    #[Route('/appointments/bulk-completed', name: 'sulu_appointment.bulk_completed', methods: ['POST'])]
    public function bulkCompleted(Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission(Appointment::SECURITY_CONTEXT, 'edit');

        $data = $this->decodeJsonBody($request);
        $ids = is_array($data['ids'] ?? null) ? $data['ids'] : [];
        $locale = $request->query->get('locale', 'de');
        $updated = [];

        foreach ($ids as $id) {
            $appointment = $this->repository->findOneByUuid((string) $id);
            if (!$appointment) {
                continue;
            }

            $content = $this->findContent($appointment, $locale, DimensionContentInterface::STAGE_DRAFT);
            if (!$content) {
                continue;
            }

            $this->assertNoCollisionOnReactivation($appointment, $content, 'completed');
            $content->setStatus('completed');
            $this->domainEventCollector->collect(new AppointmentModifiedEvent($appointment));
            $updated[] = $this->serializeContent($appointment, $content);
        }

        $this->em->flush();

        return new JsonResponse([
            '_embedded' => ['appointments' => $updated],
            'total' => count($updated),
        ]);
    }

    #[Route('/appointments/{id}', name: 'sulu_appointment.get_appointment', methods: ['GET'])]
    public function getAppointment(string $id, Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'view');

        $locale = $request->query->get('locale', 'de');
        $appointment = $this->repository->findOneByUuid($id);

        if (!$appointment) {
            throw new NotFoundHttpException('Appointment not found.');
        }

        $content = $this->findBestContent($appointment, $locale);

        if (!$content) {
            throw new NotFoundHttpException('Content not found.');
        }

        return new JsonResponse($this->serializeContent($appointment, $content, true));
    }

    #[Route('/appointments', name: 'sulu_appointment.post_appointment', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'add');

        $locale = $request->query->get('locale', 'de');
        $action = $request->query->get('action');

        if ($action === 'publish') {
            $this->securityChecker->checkPermission(Appointment::SECURITY_CONTEXT, PermissionTypes::LIVE);
        }

        $data = $this->decodeJsonBody($request);
        $this->assertValidDateFields($data, self::DATE_FIELDS);

        if ($this->hasCollision($data)) {
            throw new AppointmentCollisionException('Another appointment already exists for this resource in the specified time range.');
        }

        $this->syncContactDetails($data);

        $appointment = new Appointment();
        $this->em->persist($appointment);

        $draftContent = $this->createOrUpdateContent($appointment, $locale, DimensionContentInterface::STAGE_DRAFT, $data);

        if ($action === 'publish') {
            $this->createVersionSnapshot($appointment, $draftContent);
            $liveContent = $this->createOrUpdateContent($appointment, $locale, DimensionContentInterface::STAGE_LIVE, $data);

            $now = new \DateTimeImmutable();
            $liveContent->setWorkflowPublished($now);
            $draftContent->setWorkflowPublished($now);
            $liveContent->setWorkflowPlace(WorkflowInterface::WORKFLOW_PLACE_PUBLISHED);
            $draftContent->setWorkflowPlace(WorkflowInterface::WORKFLOW_PLACE_PUBLISHED);
        } else {
            $draftContent->setWorkflowPlace(WorkflowInterface::WORKFLOW_PLACE_UNPUBLISHED);
        }

        $this->domainEventCollector->collect(new AppointmentCreatedEvent($appointment));
        $this->em->flush();

        return new JsonResponse($this->serializeContent($appointment, $draftContent, true), 201);
    }

    private function hasCollision(array $data, ?string $excludeUuid = null): bool
    {
        if (isset($data['status']) && in_array($data['status'], ['cancelled', 'deleted'])) {
            return false;
        }

        if (empty($data['resource'])) {
            return false;
        }

        if (empty($data['start'])) {
            return false;
        }

        $resourceId = (string) $data['resource'];
        $start = $this->hydrateDateTime($data['start']);

        if (!$start) {
            return false;
        }

        if (!empty($data['end'])) {
            $end = $this->hydrateDateTime($data['end']);
        } else {
            $end = (clone $start)->modify('+15 minutes');
        }

        if (!$end) {
            return false;
        }

        return $this->repository->hasCollision($resourceId, $start, $end, $excludeUuid);
    }

    /**
     * Rejects a status change that brings a cancelled/deleted appointment back
     * while its slot has been booked by another appointment in the meantime.
     */
    private function assertNoCollisionOnReactivation(
        Appointment $appointment,
        AppointmentDimensionContent $content,
        string $newStatus
    ): void {
        if (!in_array($content->getStatus(), self::INACTIVE_STATUSES, true)
            || in_array($newStatus, self::INACTIVE_STATUSES, true)
        ) {
            return;
        }

        $resourceId = $content->getResourceId();
        $start = $content->getStart();
        if (!$resourceId || !$start) {
            return;
        }

        $end = $content->getEnd() ?? (clone $start)->modify('+15 minutes');

        if ($this->repository->hasCollision((string) $resourceId, $start, $end, $appointment->getId())) {
            throw new AppointmentCollisionException('Another appointment already exists for this resource in the specified time range.');
        }
    }

    private function findOrCreateContent(Appointment $appointment, string $locale, string $stage): AppointmentDimensionContent
    {
        $content = $this->findContent($appointment, $locale, $stage);

        if (!$content) {
            $content = new AppointmentDimensionContent($appointment);
            $content->setLocale($locale);
            $content->setStage($stage);
            $appointment->addDimensionContent($content);
            $this->em->persist($content);
        }

        return $content;
    }

    private function createOrUpdateContent(Appointment $appointment, string $locale, string $stage, array $data): AppointmentDimensionContent
    {
        $content = $this->findOrCreateContent($appointment, $locale, $stage);

        if (array_key_exists('type', $data) && method_exists($content, 'setType')) {
            $content->setType($data['type']);
        }

        if (array_key_exists('title', $data)) {
            $content->setTitle($data['title']);
        }
        if (array_key_exists('description', $data))
            $content->setDescription($data['description']);
        if (array_key_exists('notes', $data))
            $content->setNotes($data['notes']);
        if (array_key_exists('status', $data)) {
            $oldStatus = $content->getStatus();
            $content->setStatus(
                AppointmentStatusSelect::fromFormValue($data['status'])
            );
            if ($data['status'] === 'arrived' && $oldStatus !== 'arrived' && $content->getArrivedAt() === null) {
                $content->setArrivedAt(new DateTime());
            }
        }

        if (isset($data['start'])) {
            $content->setStart($this->hydrateDateTime($data['start']));
        }
        if (isset($data['end'])) {
            $content->setEnd($this->hydrateDateTime($data['end']));
        }

        if (isset($data['start']) && !isset($data['end']) && $content->getEnd() === null) {
            $autoEnd = $this->hydrateDateTime($data['start']);
            if ($autoEnd) {
                $autoEnd->modify('+15 minutes');
                $content->setEnd($autoEnd);
            }
        }

        if (array_key_exists('arrivedAt', $data)) {
            $content->setArrivedAt($this->hydrateDateTime($data['arrivedAt']));
        }

        if (array_key_exists('customerName', $data)) {
            $content->setCustomerName($data['customerName']);
        }
        if (array_key_exists('customerEmail', $data)) {
            $content->setCustomerEmail($data['customerEmail']);
        }
        if (array_key_exists('customerPhone', $data)) {
            $content->setCustomerPhone($data['customerPhone']);
        }

        if (array_key_exists('suluContact', $data)) {
            $contactData = $data['suluContact'];
            $contactId = null;
            if (is_numeric($contactData)) {
                $contactId = (int) $contactData;
            } elseif (is_array($contactData)) {
                if (isset($contactData['ids']) && is_array($contactData['ids']) && count($contactData['ids']) > 0) {
                    $contactId = (int) $contactData['ids'][0];
                } elseif (count($contactData) > 0 && is_numeric($contactData[0])) {
                    $contactId = (int) $contactData[0];
                }
            }

            if ($contactId) {
                $contact = $this->em->getRepository(\Sulu\Bundle\ContactBundle\Entity\ContactInterface::class)->find($contactId);
                $content->setSuluContact($contact);
            } else {
                $content->setSuluContact(null);
            }
        }

        if (array_key_exists('resource', $data)) {
            $resId = $data['resource'];
            if ($resId) {
                $resource = $this->em->getRepository(Resource::class)->find($resId);
                $content->setAppointmentResource($resource);
            } else {
                $content->setAppointmentResource(null);
            }
        }

        if ($content->getStart() && $content->getEnd() && $content->getStart() > $content->getEnd()) {
            throw new StartAfterEndException('End date must be after start date.');
        }

        // Excerpt
        if (array_key_exists('excerpt', $data) && is_array($data['excerpt'])) {
            $content->setExcerptData($data['excerpt']);
        }

        // Taxonomy: Categories
        if (array_key_exists('excerptCategories', $data) && is_array($data['excerptCategories'])) {
            $categories = $this->categoryRepository->findCategoriesByIds($data['excerptCategories']);
            $content->setExcerptCategories($categories);
        }

        // Taxonomy: Tags
        if (array_key_exists('excerptTags', $data) && is_array($data['excerptTags'])) {
            $tags = [];
            foreach ($data['excerptTags'] as $tagName) {
                $tags[] = $this->tagManager->findOrCreateByName($tagName);
            }
            $content->setExcerptTags($tags);
        }

        // Auto-generate title if type and contact are provided
        $contactName = '';
        if ($content->getSuluContact() && method_exists($content->getSuluContact(), 'getFullName')) {
            $contactName = $content->getSuluContact()->getFullName();
        }
        if (!$contactName) {
            $contactName = $content->getCustomerName() ?? '';
        }

        // Extract the raw type key from "key:color" format if it contains a colon
        $typeId = (method_exists($content, 'getType') ? $content->getType() : null) ?? '';
        if (\str_contains($typeId, ':')) {
            $typeId = \explode(':', $typeId, 2)[0];
        }

        if (!$typeId) {
            $typeId = 'default';
        }

        $typeNameKey = $this->colorPaletteProvider->getColorName('appointment_types', $typeId) ?: $typeId;
        $generatedTitle = trim($typeNameKey . ' - ' . $contactName, ' -');
        if ($generatedTitle) {
            $content->setTitle($generatedTitle);
        }

        return $content;
    }

    #[Route('/appointments/{id}', methods: ['PUT'])]
    public function update(string $id, Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'edit');

        $appointment = $this->repository->findOneByUuid($id);
        if (!$appointment) {
            throw new NotFoundHttpException('Appointment not found.');
        }

        $locale = $request->query->get('locale', 'de');
        $action = $request->query->get('action');

        if ($action === 'publish') {
            $this->securityChecker->checkPermission(Appointment::SECURITY_CONTEXT, PermissionTypes::LIVE);
        }

        $data = $this->decodeJsonBody($request);
        $this->assertValidDateFields($data, self::DATE_FIELDS);

        if ($this->hasCollision($data, $id)) {
            throw new AppointmentCollisionException('Another appointment already exists for this resource in the specified time range.');
        }

        $this->syncContactDetails($data);

        // Cascade time shift to sub-appointments
        if (isset($data['start'])) {
            $oldContent = $this->findBestContent($appointment, $locale);
            $oldStart = $oldContent?->getStart();
            $newStart = $this->hydrateDateTime($data['start']);

            if ($oldStart && $newStart && $oldStart != $newStart) {
                $diff = $oldStart->diff($newStart);
                $positive = $newStart > $oldStart;
                $appointment->shiftSubAppointments($diff, $positive);
            }
        }

        $draftContent = $this->createOrUpdateContent($appointment, $locale, DimensionContentInterface::STAGE_DRAFT, $data);

        if ($action === 'publish') {
            $this->createVersionSnapshot($appointment, $draftContent);
            $liveContent = $this->createOrUpdateContent($appointment, $locale, DimensionContentInterface::STAGE_LIVE, $data);

            $now = new \DateTimeImmutable();
            $liveContent->setWorkflowPublished($now);
            $draftContent->setWorkflowPublished($now);
            $liveContent->setWorkflowPlace(WorkflowInterface::WORKFLOW_PLACE_PUBLISHED);
            $draftContent->setWorkflowPlace(WorkflowInterface::WORKFLOW_PLACE_PUBLISHED);
        } else {
            $liveContent = $this->findContent($appointment, $locale, DimensionContentInterface::STAGE_LIVE);
            if ($liveContent) {
                $draftContent->setWorkflowPlace(WorkflowInterface::WORKFLOW_PLACE_DRAFT);
            } else {
                $draftContent->setWorkflowPlace(WorkflowInterface::WORKFLOW_PLACE_UNPUBLISHED);
            }
        }

        $this->domainEventCollector->collect(new AppointmentModifiedEvent($appointment));
        $this->em->flush();

        return new JsonResponse($this->serializeContent($appointment, $draftContent, true));
    }

    #[Route('/appointments/{id}', methods: ['POST'])]
    public function postTriggerAction(string $id, Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'edit');

        $action = $request->query->get('action');
        $locale = $request->query->get('locale', 'de');

        if (in_array($action, ['publish', 'unpublish'], true)) {
            $this->securityChecker->checkPermission(Appointment::SECURITY_CONTEXT, PermissionTypes::LIVE);
        }

        $appointment = $this->repository->findOneByUuid($id);
        if (!$appointment) {
            throw new NotFoundHttpException('Appointment not found.');
        }

        switch ($action) {
            case 'publish':
                $draft = $this->findContent($appointment, $locale, DimensionContentInterface::STAGE_DRAFT);
                if (!$draft) {
                    $draft = $this->findContent($appointment, $locale, DimensionContentInterface::STAGE_LIVE);
                }
                if (!$draft) {
                    throw new NotFoundHttpException('Content not found.');
                }

                $this->createVersionSnapshot($appointment, $draft);
                // The live row is a full copy of the draft (type, customer, contact, excerpt included).
                $live = $this->findOrCreateContent($appointment, $locale, DimensionContentInterface::STAGE_LIVE);
                if ($live !== $draft) {
                    $live->copyAttributesFrom($draft);
                }

                $now = new \DateTimeImmutable();
                $live->setWorkflowPublished($now);
                $draft->setWorkflowPublished($now);
                $live->setWorkflowPlace(WorkflowInterface::WORKFLOW_PLACE_PUBLISHED);
                $draft->setWorkflowPlace(WorkflowInterface::WORKFLOW_PLACE_PUBLISHED);

                $this->em->flush();
                return new JsonResponse($this->serializeContent($appointment, $draft, true));

            case 'unpublish':
                $live = $this->findContent($appointment, $locale, DimensionContentInterface::STAGE_LIVE);
                if ($live) {
                    $this->em->remove($live);
                }
                $draft = $this->findContent($appointment, $locale, DimensionContentInterface::STAGE_DRAFT);
                if ($draft) {
                    $draft->setWorkflowPlace(WorkflowInterface::WORKFLOW_PLACE_DRAFT);
                }
                $this->em->flush();
                return new JsonResponse($this->serializeContent($appointment, $draft, true));

            default:
                throw new BadRequestHttpException('Invalid action.');
        }
    }

    #[Route('/appointments/check-collision', name: 'sulu_appointment.check_collision', methods: ['GET'], priority: 10)]
    public function checkCollision(Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission(Appointment::SECURITY_CONTEXT, PermissionTypes::VIEW);

        $start = $this->hydrateDateTime($request->query->get('start'));
        $end = $this->hydrateDateTime($request->query->get('end'));

        $resourceParam = $request->query->all()['resource'] ?? null;
        $resourceId = is_array($resourceParam) ? (string) ($resourceParam['id'] ?? current($resourceParam) ?? '') : (string) $resourceParam;

        $excludeUuid = $request->query->get('exclude');

        if (!$start || !$end || !$resourceId) {
            return new JsonResponse(['collision' => false]);
        }

        $collision = $this->repository->hasCollision(
            $resourceId,
            $start,
            $end,
            $excludeUuid ?: null
        );

        return new JsonResponse(['collision' => $collision]);
    }

    #[Route('/appointments/validate-time', name: 'sulu_appointment.validate_time', methods: ['GET'], priority: 10)]
    public function validateTime(Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission(Appointment::SECURITY_CONTEXT, PermissionTypes::VIEW);

        $datetimeParam = $request->query->get('datetime');

        if (!$datetimeParam) {
            return new JsonResponse(['valid' => true, 'reason' => null, 'strict' => false]);
        }

        $datetime = $this->hydrateDateTime($datetimeParam);
        if (!$datetime) {
            return new JsonResponse(['valid' => false, 'reason' => 'invalid_datetime', 'strict' => false]);
        }

        $settings = $this->em->getRepository(AppointmentSettings::class)->findOneBy([]);
        $strict = $settings ? (bool) $settings->getStrictBusinessHours() : false;

        // Check if the day is a holiday or vacation
        if ($settings && $this->availableTimeService->isNonWorkingDay($datetime, $settings)) {
            return new JsonResponse(['valid' => false, 'reason' => 'holiday', 'strict' => $strict]);
        }

        // Check if the time falls within business hours
        $periods = $this->availableTimeService->getAvailablePeriodsForDay($datetime, $settings);

        if (empty($periods)) {
            return new JsonResponse(['valid' => false, 'reason' => 'outside_business_hours', 'strict' => $strict]);
        }

        $timeMinutes = (int) $datetime->format('H') * 60 + (int) $datetime->format('i');

        foreach ($periods as $period) {
            $startParts = explode(':', $period['start']);
            $endParts = explode(':', $period['end']);

            $startMins = (int) $startParts[0] * 60 + (int) ($startParts[1] ?? 0);
            $endMins = (int) $endParts[0] * 60 + (int) ($endParts[1] ?? 0);

            if ($timeMinutes >= $startMins && $timeMinutes < $endMins) {
                return new JsonResponse(['valid' => true, 'reason' => null, 'strict' => $strict]);
            }
        }

        return new JsonResponse(['valid' => false, 'reason' => 'outside_business_hours', 'strict' => $strict]);
    }

    private function createVersionSnapshot(Appointment $appointment, AppointmentDimensionContent $draftContent): void
    {
        $snapshot = new AppointmentDimensionContent($appointment);
        $snapshot->setLocale($draftContent->getLocale());
        $snapshot->setStage(DimensionContentInterface::STAGE_DRAFT);
        $snapshot->setVersion(\time());
        $snapshot->copyAttributesFrom($draftContent);
        $appointment->addDimensionContent($snapshot);
        $this->em->persist($snapshot);
    }

    private function buildTitleWithDate(AppointmentDimensionContent $content): string
    {
        $title = $content->getTitle() ?? '';
        $start = $content->getStart();
        $end = $content->getEnd();

        if (!$start) {
            return $title;
        }

        $datePart = $start->format('d.m.Y');
        $timePart = $start->format('H:i');

        if ($end) {
            $timePart .= ' - ' . $end->format('H:i');
        }

        return $title . ' (' . $datePart . ', ' . $timePart . ')';
    }

    private function syncContactDetails(array &$data): void
    {
        // Auto-create if no contact but name is given
        if (empty($data['suluContact']) && !empty($data['customerName'])) {
            $contact = new Contact();
            $this->updateContactEntity($contact, $data);
            $this->em->persist($contact);
            $this->em->flush();
            $data['suluContact'] = $contact->getId();
            return;
        }
    }

    private function extractContactId(mixed $contactData): ?int
    {
        if (is_numeric($contactData)) {
            return (int) $contactData;
        } elseif (is_array($contactData)) {
            if (isset($contactData['id']) && is_numeric($contactData['id'])) {
                return (int) $contactData['id'];
            } elseif (isset($contactData['ids']) && is_array($contactData['ids']) && count($contactData['ids']) > 0) {
                return (int) $contactData['ids'][0];
            } elseif (count($contactData) > 0 && is_numeric($contactData[0])) {
                return (int) $contactData[0];
            }
        }
        return null;
    }

    private function updateContactEntity(Contact $contact, array $data): void
    {
        if (!empty($data['customerName'])) {
            $name = $data['customerName'];
            $parts = explode(' ', trim($name), 2);
            if (count($parts) > 1) {
                $contact->setFirstName($parts[0]);
                $contact->setLastName($parts[1]);
            } else {
                $contact->setFirstName('');
                $contact->setLastName($name);
            }
        }

        $contact->setFormOfAddress(0);

        if (array_key_exists('customerEmail', $data) && $data['customerEmail'] !== null) {
            $emailStr = $data['customerEmail'];
            $emailObj = $contact->getEmails()->first();
            if ($emailStr) {
                if (!$emailObj) {
                    $emailType = $this->em->getRepository(EmailType::class)->findOneBy(['id' => 1])
                        ?? $this->em->getRepository(EmailType::class)->findOneBy([]);
                    if ($emailType) {
                        $emailObj = new Email();
                        $emailObj->setEmailType($emailType);
                        $contact->addEmail($emailObj);
                        $this->em->persist($emailObj);
                    }
                }
                if ($emailObj) {
                    $emailObj->setEmail($emailStr);
                }
            }
        }

        if (array_key_exists('customerPhone', $data) && $data['customerPhone'] !== null) {
            $phoneStr = $data['customerPhone'];
            $phoneObj = $contact->getPhones()->first();
            if ($phoneStr) {
                if (!$phoneObj) {
                    $phoneType = $this->em->getRepository(PhoneType::class)->findOneBy(['id' => 1])
                        ?? $this->em->getRepository(PhoneType::class)->findOneBy([]);
                    if ($phoneType) {
                        $phoneObj = new Phone();
                        $phoneObj->setPhoneType($phoneType);
                        $contact->addPhone($phoneObj);
                        $this->em->persist($phoneObj);
                    }
                }
                if ($phoneObj) {
                    $phoneObj->setPhone($phoneStr);
                }
            }
        }
    }

    #[Route('/appointments/statuses', name: 'sulu_appointment.get_statuses', methods: ['GET'], priority: 10)]
    public function getStatuses(Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'view');
        $locale = $request->query->get('locale', 'de');

        $statuses = [];
        foreach ($this->statusSelect->getValues($locale) as $statusValue) {
            $statuses[] = [
                'id' => $statusValue['name'],
                'title' => $statusValue['title'],
                'color' => $this->statusSelect->getColor($statusValue['name']),
            ];
        }

        return new JsonResponse(['statuses' => $statuses]);
    }

    #[Route('/appointments/{id}/status', name: 'sulu_appointment.patch_appointment_status', methods: ['PATCH'])]
    public function patchStatus(string $id, Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission(Appointment::SECURITY_CONTEXT, 'edit');

        $appointment = $this->repository->findOneByUuid($id);
        if (!$appointment) {
            throw new NotFoundHttpException('Appointment not found.');
        }

        $data = $this->decodeJsonBody($request);
        if (!isset($data['status']) || !is_string($data['status'])) {
            throw new BadRequestHttpException('Missing "status" in request body.');
        }

        $locale = $request->query->get('locale', 'de');
        $newStatus = $data['status'];

        $draftContent = $this->findContent($appointment, $locale, DimensionContentInterface::STAGE_DRAFT);
        $liveContent = $this->findContent($appointment, $locale, DimensionContentInterface::STAGE_LIVE);

        foreach ([$draftContent, $liveContent] as $content) {
            if ($content) {
                $this->assertNoCollisionOnReactivation($appointment, $content, $newStatus);
            }
        }

        if ($draftContent) {
            $draftContent->setStatus($newStatus);
            if ($newStatus === 'arrived' && $draftContent->getArrivedAt() === null) {
                $draftContent->setArrivedAt(new DateTime());
            }
        }

        if ($liveContent) {
            $liveContent->setStatus($newStatus);
            if ($newStatus === 'arrived' && $liveContent->getArrivedAt() === null) {
                $liveContent->setArrivedAt(new DateTime());
            }
        }

        if ($draftContent || $liveContent) {
            $this->domainEventCollector->collect(new AppointmentModifiedEvent($appointment));
            $this->em->flush();
        }

        $contentToSerialize = $draftContent ?: $liveContent;
        if (!$contentToSerialize) {
            throw new NotFoundHttpException('Content not found.');
        }

        return new JsonResponse($this->serializeContent($appointment, $contentToSerialize, true));
    }

    #[Route(
        path: '/appointments/{id}/versions.{_format}',
        name: 'sulu_appointment.get_appointment_versions',
        options: ['expose' => true],
        defaults: ['_format' => 'json'],
        methods: ['GET']
    )]
    public function getVersions(string $id, Request $request): JsonResponse
    {
        $this->securityChecker->checkPermission('sulu.appointments.appointments', 'view');

        $locale = $request->query->get('locale', 'de');
        $appointment = $this->repository->findOneByUuid($id);

        if (!$appointment) {
            throw new NotFoundHttpException('Appointment not found.');
        }

        $versions = $appointment->getDimensionContents()->filter(
            fn(AppointmentDimensionContent $c) => $c->getLocale() === $locale
            && $c->getStage() === DimensionContentInterface::STAGE_DRAFT
            && $c->getVersion() > 0
        );

        $data = [];
        foreach ($versions as $v) {
            $data[] = [
                'id' => $appointment->getId(),
                'title' => $v->getTitle(),
                'version' => $v->getVersion(),
            ];
        }

        usort($data, fn($a, $b) => $b['version'] <=> $a['version']);

        return new JsonResponse([
            '_embedded' => ['appointments_versions' => $data],
            'total' => \count($data),
            'page' => 1,
            'pages' => 1,
            'limit' => 50,
        ]);
    }
}