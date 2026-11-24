<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\InterfaceMode;
use App\Enum\InterfaceTheme;
use App\Repository\UserRepository;
use DH\Auditor\Provider\Doctrine\Auditing\Annotation\Auditable;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use SpecShaper\EncryptBundle\Annotations\Encrypted;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: '`user`')]
#[UniqueEntity(
    fields: ['email'],
    message: 'There is already an account with this email',
),]
#[Auditable]
class User implements UserInterface, PasswordAuthenticatedUserInterface, \Stringable
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::INTEGER)]
    private ?int $id = null;

    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::STRING, length: 180, unique: true)]
    #[Assert\Email]
    private string $email;

    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::JSON)]
    private array $roles = [];

    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::STRING, nullable: true)]
    private ?string $password = null;

    #[ORM\Column(type: 'GenderType')]
    private string $gender;

    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::STRING, length: 255)]
    private string $lastname;

    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::STRING, length: 255)]
    private string $firstname;

    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::STRING, length: 12, nullable: true)]
    private ?string $phoneNumber = null;

    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::DATE_IMMUTABLE)]
    #[Assert\NotBlank(message: 'La date de naissance est obligatoire.')]
    #[Assert\LessThan(
        value: '-15 years',
        message: 'Vous devez avoir au moins 15 ans pour vous inscrire. Les mineurs de moins de 15 ans doivent être inscrits par un parent ou tuteur légal.',
    )]
    private \DateTimeImmutable $birthdate;

    /**
     * @var Collection<int, Licensee>
     */
    #[ORM\OneToMany(targetEntity: Licensee::class, mappedBy: 'user', cascade: ['remove'], fetch: 'EAGER'),]
    private Collection $licensees;

    #[ORM\Column]
    private bool $isVerified = false;

    #[ORM\Column(nullable: true)]
    private ?string $discordId = null;

    #[Encrypted]
    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::STRING, nullable: true)]
    private ?string $discordAccessToken = null;

    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::INTEGER, options: ['default' => 0])]
    private int $failedLoginAttempts = 0;

    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $lastFailedLoginAt = null;

    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $accountLockedUntil = null;

    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $suspiciousActivityNotifiedAt = null;

    /** Opt-in to the redesigned interface while it is being built (removed once it becomes the only one). */
    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::BOOLEAN, options: ['default' => false])]
    private bool $newInterface = false;

    /** Theme of the redesigned interface (Mon compte → Apparence) */
    #[ORM\Column(length: 16, enumType: InterfaceTheme::class, options: ['default' => 'soft'])]
    private InterfaceTheme $interfaceTheme = InterfaceTheme::Soft;

    /** Light, dark, or following the device */
    #[ORM\Column(length: 16, enumType: InterfaceMode::class, options: ['default' => 'system'])]
    private InterfaceMode $interfaceMode = InterfaceMode::System;

    public function __construct()
    {
        $this->licensees = new ArrayCollection();
    }

    #[\Override]
    public function __toString(): string
    {
        return $this->getFullname();
    }

    public function __serialize()
    {
        return [
            'id' => $this->getId(),
            'email' => $this->email ?? null,
            'roles' => $this->getRoles(),
            'password' => $this->getPassword(),
            'firstname' => $this->firstname ?? null,
            'lastname' => $this->lastname ?? null,
        ];
    }

    public function __unserialize(array $data): void
    {
        $this->id = $data['id'];
        $this->setRoles($data['roles'])
            ->setPassword($data['password']);

        if (isset($data['email'])) {
            $this->setEmail($data['email']);
        }

        if (isset($data['firstname'])) {
            $this->setFirstname($data['firstname']);
        }

        if (isset($data['lastname'])) {
            $this->setLastname($data['lastname']);
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): self
    {
        $this->email = $email;

        return $this;
    }

    /**
     * A visual identifier that represents this user.
     *
     * @see UserInterface
     */
    #[\Override]
    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    /**
     * @see UserInterface
     */
    #[\Override]
    public function getRoles(): array
    {
        $roles = $this->roles;
        // guarantee every user at least has ROLE_USER
        $roles[] = 'ROLE_USER';

        return array_unique($roles);
    }

    public function setRoles(array $roles): self
    {
        $this->roles = $roles;

        return $this;
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    #[\Override]
    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(?string $password): self
    {
        $this->password = $password;

        return $this;
    }

    /**
     * @see UserInterface
     */
    #[\Override]
    public function eraseCredentials(): void
    {
        // If you store any temporary, sensitive data on the user, clear it here
        // $this->plainPassword = null;
    }

    public function getGender(): string
    {
        return $this->gender;
    }

    public function setGender(string $gender): self
    {
        $this->gender = $gender;

        return $this;
    }

    public function getLastname(): ?string
    {
        return $this->lastname;
    }

    public function setLastname(string $lastname): self
    {
        $this->lastname = $lastname;

        return $this;
    }

    public function getFullname(): string
    {
        return \sprintf('%s %s', $this->getFirstname(), $this->getLastname());
    }

    public function getFirstname(): ?string
    {
        return $this->firstname;
    }

    public function setFirstname(string $firstname): self
    {
        $this->firstname = $firstname;

        return $this;
    }

    public function getPhoneNumber(): ?string
    {
        return $this->phoneNumber;
    }

    public function setPhoneNumber(?string $phoneNumber): self
    {
        $this->phoneNumber = $phoneNumber;

        return $this;
    }

    public function getBirthdate(): \DateTimeImmutable
    {
        return $this->birthdate;
    }

    public function setBirthdate(\DateTimeImmutable $birthdate): self
    {
        $this->birthdate = $birthdate;

        return $this;
    }

    public function getAge(): int
    {
        $now = new \DateTimeImmutable();
        $diff = $this->birthdate->diff($now);

        return (int) $diff->y;
    }

    /**
     * @return Collection<int, Licensee>
     */
    public function getLicensees(): Collection
    {
        return $this->licensees;
    }

    public function addLicensee(Licensee $licensee): self
    {
        if (!$this->licensees->contains($licensee)) {
            $this->licensees[] = $licensee;
            $licensee->setUser($this);
        }

        return $this;
    }

    public function removeLicensee(Licensee $licensee): self
    {
        // set the owning side to null (unless already changed)
        if ($this->licensees->removeElement($licensee) && $licensee->getUser() === $this) {
            $licensee->setUser(null);
        }

        return $this;
    }

    /**
     * One of this account's licensees, by id (every licensee has one, unlike the FFTA member code).
     */
    public function getLicenseeWithId(int $id): ?Licensee
    {
        return $this->getLicensees()->findFirst(static fn (int $key, Licensee $licensee): bool => $licensee->getId() === $id);
    }

    public function hasLicenseeWithCode(string $fftaCode): bool
    {
        return $this->getLicenseeWithCode($fftaCode) instanceof Licensee;
    }

    public function getLicenseeWithCode(string $fftaCode): ?Licensee
    {
        foreach ($this->getLicensees() as $licensee) {
            if ($licensee->getFftaMemberCode() === $fftaCode) {
                return $licensee;
            }
        }

        return null;
    }

    public function isIsVerified(): ?bool
    {
        return $this->isVerified;
    }

    public function setIsVerified(bool $isVerified): self
    {
        $this->isVerified = $isVerified;

        return $this;
    }

    public function getDiscordId(): ?string
    {
        return $this->discordId;
    }

    public function setDiscordId(?string $discordId): self
    {
        $this->discordId = $discordId;

        return $this;
    }

    public function getDiscordAccessToken(): string
    {
        return $this->discordAccessToken;
    }

    public function setDiscordAccessToken(?string $discordAccessToken): self
    {
        $this->discordAccessToken = $discordAccessToken;

        return $this;
    }

    public function getFailedLoginAttempts(): int
    {
        return $this->failedLoginAttempts;
    }

    public function setFailedLoginAttempts(int $failedLoginAttempts): self
    {
        $this->failedLoginAttempts = $failedLoginAttempts;

        return $this;
    }

    public function incrementFailedAttempts(): self
    {
        ++$this->failedLoginAttempts;
        $this->lastFailedLoginAt = new \DateTimeImmutable();

        return $this;
    }

    public function resetFailedAttempts(): self
    {
        $this->failedLoginAttempts = 0;
        $this->lastFailedLoginAt = null;

        return $this;
    }

    public function getLastFailedLoginAt(): ?\DateTimeImmutable
    {
        return $this->lastFailedLoginAt;
    }

    public function setLastFailedLoginAt(?\DateTimeImmutable $lastFailedLoginAt): self
    {
        $this->lastFailedLoginAt = $lastFailedLoginAt;

        return $this;
    }

    public function getAccountLockedUntil(): ?\DateTimeImmutable
    {
        return $this->accountLockedUntil;
    }

    public function setAccountLockedUntil(?\DateTimeImmutable $accountLockedUntil): self
    {
        $this->accountLockedUntil = $accountLockedUntil;

        return $this;
    }

    public function isAccountLocked(): bool
    {
        if (!$this->accountLockedUntil instanceof \DateTimeImmutable) {
            return false;
        }

        $now = new \DateTimeImmutable();
        if ($now > $this->accountLockedUntil) {
            // The lock has expired: start over with a clean counter, otherwise the very next wrong
            // password would reach the lockout threshold again and re-lock the account at once.
            $this->accountLockedUntil = null;
            $this->resetFailedAttempts();

            return false;
        }

        return true;
    }

    public function lockAccount(int $minutes = 30): self
    {
        $this->accountLockedUntil = new \DateTimeImmutable()->modify(\sprintf('+%d minutes', $minutes));

        return $this;
    }

    public function lockPermanently(): self
    {
        $this->accountLockedUntil = new \DateTimeImmutable('9999-12-31 23:59:59');

        return $this;
    }

    public function unlockAccount(): self
    {
        $this->accountLockedUntil = null;
        $this->resetFailedAttempts();

        return $this;
    }

    public function getSuspiciousActivityNotifiedAt(): ?\DateTimeImmutable
    {
        return $this->suspiciousActivityNotifiedAt;
    }

    public function setSuspiciousActivityNotifiedAt(?\DateTimeImmutable $suspiciousActivityNotifiedAt): self
    {
        $this->suspiciousActivityNotifiedAt = $suspiciousActivityNotifiedAt;

        return $this;
    }

    public function hasNewInterface(): bool
    {
        return $this->newInterface;
    }

    public function setNewInterface(bool $newInterface): self
    {
        $this->newInterface = $newInterface;

        return $this;
    }

    public function getInterfaceTheme(): InterfaceTheme
    {
        return $this->interfaceTheme;
    }

    public function setInterfaceTheme(InterfaceTheme $interfaceTheme): self
    {
        $this->interfaceTheme = $interfaceTheme;

        return $this;
    }

    public function getInterfaceMode(): InterfaceMode
    {
        return $this->interfaceMode;
    }

    public function setInterfaceMode(InterfaceMode $interfaceMode): self
    {
        $this->interfaceMode = $interfaceMode;

        return $this;
    }
}
