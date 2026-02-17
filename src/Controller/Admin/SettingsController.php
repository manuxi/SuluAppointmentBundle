<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Controller\Admin;

use Doctrine\ORM\EntityManagerInterface;
use FOS\RestBundle\View\ViewHandlerInterface;
use Manuxi\SuluAppointmentBundle\Entity\AppointmentSettings;
use Sulu\Component\Rest\AbstractRestController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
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
        // Permission Check: Allow if user has SETTINGS view OR APPOINTMENTS view
        // This is a relaxed check to allow calendar viewers to see settings (read-only implicitly via UI)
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
        // Edit requires explicit SETTINGS EDIT permission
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
            'mondayMorningStart' => $entity->getMondayMorningStart(),
            'mondayMorningEnd' => $entity->getMondayMorningEnd(),
            'mondayAfternoonStart' => $entity->getMondayAfternoonStart(),
            'mondayAfternoonEnd' => $entity->getMondayAfternoonEnd(),

            'tuesdayMorningStart' => $entity->getTuesdayMorningStart(),
            'tuesdayMorningEnd' => $entity->getTuesdayMorningEnd(),
            'tuesdayAfternoonStart' => $entity->getTuesdayAfternoonStart(),
            'tuesdayAfternoonEnd' => $entity->getTuesdayAfternoonEnd(),

            'wednesdayMorningStart' => $entity->getWednesdayMorningStart(),
            'wednesdayMorningEnd' => $entity->getWednesdayMorningEnd(),
            'wednesdayAfternoonStart' => $entity->getWednesdayAfternoonStart(),
            'wednesdayAfternoonEnd' => $entity->getWednesdayAfternoonEnd(),

            'thursdayMorningStart' => $entity->getThursdayMorningStart(),
            'thursdayMorningEnd' => $entity->getThursdayMorningEnd(),
            'thursdayAfternoonStart' => $entity->getThursdayAfternoonStart(),
            'thursdayAfternoonEnd' => $entity->getThursdayAfternoonEnd(),

            'fridayMorningStart' => $entity->getFridayMorningStart(),
            'fridayMorningEnd' => $entity->getFridayMorningEnd(),
            'fridayAfternoonStart' => $entity->getFridayAfternoonStart(),
            'fridayAfternoonEnd' => $entity->getFridayAfternoonEnd(),

            'saturdayMorningStart' => $entity->getSaturdayMorningStart(),
            'saturdayMorningEnd' => $entity->getSaturdayMorningEnd(),
            'saturdayAfternoonStart' => $entity->getSaturdayAfternoonStart(),
            'saturdayAfternoonEnd' => $entity->getSaturdayAfternoonEnd(),

            'sundayMorningStart' => $entity->getSundayMorningStart(),
            'sundayMorningEnd' => $entity->getSundayMorningEnd(),
            'sundayAfternoonStart' => $entity->getSundayAfternoonStart(),
            'sundayAfternoonEnd' => $entity->getSundayAfternoonEnd(),

            // View Configuration
            'allowViewChange' => $entity->getAllowViewChange(),
            'allowedViews' => $entity->getAllowedViews(),
            'multiMonthDuration' => $entity->getMultiMonthDuration(),

            // Visual
            'eventDisplay' => $entity->getEventDisplay(),
            'statusScheduledColor' => $entity->getStatusScheduledColor(),
            'statusConfirmedColor' => $entity->getStatusConfirmedColor(),
            'statusArrivedColor' => $entity->getStatusArrivedColor(),
            'statusCancelledColor' => $entity->getStatusCancelledColor(),
            'statusCompletedColor' => $entity->getStatusCompletedColor(),
            'statusDidNotShowColor' => $entity->getStatusDidNotShowColor(),

            // Day List
            'dayListRefreshInterval' => $entity->getDayListRefreshInterval(),

        ];
    }

    protected function mapDataToEntity(array $data, AppointmentSettings $entity): void
    {
        // Calendar Settings
        $entity->setCalendarStartDay(isset($data['calendarStartDay']) ? (int) $data['calendarStartDay'] : 1);
        $entity->setShowWeekNumbers(isset($data['showWeekNumbers']) ? (bool) $data['showWeekNumbers'] : false);
        $entity->setShowWeekends(isset($data['showWeekends']) ? (bool) $data['showWeekends'] : true);
        $entity->setEventLimitPerDay(isset($data['eventLimitPerDay']) ? (int) $data['eventLimitPerDay'] : 3);

        // Time Settings
        $entity->setShowCalendarEventTime(isset($data['showCalendarEventTime']) ? (bool) $data['showCalendarEventTime'] : true);
        $entity->setShowCalendarEventType(isset($data['showCalendarEventType']) ? (bool) $data['showCalendarEventType'] : true);
        $entity->setLimitToEventRange(isset($data['limitToEventRange']) ? (bool) $data['limitToEventRange'] : true);

        $entity->setCalendarWeekTimeStart($data['calendarWeekTimeStart'] ?? null);
        $entity->setCalendarWeekTimeEnd($data['calendarWeekTimeEnd'] ?? null);
        $entity->setCalendarSlotMinTime($data['calendarSlotMinTime'] ?? null);
        $entity->setCalendarSlotMaxTime($data['calendarSlotMaxTime'] ?? null);

        $entity->setMondayMorningStart(isset($data['mondayMorningStart']) ? (string) $data['mondayMorningStart'] : null);
        $entity->setMondayMorningEnd(isset($data['mondayMorningEnd']) ? (string) $data['mondayMorningEnd'] : null);
        $entity->setMondayAfternoonStart(isset($data['mondayAfternoonStart']) ? (string) $data['mondayAfternoonStart'] : null);
        $entity->setMondayAfternoonEnd(isset($data['mondayAfternoonEnd']) ? (string) $data['mondayAfternoonEnd'] : null);

        $entity->setTuesdayMorningStart(isset($data['tuesdayMorningStart']) ? (string) $data['tuesdayMorningStart'] : null);
        $entity->setTuesdayMorningEnd(isset($data['tuesdayMorningEnd']) ? (string) $data['tuesdayMorningEnd'] : null);
        $entity->setTuesdayAfternoonStart(isset($data['tuesdayAfternoonStart']) ? (string) $data['tuesdayAfternoonStart'] : null);
        $entity->setTuesdayAfternoonEnd(isset($data['tuesdayAfternoonEnd']) ? (string) $data['tuesdayAfternoonEnd'] : null);

        $entity->setWednesdayMorningStart(isset($data['wednesdayMorningStart']) ? (string) $data['wednesdayMorningStart'] : null);
        $entity->setWednesdayMorningEnd(isset($data['wednesdayMorningEnd']) ? (string) $data['wednesdayMorningEnd'] : null);
        $entity->setWednesdayAfternoonStart(isset($data['wednesdayAfternoonStart']) ? (string) $data['wednesdayAfternoonStart'] : null);
        $entity->setWednesdayAfternoonEnd(isset($data['wednesdayAfternoonEnd']) ? (string) $data['wednesdayAfternoonEnd'] : null);

        $entity->setThursdayMorningStart(isset($data['thursdayMorningStart']) ? (string) $data['thursdayMorningStart'] : null);
        $entity->setThursdayMorningEnd(isset($data['thursdayMorningEnd']) ? (string) $data['thursdayMorningEnd'] : null);
        $entity->setThursdayAfternoonStart(isset($data['thursdayAfternoonStart']) ? (string) $data['thursdayAfternoonStart'] : null);
        $entity->setThursdayAfternoonEnd(isset($data['thursdayAfternoonEnd']) ? (string) $data['thursdayAfternoonEnd'] : null);

        $entity->setFridayMorningStart(isset($data['fridayMorningStart']) ? (string) $data['fridayMorningStart'] : null);
        $entity->setFridayMorningEnd(isset($data['fridayMorningEnd']) ? (string) $data['fridayMorningEnd'] : null);
        $entity->setFridayAfternoonStart(isset($data['fridayAfternoonStart']) ? (string) $data['fridayAfternoonStart'] : null);
        $entity->setFridayAfternoonEnd(isset($data['fridayAfternoonEnd']) ? (string) $data['fridayAfternoonEnd'] : null);

        $entity->setSaturdayMorningStart(isset($data['saturdayMorningStart']) ? (string) $data['saturdayMorningStart'] : null);
        $entity->setSaturdayMorningEnd(isset($data['saturdayMorningEnd']) ? (string) $data['saturdayMorningEnd'] : null);
        $entity->setSaturdayAfternoonStart(isset($data['saturdayAfternoonStart']) ? (string) $data['saturdayAfternoonStart'] : null);
        $entity->setSaturdayAfternoonEnd(isset($data['saturdayAfternoonEnd']) ? (string) $data['saturdayAfternoonEnd'] : null);

        $entity->setSundayMorningStart(isset($data['sundayMorningStart']) ? (string) $data['sundayMorningStart'] : null);
        $entity->setSundayMorningEnd(isset($data['sundayMorningEnd']) ? (string) $data['sundayMorningEnd'] : null);
        $entity->setSundayAfternoonStart(isset($data['sundayAfternoonStart']) ? (string) $data['sundayAfternoonStart'] : null);
        $entity->setSundayAfternoonEnd(isset($data['sundayAfternoonEnd']) ? (string) $data['sundayAfternoonEnd'] : null);

        // View Configuration
        $entity->setAllowViewChange(!array_key_exists('allowViewChange', $data) || (bool)$data['allowViewChange']);
        $entity->setAllowedViews($data['allowedViews'] ?? ['dayGridMonth', 'timeGridWeek', 'timeGridDay']);
        $entity->setMultiMonthDuration(isset($data['multiMonthDuration']) ? (int) $data['multiMonthDuration'] : 3);

        // Visual Settings
        $entity->setEventDisplay(isset($data['eventDisplay']) ? (string) $data['eventDisplay'] : 'auto');
        $entity->setStatusScheduledColor(isset($data['statusScheduledColor']) ? (string) $data['statusScheduledColor'] : null);
        $entity->setStatusConfirmedColor(isset($data['statusConfirmedColor']) ? (string) $data['statusConfirmedColor'] : null);
        $entity->setStatusArrivedColor(isset($data['statusArrivedColor']) ? (string) $data['statusArrivedColor'] : null);
        $entity->setStatusCancelledColor(isset($data['statusCancelledColor']) ? (string) $data['statusCancelledColor'] : null);
        $entity->setStatusCompletedColor(isset($data['statusCompletedColor']) ? (string) $data['statusCompletedColor'] : null);
        $entity->setStatusDidNotShowColor(isset($data['statusDidNotShowColor']) ? (string) $data['statusDidNotShowColor'] : null);

        // Day List Settings
        $entity->setDayListRefreshInterval(isset($data['dayListRefreshInterval']) ? (int) $data['dayListRefreshInterval'] : 30);

    }
}
