<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Controller\Admin;

use Doctrine\ORM\EntityManagerInterface;
use FOS\RestBundle\View\ViewHandlerInterface;
use Manuxi\SuluAppointmentBundle\Entity\AppointmentSettings;
use Sulu\Component\Rest\AbstractRestController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

#[Route('/admin/api')]
class SettingsController extends AbstractRestController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private SecurityCheckerInterface $securityChecker,
        ViewHandlerInterface $viewHandler,
        ?TokenStorageInterface $tokenStorage = null,
    ) {
        parent::__construct($viewHandler, $tokenStorage);
    }

    #[Route(
        path: '/appointment-settings/{id}.{_format}',
        name: 'sulu_appointment.get_appointment-settings',
        options: ['expose' => true],
        defaults: ['id' => null, '_format' => 'json'],
        requirements: ['_format' => 'json'],
        methods: ['GET']
    )]
    #[Route(
        path: '/appointment-settings.{_format}',
        name: 'sulu_appointment.get_appointment-settings_no_id',
        options: ['expose' => true],
        defaults: ['_format' => 'json'],
        requirements: ['_format' => 'json'],
        methods: ['GET']
    )]
    public function getAction(?string $id = null): Response
    {
        if (
            !$this->securityChecker->hasPermission(AppointmentSettings::SECURITY_CONTEXT, PermissionTypes::VIEW) &&
            !$this->securityChecker->hasPermission('sulu.appointments.appointments', PermissionTypes::VIEW)
        ) {
            throw new AccessDeniedHttpException();
        }

        $entity = $this->entityManager->getRepository(AppointmentSettings::class)->findOneBy([]);

        if (!$entity) {
            $entity = new AppointmentSettings();
            $this->entityManager->persist($entity);
            $this->entityManager->flush();
        }

        return $this->handleView($this->view($this->getDataForEntity($entity)));
    }

    #[Route(
        path: '/appointment-settings/{id}.{_format}',
        name: 'sulu_appointment.put_appointment-settings',
        options: ['expose' => true],
        defaults: ['id' => null, '_format' => 'json'],
        requirements: ['_format' => 'json'],
        methods: ['PUT']
    )]
    #[Route(
        path: '/appointment-settings.{_format}',
        name: 'sulu_appointment.put_appointment-settings_no_id',
        options: ['expose' => true],
        defaults: ['_format' => 'json'],
        requirements: ['_format' => 'json'],
        methods: ['PUT']
    )]
    public function putAction(Request $request, ?string $id = null): Response
    {
        $this->securityChecker->checkPermission(AppointmentSettings::SECURITY_CONTEXT, PermissionTypes::EDIT);

        $entity = $this->entityManager->getRepository(AppointmentSettings::class)->findOneBy([]);

        if (!$entity) {
            $entity = new AppointmentSettings();
            $this->entityManager->persist($entity);
        }

        $data = $request->toArray();
        $this->mapDataToEntity($data, $entity);
        $this->entityManager->flush();

        return $this->handleView($this->view($this->getDataForEntity($entity)));
    }

    protected function getDataForEntity(AppointmentSettings $entity): array
    {
        return [
            'id' => $entity->getId(),

            'calendarStartDay' => $entity->getCalendarStartDay(),
            'showWeekNumbers' => $entity->getShowWeekNumbers(),
            'showWeekends' => $entity->getShowWeekends(),
            'eventLimitPerDay' => $entity->getEventLimitPerDay(),
            'showCalendarEventTime' => $entity->getShowCalendarEventTime(),
            'showCalendarEventType' => $entity->getShowCalendarEventType(),
            'limitToEventRange' => $entity->getLimitToEventRange(),
            'calendarWeekTimeStart' => $entity->getCalendarWeekTimeStart(),
            'calendarWeekTimeEnd' => $entity->getCalendarWeekTimeEnd(),
            'calendarSlotMinTime' => $entity->getCalendarSlotMinTime(),
            'calendarSlotMaxTime' => $entity->getCalendarSlotMaxTime(),

            'businessHours' => $entity->getBusinessHours(),
            'publicHolidays' => $entity->getPublicHolidays(),
            'holidayDates' => $entity->getHolidayDates(),

            'highlightHolidays' => $entity->getHighlightHolidays(),
            'holidayColor' => $entity->getHolidayColor(),
            'holidayBookingRule' => $entity->getHolidayBookingRule(),

            'allowViewChange' => $entity->getAllowViewChange(),
            'allowedViews' => $entity->getAllowedViews(),
            'multiMonthDuration' => $entity->getMultiMonthDuration(),

            'eventDisplay' => $entity->getEventDisplay(),
            'calendarColorMode' => $entity->getCalendarColorMode(),
            'statusScheduledColor' => $entity->getStatusScheduledColor(),
            'statusConfirmedColor' => $entity->getStatusConfirmedColor(),
            'statusArrivedColor' => $entity->getStatusArrivedColor(),
            'statusCancelledColor' => $entity->getStatusCancelledColor(),
            'statusCompletedColor' => $entity->getStatusCompletedColor(),
            'statusDidNotShowColor' => $entity->getStatusDidNotShowColor(),

            'subStatusScheduledColor' => $entity->getSubStatusScheduledColor(),
            'subStatusWaitingColor' => $entity->getSubStatusWaitingColor(),
            'subStatusInTreatmentColor' => $entity->getSubStatusInTreatmentColor(),
            'subStatusPausedColor' => $entity->getSubStatusPausedColor(),
            'subStatusCompletedColor' => $entity->getSubStatusCompletedColor(),
            'subStatusCancelledColor' => $entity->getSubStatusCancelledColor(),

            'dayListRefreshInterval' => $entity->getDayListRefreshInterval(),
            'strictBusinessHours' => $entity->getStrictBusinessHours(),
        ];
    }

    protected function mapDataToEntity(array $data, AppointmentSettings $entity): void
    {
        $entity->setCalendarStartDay(isset($data['calendarStartDay']) ? (int) $data['calendarStartDay'] : 1);
        $entity->setShowWeekNumbers(isset($data['showWeekNumbers']) ? (bool) $data['showWeekNumbers'] : false);
        $entity->setShowWeekends(isset($data['showWeekends']) ? (bool) $data['showWeekends'] : true);
        $entity->setEventLimitPerDay(isset($data['eventLimitPerDay']) ? (int) $data['eventLimitPerDay'] : 3);

        $entity->setShowCalendarEventTime(isset($data['showCalendarEventTime']) ? (bool) $data['showCalendarEventTime'] : true);
        $entity->setShowCalendarEventType(isset($data['showCalendarEventType']) ? (bool) $data['showCalendarEventType'] : true);
        $entity->setLimitToEventRange(isset($data['limitToEventRange']) ? (bool) $data['limitToEventRange'] : true);

        $entity->setCalendarWeekTimeStart($data['calendarWeekTimeStart'] ?? null);
        $entity->setCalendarWeekTimeEnd($data['calendarWeekTimeEnd'] ?? null);
        $entity->setCalendarSlotMinTime($data['calendarSlotMinTime'] ?? null);
        $entity->setCalendarSlotMaxTime($data['calendarSlotMaxTime'] ?? null);

        if (\array_key_exists('businessHours', $data)) {
            $entity->setBusinessHours($data['businessHours']);
        }
        if (\array_key_exists('publicHolidays', $data)) {
            $entity->setPublicHolidays($data['publicHolidays']);
        }
        if (\array_key_exists('holidayDates', $data)) {
            $entity->setHolidayDates($data['holidayDates']);
        }

        $entity->setHighlightHolidays(isset($data['highlightHolidays']) ? (bool) $data['highlightHolidays'] : true);
        $entity->setHolidayColor(isset($data['holidayColor']) ? (string) $data['holidayColor'] : '#fce4ec');
        $entity->setHolidayBookingRule(isset($data['holidayBookingRule']) ? (string) $data['holidayBookingRule'] : 'warning');

        $entity->setAllowViewChange(!array_key_exists('allowViewChange', $data) || (bool) $data['allowViewChange']);
        $entity->setAllowedViews($data['allowedViews'] ?? ['dayGridMonth', 'timeGridWeek', 'timeGridDay']);
        $entity->setMultiMonthDuration(isset($data['multiMonthDuration']) ? (int) $data['multiMonthDuration'] : 3);

        $entity->setEventDisplay(isset($data['eventDisplay']) ? (string) $data['eventDisplay'] : 'auto');
        $entity->setCalendarColorMode(isset($data['calendarColorMode']) ? (string) $data['calendarColorMode'] : 'status');
        $entity->setStatusScheduledColor(isset($data['statusScheduledColor']) ? (string) $data['statusScheduledColor'] : null);
        $entity->setStatusConfirmedColor(isset($data['statusConfirmedColor']) ? (string) $data['statusConfirmedColor'] : null);
        $entity->setStatusArrivedColor(isset($data['statusArrivedColor']) ? (string) $data['statusArrivedColor'] : null);
        $entity->setStatusCancelledColor(isset($data['statusCancelledColor']) ? (string) $data['statusCancelledColor'] : null);
        $entity->setStatusCompletedColor(isset($data['statusCompletedColor']) ? (string) $data['statusCompletedColor'] : null);
        $entity->setStatusDidNotShowColor(isset($data['statusDidNotShowColor']) ? (string) $data['statusDidNotShowColor'] : null);

        $entity->setSubStatusScheduledColor(isset($data['subStatusScheduledColor']) ? (string) $data['subStatusScheduledColor'] : null);
        $entity->setSubStatusWaitingColor(isset($data['subStatusWaitingColor']) ? (string) $data['subStatusWaitingColor'] : null);
        $entity->setSubStatusInTreatmentColor(isset($data['subStatusInTreatmentColor']) ? (string) $data['subStatusInTreatmentColor'] : null);
        $entity->setSubStatusPausedColor(isset($data['subStatusPausedColor']) ? (string) $data['subStatusPausedColor'] : null);
        $entity->setSubStatusCompletedColor(isset($data['subStatusCompletedColor']) ? (string) $data['subStatusCompletedColor'] : null);
        $entity->setSubStatusCancelledColor(isset($data['subStatusCancelledColor']) ? (string) $data['subStatusCancelledColor'] : null);

        $entity->setDayListRefreshInterval(isset($data['dayListRefreshInterval']) ? (int) $data['dayListRefreshInterval'] : 30);
        $entity->setStrictBusinessHours(isset($data['strictBusinessHours']) ? (bool) $data['strictBusinessHours'] : false);
    }
}