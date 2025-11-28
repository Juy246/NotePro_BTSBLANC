<?php

namespace App\Repository;

use App\Entity\Student;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Student>
 *
 * @method Student|null find($id, $lockMode = null, $lockVersion = null)
 * @method Student|null findOneBy(array $criteria, array $orderBy = null)
 * @method Student[]    findAll()
 * @method Student[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class StudentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Student::class);
    }

//    /**
//     * @return Student[] Returns an array of Student objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('s')
//            ->andWhere('s.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('s.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Student
//    {
//        return $this->createQueryBuilder('s')
//            ->andWhere('s.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
    /**
     * Récupère les notes de l'étudiant groupées par matière avec moyennes
     * Filtre les évaluations visibles par date d'affichage
     */
    /**
     * Récupère les notes de l'étudiant groupées par matière avec moyennes
     * Filtre les évaluations visibles par date d'affichage
     */
    public function findGradesBySubject(Student $student): array
    {
        $grades = $this->createQueryBuilder('s')
            ->leftJoin('s.grades', 'g')
            ->addSelect('g')
            ->leftJoin('g.evaluation', 'e')
            ->addSelect('e')
            ->leftJoin('e.subject', 'sub')
            ->addSelect('sub')
            ->where('s.id = :id')
            ->andWhere('e.displayDate IS NULL OR e.displayDate <= :today')
            ->setParameter('id', $student->getId())
            ->setParameter('today', new \DateTime())
            ->orderBy('sub.label', 'ASC')
            ->addOrderBy('e.date', 'DESC')
            ->getQuery()
            ->getResult();

        $groups = [];
        $subjects = [];

        if (!empty($grades) && $grades[0]->getGrades()) {
            foreach ($grades[0]->getGrades() as $grade) {
                $subject = $grade->getEvaluation()->getSubject();
                $subjectId = $subject->getId();

                if (!isset($groups[$subjectId])) {
                    $groups[$subjectId] = [
                        'name' => $subject->getLabel(),
                        'grades' => [],
                        'subject' => $subject,
                        'average' => 0
                    ];
                    $subjects[$subjectId] = $subject;
                }
                $groups[$subjectId]['grades'][] = $grade;
            }

            // Calculer les moyennes par matière
            foreach ($groups as $subjectId => $group) {
                $groups[$subjectId]['average'] = $student->getAverageBySubject($group['subject']);
            }
        }

        return $groups;
    }


}
