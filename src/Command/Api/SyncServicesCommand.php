<?php

namespace App\Command\Api;

use App\Entity\Api\ApiService;
use App\Repository\Api\ApiServiceRepository;
use App\Service\Api\ApiServices;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:api:sync-services',
    description: 'Creates the API services of App\Service\Api\ApiServices that are missing in the database.',
)]
final class SyncServicesCommand
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ApiServiceRepository $serviceRepository,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $created = [];
        $position = 0;
        foreach (ApiServices::ICONS as $slug => $icon) {
            ++$position;
            // An existing service is not changed: the administrators edit it in the back office.
            if (null !== $this->serviceRepository->findOneBy(['slug' => $slug])) {
                continue;
            }

            $this->entityManager->persist((new ApiService())->setSlug($slug)->setIcon($icon)->setPosition($position));
            $created[] = $slug;
        }

        $this->entityManager->flush();

        $io->success([] === $created
            ? 'The API services are up to date.'
            : \sprintf('API services created: %s.', implode(', ', $created)));

        return 0;
    }
}
