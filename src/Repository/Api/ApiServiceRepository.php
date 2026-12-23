<?php

namespace App\Repository\Api;

use App\Entity\Api\ApiService;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ApiService>
 */
class ApiServiceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ApiService::class);
    }

    /**
     * @return list<ApiService>
     */
    public function findAllOrdered(): array
    {
        return $this->findBy([], ['position' => 'ASC', 'slug' => 'ASC']);
    }

    /**
     * @return list<ApiService>
     */
    public function findActive(): array
    {
        return $this->findBy(['active' => true], ['position' => 'ASC', 'slug' => 'ASC']);
    }

    public function findActiveBySlug(string $slug): ?ApiService
    {
        return $this->findOneBy(['slug' => $slug, 'active' => true]);
    }
}
