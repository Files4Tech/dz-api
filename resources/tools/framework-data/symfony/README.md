# Wilayas, dairas and communes of Algeria for Symfony

69 wilayas, 549 dairas and 1541 communes (division of 2026), with their names in French, English and Arabic.
The code needs Doctrine ORM and DoctrineFixturesBundle: `composer require --dev orm-fixtures`

1. Copy the folder `src` into your project.
2. Create the tables: `php bin/console make:migration`, then `php bin/console doctrine:migrations:migrate`
3. Fill the tables: `php bin/console doctrine:fixtures:load --group=algeria --append`

Keep the option `--append`: without it, the command first deletes all the data of your database.
Run the command once: a second run stops on the rows that exist.

```php
$communes = $entityManager->getRepository(Commune::class)->findBy(['wilaya' => '16'], ['nameFr' => 'ASC']);
```

The code of a wilaya is a string: "01", not 1.
