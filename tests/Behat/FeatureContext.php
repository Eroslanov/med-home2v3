<?php

namespace App\Tests\Behat;

use App\Entity\Patient;
use App\Entity\User;
use Behat\Behat\Context\Context;
use Behat\MinkExtension\Context\RawMinkContext;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class FeatureContext extends RawMinkContext implements Context
{
    private $entityManager;
    private $passwordHasher;
    private $currentUser;
    private $currentPatient;

    public function __construct(
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher
    ) {
        $this->entityManager = $entityManager;
        $this->passwordHasher = $passwordHasher;
    }

    /**
     * @Given there is an admin user with email :email and password :password
     */
    public function thereIsAnAdminUserWithEmailAndPassword($email, $password)
    {
        $user = new User();
        $user->setEmail($email);
        $user->setPassword($this->passwordHasher->hashPassword($user, $password));
        $user->setFirstName('Admin');
        $user->setLastName('User');
        $user->setRoles(['ROLE_ADMIN']);
        $user->setUserType('admin');

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $this->currentUser = $user;
    }

    /**
     * @Given I am logged in as :email with password :password
     */
    public function iAmLoggedInAsWithPassword($email, $password)
    {
        $this->visitPath('/login');
        $this->getSession()->getPage()->fillField('Email', $email);
        $this->getSession()->getPage()->fillField('Password', $password);
        $this->getSession()->getPage()->pressButton('Sign in');
    }

    /**
     * @Given there is a patient with name :name and medical number :medicalNumber
     */
    public function thereIsAPatientWithNameAndMedicalNumber($name, $medicalNumber)
    {
        [$firstName, $lastName] = explode(' ', $name);
        
        $patient = new Patient();
        $patient->setFirstName($firstName);
        $patient->setLastName($lastName);
        $patient->setBirthDate(new \DateTime('1990-01-01'));
        $patient->setGender('male');
        $patient->setPhone('+79991234567');
        $patient->setEmail('test@patient.com');
        $patient->setMedicalNumber($medicalNumber);

        $this->entityManager->persist($patient);
        $this->entityManager->flush();

        $this->currentPatient = $patient;
    }

    /**
     * @When I go to the patient list page
     */
    public function iGoToThePatientListPage()
    {
        $this->visitPath('/admin/patient/');
    }

    /**
     * @Then I should see a patient with name :name
     */
    public function iShouldSeeAPatientWithName($name)
    {
        $page = $this->getSession()->getPage();
        $content = $page->getText();
        
        if (strpos($content, $name) === false) {
            throw new \Exception("Patient with name '$name' not found on page");
        }
    }

    /**
     * @When I click on the patient named :name
     */
    public function iClickOnThePatientNamed($name)
    {
        $page = $this->getSession()->getPage();
        $link = $page->findLink($name);
        
        if (!$link) {
            throw new \Exception("Link with text '$name' not found");
        }
        
        $link->click();
    }

    /**
     * @Then I should be on the patient details page
     */
    public function iShouldBeOnThePatientDetailsPage()
    {
        $currentUrl = $this->getSession()->getCurrentUrl();
        
        if (strpos($currentUrl, '/admin/patient/') === false) {
            throw new \Exception("Not on patient details page. Current URL: $currentUrl");
        }
    }

    /**
     * @When I fill in the patient form with:
     */
    public function iFillInThePatientFormWith(\Behat\Gherkin\Node\TableNode $table)
    {
        $page = $this->getSession()->getPage();
        
        foreach ($table->getRowsHash() as $field => $value) {
            $page->fillField($field, $value);
        }
    }

    /**
     * @When I press the :button button
     */
    public function iPressTheButton($button)
    {
        $page = $this->getSession()->getPage();
        $page->pressButton($button);
    }

    /**
     * @Then I should see :message
     */
    public function iShouldSee($message)
    {
        $page = $this->getSession()->getPage();
        $content = $page->getText();
        
        if (strpos($content, $message) === false) {
            throw new \Exception("Message '$message' not found on page");
        }
    }

    /**
     * @BeforeScenario
     */
    public function clearDatabase()
    {
        $tables = [
            'audit_logs',
            'invoices',
            'prescriptions',
            'medical_records',
            'appointments',
            'patients',
            'doctors',
            'users',
        ];
        
        foreach ($tables as $table) {
            $this->entityManager->getConnection()->executeStatement("DELETE FROM $table");
        }
    }
}