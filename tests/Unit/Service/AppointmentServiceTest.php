<?php

namespace App\Tests\Unit\Service;

use App\Entity\Appointment;
use App\Entity\Doctor;
use App\Entity\Patient;
use App\Repository\AppointmentRepository;
use App\Service\AppointmentService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

class AppointmentServiceTest extends TestCase
{
    private $entityManager;
    private $appointmentRepository;
    private $cache;
    private $appointmentService;

    protected function setUp(): void
    {
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->appointmentRepository = $this->createMock(AppointmentRepository::class);
        $this->cache = $this->createMock(CacheInterface::class);
        
        $this->appointmentService = new AppointmentService(
            $this->entityManager,
            $this->appointmentRepository,
            $this->cache,
            $this->createMock(\App\Service\AuditService::class)
        );
    }

    public function testCreateAppointmentSuccess(): void
    {
        $doctor = new Doctor();
        $doctor->setFirstName('John');
        $doctor->setLastName('Doe');
        $doctor->setEmail('doctor@test.com');
        
        $patient = new Patient();
        $patient->setFirstName('Jane');
        $patient->setLastName('Smith');
        $patient->setEmail('patient@test.com');
        
        $appointment = new Appointment();
        $appointment->setDoctor($doctor);
        $appointment->setPatient($patient);
        $appointment->setDatetime(new \DateTime('tomorrow 10:00'));
        
        $this->appointmentRepository
            ->method('findOneBy')
            ->willReturn(null);
        
        $this->entityManager
            ->expects($this->once())
            ->method('persist');
        
        $this->entityManager
            ->expects($this->once())
            ->method('flush');
        
        $this->cache
            ->expects($this->atLeastOnce())
            ->method('delete');
        
        $result = $this->appointmentService->createAppointment($appointment);
        
        $this->assertInstanceOf(Appointment::class, $result);
    }

    public function testCreateAppointmentWhenDoctorBusy(): void
    {
        $doctor = new Doctor();
        $patient = new Patient();
        
        $appointment = new Appointment();
        $appointment->setDoctor($doctor);
        $appointment->setPatient($patient);
        $appointment->setDatetime(new \DateTime('tomorrow 10:00'));
        
        $existingAppointment = new Appointment();
        
        $this->appointmentRepository
            ->method('findOneBy')
            ->willReturn($existingAppointment);
        
        $this->entityManager
            ->expects($this->never())
            ->method('persist');
        
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Врач не доступен в это время');
        
        $this->appointmentService->createAppointment($appointment);
    }

    public function testGetAvailableSlots(): void
    {
        $doctor = new Doctor();
        $doctor->setId(1);
        
        $date = new \DateTime('2024-01-15');
        
        $item = $this->createMock(ItemInterface::class);
        $item->method('expiresAfter')->willReturnSelf();
        
        $this->cache
            ->method('get')
            ->willReturnCallback(function ($key, $callback) use ($item) {
                return $callback($item);
            });
        
        $slots = $this->appointmentService->getAvailableSlots($doctor, $date);
        
        $this->assertIsArray($slots);
    }

    public function testCancelAppointment(): void
    {
        $doctor = new Doctor();
        $appointment = new Appointment();
        $appointment->setDoctor($doctor);
        $appointment->setStatus('scheduled');
        
        $this->entityManager
            ->expects($this->once())
            ->method('flush');
        
        $this->cache
            ->expects($this->atLeastOnce())
            ->method('delete');
        
        $this->appointmentService->cancelAppointment($appointment, 'Patient request');
        
        $this->assertEquals('cancelled', $appointment->getStatus());
        $this->assertStringContainsString('Отменено', $appointment->getNotes());
    }

    public function testIsDoctorAvailable(): void
    {
        $doctor = new Doctor();
        $doctor->setSchedule([
            'monday' => ['start' => '09:00', 'end' => '17:00']
        ]);
        
        $dateTime = new \DateTime('next Monday 10:00');
        
        $this->appointmentRepository
            ->method('findConflictingAppointments')
            ->willReturn([]);
        
        $result = $this->appointmentService->isDoctorAvailable($doctor, $dateTime);
        
        $this->assertTrue($result);
    }
}