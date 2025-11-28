<?php

namespace App\Entity;

use App\Repository\StudentRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: StudentRepository::class)]
class Student extends User
{
    #[ORM\OneToMany(mappedBy: 'student', targetEntity: Grade::class, orphanRemoval: true)]
    private Collection $grades;

    #[ORM\ManyToOne(fetch: 'EAGER', inversedBy: 'students')]
    #[ORM\JoinColumn(nullable: true)]
    private ?ClassLevel $classLevel = null;

    public function __construct()
    {
        parent::__construct();
        $this->grades = new ArrayCollection();
    }

    /**
     * @return Collection<int, Grade>
     */
    public function getGrades(): Collection
    {
        return $this->grades;
    }

    public function addGrade(Grade $grade): static
    {
        if (!$this->grades->contains($grade)) {
            $this->grades->add($grade);
            $grade->setStudent($this);
        }

        return $this;
    }

    public function removeGrade(Grade $grade): static
    {
        if ($this->grades->removeElement($grade)) {
            // set the owning side to null (unless already changed)
            if ($grade->getStudent() === $this) {
                $grade->setStudent(null);
            }
        }

        return $this;
    }

    public function getClassLevel(): ?ClassLevel
    {
        return $this->classLevel;
    }

    public function setClassLevel(?ClassLevel $classLevel): static
    {
        $this->classLevel = $classLevel;

        return $this;
    }

    public function getGradeByEval (Evaluation $evaluation): ?Grade
    {
        foreach ($this->getGrades() as $grade){
            if ($grade->getEvaluation() === $evaluation){
                return $grade;
            }
        }
        return null;
    }

    /**
     * Récupère la moyenne pour une matière spécifique
     * Formule pondérée : (note/barème) * 20 (coefficient fixe)
     *
     * @param \App\Entity\Subject $subject
     * @return float La moyenne pondérée pour cette matière
     */
    public function getAverageBySubject(\App\Entity\Subject $subject): float
    {
        $sum = 0;
        $count = 0;
        $coefficient = 20; // Coefficient fixe

        foreach ($this->grades as $grade) {
            $evaluation = $grade->getEvaluation();
            $gradeSubject = $evaluation->getSubject();

            if ($gradeSubject === $subject) {
                $barème = $evaluation->getBareme();
                // Formule : (note / barème) * coefficient
                $ponderedGrade = ($grade->getGrade() / $barème) * $coefficient;
                $sum += $ponderedGrade;
                $count++;
            }
        }

        return $count > 0 ? $sum / $count : 0.0;

    }
}
