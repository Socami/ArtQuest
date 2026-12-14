<?php

namespace App\Entity;

use App\Exception\NotEnoughPointsException;
use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: '`user`')]
#[UniqueEntity(fields: ['pseudo'], message: 'Ce pseudo est déjà pris.')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    public const AVATARS = [
        'avatar-1.svg', 'avatar-2.svg', 'avatar-3.svg',
        'avatar-4.svg', 'avatar-5.svg', 'avatar-6.svg',
        'avatar-7.svg', 'avatar-8.svg', 'avatar-9.svg',
    ];
    public const DEFAULT_AVATAR = 'avatar-1.svg';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Length(min: 3, max: 50)]
    private ?string $pseudo = null;

    /**
     * @var list<string>
     */
    #[ORM\Column]
    private array $roles = [];

    // Null for accounts created with Discord.
    #[ORM\Column(nullable: true)]
    private ?string $password = null;

    // File name in public/img/avatars, one of AVATARS.
    #[ORM\Column(length: 30)]
    #[Assert\Choice(choices: self::AVATARS, message: 'Choisis un des avatars proposés.')]
    private string $avatar = self::DEFAULT_AVATAR;

    #[ORM\Column(length: 50, unique: true, nullable: true)]
    private ?string $discordId = null;

    // Earned by claiming achievements, spent on pulls.
    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private int $points = 0;

    /**
     * @var Collection<int, Project>
     */
    #[ORM\OneToMany(targetEntity: Project::class, mappedBy: 'owner', orphanRemoval: true)]
    private Collection $projects;

    /**
     * @var Collection<int, UserTrophy>
     */
    #[ORM\OneToMany(targetEntity: UserTrophy::class, mappedBy: 'user', orphanRemoval: true)]
    private Collection $userTrophies;

    /**
     * Achievements already claimed.
     *
     * @var Collection<int, Achievement>
     */
    #[ORM\ManyToMany(targetEntity: Achievement::class)]
    private Collection $achievements;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Trophy $displayedTitleTrophy = null;

    public function __construct()
    {
        $this->projects = new ArrayCollection();
        $this->userTrophies = new ArrayCollection();
        $this->achievements = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPseudo(): ?string
    {
        return $this->pseudo;
    }

    public function setPseudo(string $pseudo): static
    {
        $this->pseudo = $pseudo;

        return $this;
    }

    public function getUserIdentifier(): string
    {
        return (string) $this->pseudo;
    }

    /**
     * @return list<string>
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        $roles[] = 'ROLE_USER';

        return array_values(array_unique($roles));
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(?string $password): static
    {
        $this->password = $password;

        return $this;
    }

    /**
     * Stores a CRC32C hash of the password in the session, instead of the password hash.
     */
    public function __serialize(): array
    {
        $data = (array) $this;
        $data["\0".self::class."\0password"] = null === $this->password ? null : hash('crc32c', $this->password);

        return $data;
    }

    public function getAvatar(): string
    {
        return $this->avatar;
    }

    public function setAvatar(string $avatar): static
    {
        $this->avatar = $avatar;

        return $this;
    }

    public function getDiscordId(): ?string
    {
        return $this->discordId;
    }

    public function setDiscordId(?string $discordId): static
    {
        $this->discordId = $discordId;

        return $this;
    }

    public function getPoints(): int
    {
        return $this->points;
    }

    public function addPoints(int $points): static
    {
        $this->points += $points;

        return $this;
    }

    public function spendPoints(int $points): static
    {
        if ($points > $this->points) {
            throw new NotEnoughPointsException($points, $this->points);
        }
        $this->points -= $points;

        return $this;
    }

    /**
     * @return Collection<int, Project>
     */
    public function getProjects(): Collection
    {
        return $this->projects;
    }

    public function addProject(Project $project): static
    {
        if (!$this->projects->contains($project)) {
            $this->projects->add($project);
            $project->setOwner($this);
        }

        return $this;
    }

    public function removeProject(Project $project): static
    {
        $this->projects->removeElement($project);

        return $this;
    }

    /**
     * @return Collection<int, UserTrophy>
     */
    public function getUserTrophies(): Collection
    {
        return $this->userTrophies;
    }

    public function addUserTrophy(UserTrophy $userTrophy): static
    {
        if (!$this->userTrophies->contains($userTrophy)) {
            $this->userTrophies->add($userTrophy);
            $userTrophy->setUser($this);
        }

        return $this;
    }

    public function removeUserTrophy(UserTrophy $userTrophy): static
    {
        $this->userTrophies->removeElement($userTrophy);

        return $this;
    }

    /**
     * @return Collection<int, Achievement>
     */
    public function getAchievements(): Collection
    {
        return $this->achievements;
    }

    public function addAchievement(Achievement $achievement): static
    {
        if (!$this->achievements->contains($achievement)) {
            $this->achievements->add($achievement);
        }

        return $this;
    }

    public function removeAchievement(Achievement $achievement): static
    {
        $this->achievements->removeElement($achievement);

        return $this;
    }

    public function getDisplayedTitleTrophy(): ?Trophy
    {
        return $this->displayedTitleTrophy;
    }

    public function setDisplayedTitleTrophy(?Trophy $displayedTitleTrophy): static
    {
        $this->displayedTitleTrophy = $displayedTitleTrophy;

        return $this;
    }
}
